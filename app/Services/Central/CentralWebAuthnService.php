<?php

namespace App\Services\Central;

use App\Models\Central\PlatformUser;
use App\Models\Central\PlatformWebauthnCredential;
use Illuminate\Support\Facades\DB;
use LogicException;
use ParagonIE\ConstantTime\Base64UrlSafe;
use RuntimeException;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Uid\Uuid;
use Webauthn\AttestationStatement\AttestationStatementSupportManager;
use Webauthn\AttestationStatement\NoneAttestationStatementSupport;
use Webauthn\AuthenticatorAssertionResponse;
use Webauthn\AuthenticatorAssertionResponseValidator;
use Webauthn\AuthenticatorAttestationResponse;
use Webauthn\AuthenticatorAttestationResponseValidator;
use Webauthn\AuthenticatorSelectionCriteria;
use Webauthn\CeremonyStep\CeremonyStepManagerFactory;
use Webauthn\CredentialRecord;
use Webauthn\Denormalizer\WebauthnSerializerFactory;
use Webauthn\PublicKeyCredential;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialDescriptor;
use Webauthn\PublicKeyCredentialParameters;
use Webauthn\PublicKeyCredentialRequestOptions;
use Webauthn\PublicKeyCredentialRpEntity;
use Webauthn\PublicKeyCredentialUserEntity;
use Webauthn\TrustPath\EmptyTrustPath;

class CentralWebAuthnService
{
    private readonly SerializerInterface $serializer;

    private readonly AuthenticatorAttestationResponseValidator $attestationValidator;

    private readonly AuthenticatorAssertionResponseValidator $assertionValidator;

    public function __construct(
        private readonly PlatformAuditLogger $auditLogger,
    ) {
        $attestationManager = new AttestationStatementSupportManager([
            new NoneAttestationStatementSupport(),
        ]);

        $this->serializer = (new WebauthnSerializerFactory($attestationManager))->create();

        $ceremonyFactory = new CeremonyStepManagerFactory();
        $ceremonyFactory->setAttestationStatementSupportManager($attestationManager);
        $ceremonyFactory->setAllowedOrigins(
            (array) config('central.webauthn.allowed_origins', ['https://localhost', 'http://localhost']),
            false
        );

        $this->attestationValidator = AuthenticatorAttestationResponseValidator::create(
            $ceremonyFactory->creationCeremony()
        );
        $this->assertionValidator = AuthenticatorAssertionResponseValidator::create(
            $ceremonyFactory->requestCeremony()
        );
    }

    /**
     * Generate WebAuthn registration options for primary or backup passkey.
     *
     * @return array{options_json: string, options: array<string, mixed>, expires_at: int}
     */
    public function createRegistrationOptions(
        PlatformUser $user,
        string $credentialKind = PlatformWebauthnCredential::KIND_PRIMARY,
    ): array {
        if (! \in_array($credentialKind, [
            PlatformWebauthnCredential::KIND_PRIMARY,
            PlatformWebauthnCredential::KIND_BACKUP,
        ], true)) {
            throw new LogicException('Unsupported WebAuthn credential kind.');
        }

        $rpEntity = PublicKeyCredentialRpEntity::create(
            name: (string) config('central.webauthn.rp_name', 'OrgSphere Platform'),
            id: (string) config('central.webauthn.rp_id', 'localhost'),
        );

        $userEntity = PublicKeyCredentialUserEntity::create(
            name: $user->email,
            id: (string) $user->id,
            displayName: $user->display_name,
        );

        $excludeCredentials = $user->webauthnCredentials()
            ->where('status', 'active')
            ->whereNotNull('credential_id')
            ->get()
            ->map(fn (PlatformWebauthnCredential $cred): PublicKeyCredentialDescriptor => PublicKeyCredentialDescriptor::create(
                type: PublicKeyCredentialDescriptor::CREDENTIAL_TYPE_PUBLIC_KEY,
                id: Base64UrlSafe::decodeNoPadding((string) $cred->credential_id),
                transports: $cred->transports ?? [],
            ))
            ->values()
            ->all();

        $options = PublicKeyCredentialCreationOptions::create(
            rp: $rpEntity,
            user: $userEntity,
            challenge: random_bytes(32),
            pubKeyCredParams: [
                PublicKeyCredentialParameters::create('public-key', -7),   // ES256
                PublicKeyCredentialParameters::create('public-key', -257), // RS256
            ],
            authenticatorSelection: AuthenticatorSelectionCriteria::create(
                userVerification: AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_REQUIRED,
                residentKey: AuthenticatorSelectionCriteria::RESIDENT_KEY_REQUIREMENT_PREFERRED,
            ),
            attestation: PublicKeyCredentialCreationOptions::ATTESTATION_CONVEYANCE_PREFERENCE_NONE,
            excludeCredentials: $excludeCredentials,
            timeout: 60000,
        );

        $optionsJson = $this->serializer->serialize($options, 'json', [
            AbstractObjectNormalizer::SKIP_NULL_VALUES => true,
        ]);

        return [
            'options_json' => $optionsJson,
            'options' => json_decode($optionsJson, true, 512, JSON_THROW_ON_ERROR),
            'expires_at' => now('UTC')->addSeconds((int) config('central.webauthn.challenge_ttl_seconds', 300))->getTimestamp(),
        ];
    }

