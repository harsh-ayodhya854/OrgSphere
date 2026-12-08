<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Http\Middleware\Central\RequireCentralReverification;
use App\Models\Central\PlatformUser;
use App\Models\Central\PlatformWebauthnCredential;
use App\Services\Central\CentralWebAuthnService;
use App\Services\Central\PlatformAuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use LogicException;
use Throwable;

class CentralWebAuthnController extends Controller
{
    private const SESSION_REG_CHALLENGE = 'central_webauthn_registration';

    private const SESSION_AUTH_CHALLENGE = 'central_webauthn_authentication';

    public function __construct(
        private readonly CentralWebAuthnService $webAuthnService,
        private readonly PlatformAuditLogger $auditLogger,
    ) {}

    public function listCredentials(): JsonResponse
    {
        /** @var PlatformUser $user */
        $user = Auth::guard('central')->user();

        $credentials = $user->webauthnCredentials()
            ->orderBy('id')
            ->get()
            ->map(static fn (PlatformWebauthnCredential $cred): array => [
                'id' => $cred->id,
                'credential_kind' => $cred->credential_kind,
                'label' => $cred->label,
                'status' => $cred->status,
                'backup_eligible' => $cred->backup_eligible,
                'backup_state' => $cred->backup_state,
                'transports' => $cred->transports,
                'last_used_at' => $cred->last_used_at?->toIso8601String(),
                'revoked_at' => $cred->revoked_at?->toIso8601String(),
                'created_at' => $cred->created_at?->toIso8601String(),
            ])
            ->values();

        return response()->json(['credentials' => $credentials]);
    }

