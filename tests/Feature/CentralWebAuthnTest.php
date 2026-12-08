<?php

namespace Tests\Feature;

use App\Enums\PlatformBootstrapStatus;
use App\Models\Central\PlatformDeveloperIdentity;
use App\Models\Central\PlatformUser;
use App\Models\Central\PlatformUserCapability;
use App\Models\Central\PlatformWebauthnCredential;
use CBOR\ByteStringObject;
use CBOR\MapItem;
use CBOR\MapObject;
use CBOR\NegativeIntegerObject;
use CBOR\TextStringObject;
use CBOR\UnsignedIntegerObject;
use Illuminate\Support\Facades\DB;
use ParagonIE\ConstantTime\Base64UrlSafe;
use Tests\TestCase;

class CentralWebAuthnTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $sqlite = config('database.connections.sqlite');

        config([
            'database.connections.central' => $sqlite,
            'database.connections.central_migration' => $sqlite,
            'database.migrations.table' => 'central_migrations',
        ]);

        DB::purge('central');
        DB::purge('central_migration');

        $this->artisan('migrate:fresh', [
            '--database' => 'central_migration',
            '--path' => [
                'database/migrations/central',
                'database/migrations/central_phase3',
            ],
            '--force' => true,
        ])->assertExitCode(0);

        DB::connection('central')->table('platform_bootstrap_state')->insert([
            'state_key' => 'platform',
            'status' => PlatformBootstrapStatus::Uninitialized->value,
            'created_at' => now('UTC')->toDateTimeString(),
            'updated_at' => now('UTC')->toDateTimeString(),
        ]);
    }

    public function test_developer_can_register_primary_and_separate_backup_passkeys_and_authenticate(): void
    {
        $dev = $this->createDeveloper();
        $this->actingAs($dev, 'central');

        // 1. Register primary passkey
        $regOpts = $this->postJson('/platform/webauthn/register/options', [
            'credential_kind' => 'primary',
        ])->assertOk()->json('options');

        $primaryKey = $this->generateEcKeyPair();
        $primaryCredId = random_bytes(16);
        $attestationPayload = $this->buildAttestationCredential(
            credentialId: $primaryCredId,
            challengeB64: $regOpts['challenge'],
            origin: 'https://localhost',
            rpId: 'localhost',
            publicKey: $primaryKey,
            userVerified: true,
        );

        $this->postJson('/platform/webauthn/register/verify', [
            'credential' => $attestationPayload,
            'label' => 'Primary YubiKey',
        ])->assertCreated()
            ->assertJsonPath('credential.credential_kind', 'primary')
            ->assertJsonPath('credential.status', 'active');

        // 2. Same credential ID cannot be registered again as backup
        $dupOpts = $this->postJson('/platform/webauthn/register/options', [
            'credential_kind' => 'backup',
        ])->assertOk()->json('options');

        $dupPayload = $this->buildAttestationCredential(
            credentialId: $primaryCredId,
            challengeB64: $dupOpts['challenge'],
            origin: 'https://localhost',
            rpId: 'localhost',
            publicKey: $primaryKey,
            userVerified: true,
        );

        $this->postJson('/platform/webauthn/register/verify', [
            'credential' => $dupPayload,
            'label' => 'Duplicate Should Fail',
        ])->assertStatus(422);

        // 3. Separate backup passkey succeeds
        $backupOpts = $this->postJson('/platform/webauthn/register/options', [
            'credential_kind' => 'backup',
        ])->assertOk()->json('options');

        $backupKey = $this->generateEcKeyPair();
        $backupCredId = random_bytes(16);
        $backupPayload = $this->buildAttestationCredential(
            credentialId: $backupCredId,
            challengeB64: $backupOpts['challenge'],
            origin: 'https://localhost',
            rpId: 'localhost',
            publicKey: $backupKey,
            userVerified: true,
        );

        $backupResponse = $this->postJson('/platform/webauthn/register/verify', [
            'credential' => $backupPayload,
            'label' => 'Backup Security Key',
        ])->assertCreated()
            ->assertJsonPath('credential.credential_kind', 'backup');

        // 4. Listing credentials never exposes public_key or raw credential_id
        $list = $this->getJson('/platform/webauthn/credentials')->assertOk()->json('credentials');
        $this->assertCount(2, $list);
        $this->assertArrayNotHasKey('public_key', $list[0]);
        $this->assertArrayNotHasKey('credential_id', $list[0]);

        // 5. Logout and authenticate with primary passkey
        $this->postJson('/platform/logout')->assertOk();
        $this->assertGuest('central');

        $authOpts = $this->postJson('/platform/webauthn/login/options', [
            'email' => $dev->email,
        ])->assertOk()->json('options');

        $assertion = $this->buildAssertionCredential(
            credentialId: $primaryCredId,
            challengeB64: $authOpts['challenge'],
            origin: 'https://localhost',
            rpId: 'localhost',
            privateKeyPem: $primaryKey['private_pem'],
            userHandle: (string) $dev->id,
            signCount: 1,
            userVerified: true,
        );

        $this->postJson('/platform/webauthn/login/verify', [
            'credential' => $assertion,
        ])->assertOk()
            ->assertJsonPath('authenticated', true)
            ->assertJsonPath('is_developer', true);

        $this->assertAuthenticatedAs($dev, 'central');

        // 6. Revoking a passkey requires recent re-verification; once reverified, backup can be revoked while last active cannot
        $backupId = $backupResponse->json('credential.id');
        $this->deleteJson("/platform/webauthn/credentials/{$backupId}")->assertStatus(403);

        $reverifyOpts = $this->postJson('/platform/reverify/options')->assertOk()->json('options');
        $reverifyAssertion = $this->buildAssertionCredential(
            credentialId: $primaryCredId,
            challengeB64: $reverifyOpts['challenge'],
            origin: 'https://localhost',
            rpId: 'localhost',
            privateKeyPem: $primaryKey['private_pem'],
            userHandle: (string) $dev->id,
            signCount: 2,
            userVerified: true,
        );
        $this->postJson('/platform/reverify/verify', ['credential' => $reverifyAssertion])
            ->assertOk()
            ->assertJsonPath('reverified', true);

        $this->deleteJson("/platform/webauthn/credentials/{$backupId}")->assertOk();

        $primaryId = PlatformWebauthnCredential::query()
            ->where('platform_user_id', $dev->id)
            ->where('status', 'active')
            ->value('id');

        $this->deleteJson("/platform/webauthn/credentials/{$primaryId}")->assertStatus(422);
    }

    public function test_webauthn_rejects_wrong_origin_wrong_rp_missing_uv_and_replay(): void
    {
        $dev = $this->createDeveloper();
        $this->actingAs($dev, 'central');

        // Register valid primary passkey
        $regOpts = $this->postJson('/platform/webauthn/register/options', [
            'credential_kind' => 'primary',
        ])->assertOk()->json('options');

        $key = $this->generateEcKeyPair();
        $credId = random_bytes(16);

        // Wrong origin during registration
        $wrongOriginReg = $this->buildAttestationCredential($credId, $regOpts['challenge'], 'https://evil.example', 'localhost', $key, true);
        $this->postJson('/platform/webauthn/register/verify', ['credential' => $wrongOriginReg])->assertStatus(422);

        // Replayed registration challenge fails (already consumed above)
        $validReg = $this->buildAttestationCredential($credId, $regOpts['challenge'], 'https://localhost', 'localhost', $key, true);
        $this->postJson('/platform/webauthn/register/verify', ['credential' => $validReg])->assertStatus(422);

        // Missing UV during registration fails
        $regOpts2 = $this->postJson('/platform/webauthn/register/options', ['credential_kind' => 'primary'])->assertOk()->json('options');
        $noUvReg = $this->buildAttestationCredential($credId, $regOpts2['challenge'], 'https://localhost', 'localhost', $key, false);
        $this->postJson('/platform/webauthn/register/verify', ['credential' => $noUvReg])->assertStatus(422);

        // Complete valid registration
        $regOpts3 = $this->postJson('/platform/webauthn/register/options', ['credential_kind' => 'primary'])->assertOk()->json('options');
        $validReg2 = $this->buildAttestationCredential($credId, $regOpts3['challenge'], 'https://localhost', 'localhost', $key, true);
        $this->postJson('/platform/webauthn/register/verify', ['credential' => $validReg2])->assertCreated();

        $this->postJson('/platform/logout')->assertOk();

        // Wrong origin during assertion
        $authOpts1 = $this->postJson('/platform/webauthn/login/options', ['email' => $dev->email])->assertOk()->json('options');
        $badOriginAssertion = $this->buildAssertionCredential($credId, $authOpts1['challenge'], 'https://evil.example', 'localhost', $key['private_pem'], (string) $dev->id, 1, true);
        $this->postJson('/platform/webauthn/login/verify', ['credential' => $badOriginAssertion])->assertStatus(401);

        // Wrong RP ID during assertion
        $authOpts2 = $this->postJson('/platform/webauthn/login/options', ['email' => $dev->email])->assertOk()->json('options');
        $badRpAssertion = $this->buildAssertionCredential($credId, $authOpts2['challenge'], 'https://localhost', 'evil.example', $key['private_pem'], (string) $dev->id, 1, true);
        $this->postJson('/platform/webauthn/login/verify', ['credential' => $badRpAssertion])->assertStatus(401);

        // Missing UV during assertion
        $authOpts3 = $this->postJson('/platform/webauthn/login/options', ['email' => $dev->email])->assertOk()->json('options');
        $noUvAssertion = $this->buildAssertionCredential($credId, $authOpts3['challenge'], 'https://localhost', 'localhost', $key['private_pem'], (string) $dev->id, 1, false);
        $this->postJson('/platform/webauthn/login/verify', ['credential' => $noUvAssertion])->assertStatus(401);

        // Valid assertion with signCount = 5
        $authOpts4 = $this->postJson('/platform/webauthn/login/options', ['email' => $dev->email])->assertOk()->json('options');
        $validAssertion = $this->buildAssertionCredential($credId, $authOpts4['challenge'], 'https://localhost', 'localhost', $key['private_pem'], (string) $dev->id, 5, true);
        $this->postJson('/platform/webauthn/login/verify', ['credential' => $validAssertion])->assertOk();

        // Replayed challenge fails
        $this->postJson('/platform/logout')->assertOk();
        $this->postJson('/platform/webauthn/login/verify', ['credential' => $validAssertion])->assertStatus(401);

        // Stale signCount (<= 5) fails replay check
        $authOpts5 = $this->postJson('/platform/webauthn/login/options', ['email' => $dev->email])->assertOk()->json('options');
        $staleCounterAssertion = $this->buildAssertionCredential($credId, $authOpts5['challenge'], 'https://localhost', 'localhost', $key['private_pem'], (string) $dev->id, 4, true);
        $this->postJson('/platform/webauthn/login/verify', ['credential' => $staleCounterAssertion])->assertStatus(401);
    }

    private function createDeveloper(): PlatformUser
    {
        $user = new PlatformUser([
            'display_name' => 'Platform Developer',
            'email' => 'dev@orgsphere.test',
        ]);
        $user->platform_role = PlatformUser::ROLE_SUPER_ADMIN;
        $user->status = 'active';
        $user->save();

        PlatformUserCapability::query()->create([
            'platform_user_id' => $user->id,
            'capability' => PlatformUser::CAPABILITY_DEVELOPER_CONSOLE,
            'status' => 'active',
        ]);

        PlatformDeveloperIdentity::query()->create([
            'singleton_key' => PlatformDeveloperIdentity::SINGLETON_KEY,
            'platform_user_id' => $user->id,
            'status' => 'active',
        ]);

        return $user;
    }

    /**
     * @return array{private_pem: string, x: string, y: string}
     */
    private function generateEcKeyPair(): array
    {
        $options = [
            'curve_name' => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
        ];

        $res = openssl_pkey_new($options);
        if ($res === false) {
            $fallbackConf = dirname(PHP_BINARY).'/extras/ssl/openssl.cnf';
            if (is_file($fallbackConf)) {
                $options['config'] = $fallbackConf;
                $res = openssl_pkey_new($options);
            }
        }

        $this->assertNotFalse($res, 'Failed to generate EC key pair via OpenSSL.');
        $details = openssl_pkey_get_details($res);
        openssl_pkey_export($res, $privatePem, null, $options);

        return [
            'private_pem' => $privatePem,
            'x' => str_pad($details['ec']['x'], 32, "\0", STR_PAD_LEFT),
            'y' => str_pad($details['ec']['y'], 32, "\0", STR_PAD_LEFT),
        ];
    }

    /**
     * @param  array{private_pem: string, x: string, y: string}  $publicKey
     * @return array<string, mixed>
     */
    private function buildAttestationCredential(
        string $credentialId,
        string $challengeB64,
        string $origin,
        string $rpId,
        array $publicKey,
        bool $userVerified,
    ): array {
        $coseKey = MapObject::create([
            MapItem::create(UnsignedIntegerObject::create(1), UnsignedIntegerObject::create(2)),  // kty: EC2
            MapItem::create(UnsignedIntegerObject::create(3), NegativeIntegerObject::create(-7)), // alg: ES256
            MapItem::create(NegativeIntegerObject::create(-1), UnsignedIntegerObject::create(1)), // crv: P-256
            MapItem::create(NegativeIntegerObject::create(-2), ByteStringObject::create($publicKey['x'])),
            MapItem::create(NegativeIntegerObject::create(-3), ByteStringObject::create($publicKey['y'])),
        ]);

        $rpIdHash = hash('sha256', $rpId, true);
        $flags = 0x01 | 0x40 | ($userVerified ? 0x04 : 0x00); // UP + AT + optional UV
        $aaguid = str_repeat("\0", 16);
        $credIdLen = pack('n', strlen($credentialId));
        $authData = $rpIdHash.chr($flags).pack('N', 0).$aaguid.$credIdLen.$credentialId.(string) $coseKey;

        $attestationObject = (string) MapObject::create([
            MapItem::create(TextStringObject::create('fmt'), TextStringObject::create('none')),
            MapItem::create(TextStringObject::create('attStmt'), MapObject::create([])),
            MapItem::create(TextStringObject::create('authData'), ByteStringObject::create($authData)),
        ]);

        $clientDataJson = json_encode([
            'type' => 'webauthn.create',
            'challenge' => $challengeB64,
            'origin' => $origin,
            'crossOrigin' => false,
        ], JSON_THROW_ON_ERROR);

        $credIdB64 = Base64UrlSafe::encodeUnpadded($credentialId);

        return [
            'id' => $credIdB64,
            'rawId' => $credIdB64,
            'type' => 'public-key',
            'response' => [
                'clientDataJSON' => Base64UrlSafe::encodeUnpadded($clientDataJson),
                'attestationObject' => Base64UrlSafe::encodeUnpadded($attestationObject),
                'transports' => ['internal'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildAssertionCredential(
        string $credentialId,
        string $challengeB64,
        string $origin,
        string $rpId,
        string $privateKeyPem,
        string $userHandle,
        int $signCount,
        bool $userVerified,
    ): array {
        $rpIdHash = hash('sha256', $rpId, true);
        $flags = 0x01 | ($userVerified ? 0x04 : 0x00); // UP + optional UV
        $authData = $rpIdHash.chr($flags).pack('N', $signCount);

        $clientDataJson = json_encode([
            'type' => 'webauthn.get',
            'challenge' => $challengeB64,
            'origin' => $origin,
            'crossOrigin' => false,
        ], JSON_THROW_ON_ERROR);

        $signedData = $authData.hash('sha256', $clientDataJson, true);
        openssl_sign($signedData, $signature, $privateKeyPem, OPENSSL_ALGO_SHA256);

        $credIdB64 = Base64UrlSafe::encodeUnpadded($credentialId);

        return [
            'id' => $credIdB64,
            'rawId' => $credIdB64,
            'type' => 'public-key',
            'response' => [
                'clientDataJSON' => Base64UrlSafe::encodeUnpadded($clientDataJson),
                'authenticatorData' => Base64UrlSafe::encodeUnpadded($authData),
                'signature' => Base64UrlSafe::encodeUnpadded($signature),
                'userHandle' => Base64UrlSafe::encodeUnpadded($userHandle),
            ],
        ];
    }
}