    /**
     * Verify attestation response and persist a new primary or backup credential.
     * Optionally atomically replaces an existing credential of the same kind.
     */
    public function verifyRegistration(
        PlatformUser $user,
        string $credentialJson,
        string $optionsJson,
        string $credentialKind,
        ?string $label = null,
        ?int $replaceCredentialId = null,
    ): PlatformWebauthnCredential {
        $credential = $this->serializer->deserialize($credentialJson, PublicKeyCredential::class, 'json');

        if (! $credential->response instanceof AuthenticatorAttestationResponse) {
            throw new RuntimeException('Invalid WebAuthn attestation response.');
        }

        /** @var PublicKeyCredentialCreationOptions $options */
        $options = $this->serializer->deserialize(
            $optionsJson,
            PublicKeyCredentialCreationOptions::class,
            'json'
        );

        $rpId = (string) config('central.webauthn.rp_id', 'localhost');
        $record = $this->attestationValidator->check($credential->response, $options, $rpId);

        if ($record->uvInitialized !== true) {
            throw new RuntimeException('User verification is mandatory.');
        }

        $credentialIdB64 = Base64UrlSafe::encodeUnpadded($record->publicKeyCredentialId);
        $credentialIdHash = hash('sha256', $record->publicKeyCredentialId);

        // Enforce credential independence: same credential ID cannot be registered twice
        // (even under a different label or kind).
        if (PlatformWebauthnCredential::query()->where('credential_id_hash', $credentialIdHash)->exists()) {
            throw new RuntimeException('This authenticator credential is already registered.');
        }

        return DB::connection('central')->transaction(function () use (
            $user,
            $record,
            $credentialIdB64,
            $credentialIdHash,
            $credentialKind,
            $label,
            $replaceCredentialId,
        ): PlatformWebauthnCredential {
            if ($replaceCredentialId !== null) {
                $existing = PlatformWebauthnCredential::query()
                    ->where('id', $replaceCredentialId)
                    ->where('platform_user_id', $user->id)
                    ->where('credential_kind', $credentialKind)
                    ->where('status', 'active')
                    ->first();

                if (! $existing instanceof PlatformWebauthnCredential) {
                    throw new RuntimeException('Target credential for replacement was not found.');
                }

                $existing->forceFill([
                    'status' => 'revoked',
                    'revoked_at' => now('UTC'),
                ])->save();
            } else {
                $hasActiveKind = PlatformWebauthnCredential::query()
                    ->where('platform_user_id', $user->id)
                    ->where('credential_kind', $credentialKind)
                    ->where('status', 'active')
                    ->exists();

                if ($hasActiveKind) {
                    throw new RuntimeException("An active {$credentialKind} passkey already exists; use replacement.");
                }
            }

            $stored = PlatformWebauthnCredential::query()->create([
                'platform_user_id' => $user->id,
                'credential_id_hash' => $credentialIdHash,
                'credential_id' => $credentialIdB64,
                'public_key' => base64_encode($record->credentialPublicKey),
                'sign_count' => $record->counter,
                'aaguid' => $record->aaguid->toRfc4122(),
                'attestation_type' => $record->attestationType,
                'credential_kind' => $credentialKind,
                'label' => $label,
                'backup_eligible' => (bool) $record->backupEligible,
                'backup_state' => (bool) $record->backupStatus,
                'transports' => $record->transports,
                'status' => 'active',
            ]);

            $action = $replaceCredentialId !== null
                ? 'central.webauthn.replaced'
                : 'central.webauthn.registered';

            $this->auditLogger->record(
                action: $action,
                result: 'success',
                actorReference: (string) $user->id,
                actorType: 'platform_user',
                targetType: 'platform_webauthn_credential',
                targetReference: (string) $stored->id,
                metadata: [
                    'credential_kind' => $credentialKind,
                    'replaced_credential_id' => $replaceCredentialId,
                ],
            );

            return $stored;
        });
    }