    public function registrationOptions(Request $request): JsonResponse
    {
        /** @var PlatformUser $user */
        $user = Auth::guard('central')->user();

        $validated = $request->validate([
            'credential_kind' => ['required', 'in:primary,backup'],
        ]);

        $throttleKey = 'central-webauthn-reg:'.$user->id.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, (int) config('central.webauthn.max_attempts', 5))) {
            return response()->json(['message' => 'Too many passkey registration attempts.'], 429);
        }
        RateLimiter::hit($throttleKey, (int) config('central.webauthn.decay_seconds', 60));

        $payload = $this->webAuthnService->createRegistrationOptions($user, $validated['credential_kind']);

        $request->session()->put(self::SESSION_REG_CHALLENGE, [
            'user_id' => $user->id,
            'credential_kind' => $validated['credential_kind'],
            'options_json' => $payload['options_json'],
            'expires_at' => $payload['expires_at'],
        ]);

        return response()->json(['options' => $payload['options']]);
    }

    public function verifyRegistration(Request $request): JsonResponse
    {
        /** @var PlatformUser $user */
        $user = Auth::guard('central')->user();

        $validated = $request->validate([
            'credential' => ['required', 'array'],
            'label' => ['nullable', 'string', 'max:100'],
            'replace_credential_id' => ['nullable', 'integer'],
        ]);

        // Pull immediately for one-time challenge consumption (prevents replay).
        $challengeState = $request->session()->pull(self::SESSION_REG_CHALLENGE);

        if (! \is_array($challengeState)
            || ($challengeState['user_id'] ?? null) !== $user->id
            || ($challengeState['expires_at'] ?? 0) < now('UTC')->getTimestamp()) {
            $this->auditLogger->record(
                action: 'central.webauthn.register.failure',
                result: 'failure',
                actorReference: (string) $user->id,
                actorType: 'platform_user',
                reasonCode: 'challenge_missing_or_expired',
            );

            return response()->json(['message' => 'Registration challenge is missing or expired.'], 422);
        }

        try {
            $credentialJson = json_encode($validated['credential'], JSON_THROW_ON_ERROR);
            $stored = $this->webAuthnService->verifyRegistration(
                user: $user,
                credentialJson: $credentialJson,
                optionsJson: (string) $challengeState['options_json'],
                credentialKind: (string) $challengeState['credential_kind'],
                label: $validated['label'] ?? null,
                replaceCredentialId: $validated['replace_credential_id'] ?? null,
            );

            if (($validated['replace_credential_id'] ?? null) !== null) {
                $request->session()->regenerate();
            }

            return response()->json([
                'credential' => [
                    'id' => $stored->id,
                    'credential_kind' => $stored->credential_kind,
                    'label' => $stored->label,
                    'status' => $stored->status,
                ],
            ], 201);
        } catch (Throwable $e) {
            report($e);
            $this->auditLogger->record(
                action: 'central.webauthn.register.failure',
                result: 'failure',
                actorReference: (string) $user->id,
                actorType: 'platform_user',
                reasonCode: 'attestation_verification_failed',
            );

            return response()->json(['message' => 'Passkey registration verification failed.'], 422);
        }
    }

    public function authenticationOptions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:254'],
        ]);

        $email = Str::lower(trim($validated['email']));
        $throttleKey = 'central-webauthn-auth:'.$email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, (int) config('central.webauthn.max_attempts', 5))) {
            $this->auditLogger->record(
                action: 'central.webauthn.login.throttled',
                result: 'failure',
                actorReference: $email,
                actorType: 'system',
                reasonCode: 'rate_limited',
            );

            return response()->json(['message' => 'Too many authentication attempts.'], 429);
        }

        $user = PlatformUser::query()->where('email', $email)->first();

        if (! $user instanceof PlatformUser || ! $user->isActive()) {
            RateLimiter::hit($throttleKey, (int) config('central.webauthn.decay_seconds', 60));

            return response()->json(['message' => 'Unable to initiate passkey authentication.'], 401);
        }

        try {
            $payload = $this->webAuthnService->createAssertionOptions($user);

            $request->session()->put(self::SESSION_AUTH_CHALLENGE, [
                'user_id' => $user->id,
                'options_json' => $payload['options_json'],
                'expires_at' => $payload['expires_at'],
            ]);

            return response()->json(['options' => $payload['options']]);
        } catch (Throwable) {
            RateLimiter::hit($throttleKey, (int) config('central.webauthn.decay_seconds', 60));

            return response()->json(['message' => 'Unable to initiate passkey authentication.'], 401);
        }
    }

    public function verifyAuthentication(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'credential' => ['required', 'array'],
        ]);

        $challengeState = $request->session()->pull(self::SESSION_AUTH_CHALLENGE);

        if (! \is_array($challengeState)
            || ($challengeState['expires_at'] ?? 0) < now('UTC')->getTimestamp()) {
            $this->auditLogger->record(
                action: 'central.webauthn.login.failure',
                result: 'failure',
                actorType: 'system',
                reasonCode: 'challenge_missing_or_expired',
            );

            return response()->json(['message' => 'Authentication challenge is missing or expired.'], 401);
        }

        $user = PlatformUser::query()->find($challengeState['user_id'] ?? 0);

        if (! $user instanceof PlatformUser || ! $user->isActive()) {
            return response()->json(['message' => 'Authentication failed.'], 401);
        }

        $throttleKey = 'central-webauthn-auth:'.$user->email.'|'.$request->ip();

        try {
            $credentialJson = json_encode($validated['credential'], JSON_THROW_ON_ERROR);
            $usedCredential = $this->webAuthnService->verifyAssertion(
                user: $user,
                credentialJson: $credentialJson,
                optionsJson: (string) $challengeState['options_json'],
            );

            RateLimiter::clear($throttleKey);

            Auth::guard('central')->login($user, false);
            $request->session()->regenerate();
            $request->session()->forget([
                RequireCentralReverification::SESSION_KEY,
                CentralRecoveryController::SESSION_RECOVERY_ONLY,
            ]);
            $user->forceFill(['last_login_at' => now('UTC')])->save();

            $this->auditLogger->record(
                action: 'central.login.success',
                result: 'success',
                actorReference: (string) $user->id,
                actorType: 'platform_user',
                targetType: 'platform_webauthn_credential',
                targetReference: (string) $usedCredential->id,
                metadata: [
                    'ip' => $request->ip(),
                    'auth_method' => 'webauthn',
                    'credential_kind' => $usedCredential->credential_kind,
                ],
            );

            return response()->json([
                'authenticated' => true,
                'user_id' => $user->id,
                'is_developer' => $user->isDeveloper(),
            ]);
        } catch (Throwable) {
            RateLimiter::hit($throttleKey, (int) config('central.webauthn.decay_seconds', 60));

            $this->auditLogger->record(
                action: 'central.webauthn.login.failure',
                result: 'failure',
                actorReference: (string) $user->id,
                actorType: 'platform_user',
                reasonCode: 'assertion_verification_failed',
            );

            return response()->json(['message' => 'Passkey verification failed.'], 401);
        }
    }

    public function revokeCredential(Request $request, int $credentialId): JsonResponse
    {
        /** @var PlatformUser $user */
        $user = Auth::guard('central')->user();

        try {
            $revoked = $this->webAuthnService->revokeCredential($user, $credentialId);
            $request->session()->regenerate();

            return response()->json([
                'revoked' => true,
                'credential_id' => $revoked->id,
            ]);
        } catch (LogicException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (Throwable) {
            return response()->json(['message' => 'Credential revocation failed.'], 404);
        }
    }
}
