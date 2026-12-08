<?php

namespace Tests\Feature;

use App\Enums\PlatformBootstrapStatus;
use App\Models\Central\PlatformDeveloperIdentity;
use App\Models\Central\PlatformRecoveryCode;
use App\Models\Central\PlatformUser;
use App\Models\Central\PlatformUserCapability;
use App\Services\Central\PlatformRecoveryService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CentralRecoveryAndReverificationTest extends TestCase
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

    public function test_recovery_code_issuance_requires_reverification_and_stores_only_hashes(): void
    {
        $admin = $this->createPlatformUser('admin@orgsphere.test', 'StrongPass!123');
        $this->actingAs($admin, 'central');

        // Without re-verification, sensitive operation is denied
        $this->postJson('/platform/recovery/codes/issue')->assertStatus(403);

        // Wrong password for re-verification is denied
        $this->postJson('/platform/reverify/password', ['password' => 'Wrong'])->assertStatus(401);

        // Valid password re-verification unlocks sensitive operation
        $this->postJson('/platform/reverify/password', ['password' => 'StrongPass!123'])
            ->assertOk()
            ->assertJsonPath('reverified', true);

        $codes = $this->postJson('/platform/recovery/codes/issue')
            ->assertCreated()
            ->json('recovery_codes');

        $this->assertCount(8, $codes);

        // Database stores only SHA-256 hashes, never plaintext
        $storedHashes = PlatformRecoveryCode::query()
            ->where('platform_user_id', $admin->id)
            ->pluck('code_hash')
            ->all();

        $this->assertCount(8, $storedHashes);
        foreach ($codes as $plain) {
            $this->assertNotContains($plain, $storedHashes);
            $normalized = strtoupper(str_replace('-', '', $plain));
            $this->assertContains(hash('sha256', $normalized), $storedHashes);
        }

        // Audit logs contain no plaintext recovery codes
        $auditRows = DB::connection('central')->table('platform_audit_logs')->get();
        $serialized = json_encode($auditRows);
        foreach ($codes as $plain) {
            $this->assertStringNotContainsString($plain, $serialized);
        }
    }

    public function test_recovery_code_is_single_use_and_prevents_replay_and_double_consumption(): void
    {
        $dev = $this->createDeveloper();

        /** @var PlatformRecoveryService $service */
        $service = app(PlatformRecoveryService::class);
        $codes = $service->issueCodes($dev, 4);

        $firstCode = $codes[0];

        // First consumption succeeds
        $this->assertTrue($service->consumeCode($dev, $firstCode));

        // Second / concurrent consumption of same code fails
        $this->assertFalse($service->consumeCode($dev, $firstCode));

        // Re-issuing invalidates previous unused codes
        $newCodes = $service->issueCodes($dev, 4);
        $this->assertFalse($service->consumeCode($dev, $codes[1]));
        $this->assertTrue($service->consumeCode($dev, $newCodes[0]));
    }

    public function test_controlled_recovery_session_cannot_bypass_developer_passkey_requirement(): void
    {
        $dev = $this->createDeveloper();

        /** @var PlatformRecoveryService $service */
        $service = app(PlatformRecoveryService::class);
        $codes = $service->issueCodes($dev, 2);

        // Recover via HTTP endpoint
        $this->postJson('/platform/recovery/recover', [
            'email' => $dev->email,
            'recovery_code' => $codes[0],
        ])->assertOk()
            ->assertJsonPath('recovered', true)
            ->assertJsonPath('recovery_only', true);

        $this->assertAuthenticatedAs($dev, 'central');

        // Replay of same recovery code via HTTP fails
        $this->postJson('/platform/logout')->assertOk();
        $this->postJson('/platform/recovery/recover', [
            'email' => $dev->email,
            'recovery_code' => $codes[0],
        ])->assertStatus(401);

        // Log back in with second recovery code and verify Developer Console capability route is blocked
        $this->postJson('/platform/recovery/recover', [
            'email' => $dev->email,
            'recovery_code' => $codes[1],
        ])->assertOk();

        $this->getJson('/platform/developer/capability-check')
            ->assertStatus(403);

        $this->assertDatabaseHas('platform_audit_logs', [
            'action' => 'central.authorization.denied',
            'reason_code' => 'recovery_session_restricted',
        ], 'central');
    }

    private function createPlatformUser(string $email, string $password): PlatformUser
    {
        $user = new PlatformUser([
            'display_name' => 'Platform Admin',
            'email' => $email,
            'password' => $password,
        ]);
        $user->platform_role = PlatformUser::ROLE_SUPER_ADMIN;
        $user->status = 'active';
        $user->save();

        return $user;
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
}