    /**
     * Generate WebAuthn assertion options for authentication or re-verification.
     *
     * @return array{options_json: string, options: array<string, mixed>, expires_at: int}
     */
    public function createAssertionOptions(PlatformUser $user): array
    {
        $allowCredentials = $user->webauthnCredentials()
            ->where('status', 'active')
            ->whereNotNull('credential_id')
            ->get()
            ->map(fn (PlatformWebauthnCredential $cred): PublicKeyCredentialDescriptor => PublicKeyCredentialDescriptor::create(
                type: PublicKeyCredentialDescriptor::CREDENTIAL_TYPE_PUBLIC_KEY,
                id: Base64UrlSafe::decodeNoPadding((string) $cred->credential_id),
                transports: $cred->transports ?? [],
            ))
            ->values()
            ->all();

        if ($allowCredentials === []) {
            throw new RuntimeException('No active WebAuthn passkeys are registered for this account.');
        }

        $options = PublicKeyCredentialRequestOptions::create(
            challenge: random_bytes(32),
            rpId: (string) config('central.webauthn.rp_id', 'localhost'),
            allowCredentials: $allowCredentials,
            userVerification: PublicKeyCredentialRequestOptions::USER_VERIFICATION_REQUIREMENT_REQUIRED,
            timeout: 60000,
        );

        $optionsJson = $this->serializer->serialize($options, 'json', [
            AbstractObjectNormalizer::SKIP_NULL_VALUES => true,
        ]);

        return [
            'options_json' => $optionsJson,
            'options' => json_decode($optionsJson, true, 512, JSON_THROW_ON_ERROR),
            'expires_at' => now('UTC')->addSeconds((int) config('central.webauthn.challenge_ttl_seconds', 300))->getTimestamp(),
        ];
    }

    /**
     * Verify WebAuthn assertion response and update credential sign count & last_used_at.
     */
    public function verifyAssertion(
        PlatformUser $user,
        string $credentialJson,
        string $optionsJson,
    ): PlatformWebauthnCredential {
        $credential = $this->serializer->deserialize($credentialJson, PublicKeyCredential::class, 'json');

        if (! $credential->response instanceof AuthenticatorAssertionResponse) {
            throw new RuntimeException('Invalid WebAuthn assertion response.');
        }

        $credentialIdHash = hash('sha256', $credential->rawId);

        $stored = PlatformWebauthnCredential::query()
            ->where('platform_user_id', $user->id)
            ->where('credential_id_hash', $credentialIdHash)
            ->where('status', 'active')
            ->first();

        if (! $stored instanceof PlatformWebauthnCredential || ! $stored->credential_id) {
            throw new RuntimeException('Matching active WebAuthn credential not found.');
        }

        /** @var PublicKeyCredentialRequestOptions $options */
        $options = $this->serializer->deserialize(
            $optionsJson,
            PublicKeyCredentialRequestOptions::class,
            'json'
        );

        $record = CredentialRecord::create(
            publicKeyCredentialId: Base64UrlSafe::decodeNoPadding((string) $stored->credential_id),
            type: PublicKeyCredentialDescriptor::CREDENTIAL_TYPE_PUBLIC_KEY,
            transports: $stored->transports ?? [],
            attestationType: $stored->attestation_type ?? 'none',
            trustPath: new EmptyTrustPath(),
            aaguid: $stored->aaguid ? Uuid::fromString($stored->aaguid) : Uuid::fromString('00000000-0000-0000-0000-000000000000'),
            credentialPublicKey: base64_decode((string) $stored->public_key, true) ?: '',
            userHandle: (string) $user->id,
            counter: (int) $stored->sign_count,
            backupEligible: (bool) $stored->backup_eligible,
            backupStatus: (bool) $stored->backup_state,
            uvInitialized: true,
        );

        $rpId = (string) config('central.webauthn.rp_id', 'localhost');
        $updatedRecord = $this->assertionValidator->check(
            $record,
            $credential->response,
            $options,
            $rpId,
            (string) $user->id
        );

        if (! $credential->response->authenticatorData->isUserVerified()) {
            throw new RuntimeException('User verification is mandatory.');
        }

        $stored->forceFill([
            'sign_count' => $updatedRecord->counter,
            'backup_state' => (bool) $updatedRecord->backupStatus,
            'last_used_at' => now('UTC'),
        ])->save();

        return $stored;
    }

    public function revokeCredential(PlatformUser $user, int $credentialId): PlatformWebauthnCredential
    {
        return DB::connection('central')->transaction(function () use ($user, $credentialId): PlatformWebauthnCredential {
            $credential = PlatformWebauthnCredential::query()
                ->where('id', $credentialId)
                ->where('platform_user_id', $user->id)
                ->where('status', 'active')
                ->first();

            if (! $credential instanceof PlatformWebauthnCredential) {
                throw new RuntimeException('Active credential not found.');
            }

            $activeCount = PlatformWebauthnCredential::query()
                ->where('platform_user_id', $user->id)
                ->where('status', 'active')
                ->count();

            if ($user->requiresWebAuthn() && $activeCount <= 1) {
                throw new LogicException('Cannot revoke the last active passkey for a WebAuthn-required identity.');
            }

            $credential->forceFill([
                'status' => 'revoked',
                'revoked_at' => now('UTC'),
            ])->save();

            $this->auditLogger->record(
                action: 'central.webauthn.revoked',
                result: 'success',
                actorReference: (string) $user->id,
                actorType: 'platform_user',
                targetType: 'platform_webauthn_credential',
                targetReference: (string) $credential->id,
                metadata: ['credential_kind' => $credential->credential_kind],
            );

            return $credential;
        });
    }
}
