<?php

namespace Tests\Feature;

use App\Enums\PlatformBootstrapStatus;
use App\Models\Central\PlatformDeveloperIdentity;
use App\Models\Central\PlatformUser;
use App\Models\Central\PlatformUserCapability;
use App\Services\Central\PlatformBootstrapService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use LogicException;
use Tests\TestCase;

class CentralAuthorizationTest extends TestCase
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

    public function test_super_admin_without_developer_capability_retains_super_admin_access_but_is_denied_developer_route(): void
    {
        $admin = $this->createPlatformUser('super@orgsphere.test');

        $this->actingAs($admin, 'central');

        $this->getJson('/platform/super-admin/status')
            ->assertOk()
            ->assertJsonPath('authorized', true)
            ->assertJsonPath('is_developer', false);

        $this->getJson('/platform/developer/capability-check')->assertStatus(403);

        $this->assertTrue(Gate::forUser($admin)->allows('central-super-admin'));
        $this->assertFalse(Gate::forUser($admin)->allows('central-developer'));

        $this->assertDatabaseHas('platform_audit_logs', [
            'action' => 'central.authorization.denied',
            'reason_code' => 'missing_capability',
            'actor_reference' => (string) $admin->id,
        ], 'central');
    }

    public function test_developer_capability_alone_never_grants_super_admin_or_developer_authority(): void
    {
        $user = $this->createPlatformUser('caponly@orgsphere.test', 'active');

        PlatformUserCapability::query()->create([
            'platform_user_id' => $user->id,
            'capability' => PlatformUser::CAPABILITY_DEVELOPER_CONSOLE,
            'status' => 'active',
        ]);

        // Without active singleton designation, capability alone does not grant Developer identity.
        $this->actingAs($user, 'central');
        $this->getJson('/platform/developer/capability-check')->assertStatus(403);
        $this->assertFalse(Gate::forUser($user)->allows('central-developer'));
        $this->assertTrue(Gate::forUser($user)->allows('central-capability', PlatformUser::CAPABILITY_DEVELOPER_CONSOLE));

        // Even if a user has the capability, if they are not an active super_admin, Super Admin gate denies.
        $user->platform_role = 'non_super_admin';
        $this->assertFalse($user->isSuperAdmin());
        $this->assertFalse(Gate::forUser($user)->allows('central-super-admin'));
        $this->assertFalse(Gate::forUser($user)->allows('central-developer'));
    }

    public function test_bootstrap_creates_singleton_developer_once_and_rejects_second_bootstrap(): void
    {
        /** @var PlatformBootstrapService $bootstrap */
        $bootstrap = app(PlatformBootstrapService::class);

        $result = $bootstrap->beginDeveloperBootstrap('Platform Developer', 'developer@orgsphere.test');
        $developer = $result['user'];
        $attemptId = $result['attempt_id'];

        $this->assertTrue($developer->isSuperAdmin());
        $this->assertTrue($developer->isDeveloper());
        $this->assertSame(1, PlatformDeveloperIdentity::query()->count());
        $this->assertSame(
            PlatformBootstrapStatus::InProgress->value,
            DB::connection('central')->table('platform_bootstrap_state')->value('status')
        );

        // Register a primary WebAuthn credential record so bootstrap can complete
        DB::connection('central')->table('platform_webauthn_credentials')->insert([
            'platform_user_id' => $developer->id,
            'credential_id_hash' => hash('sha256', 'bootstrap-primary-cred'),
            'public_key' => 'bootstrap-public-key',
            'sign_count' => 0,
            'credential_kind' => 'primary',
            'backup_eligible' => false,
            'backup_state' => false,
            'status' => 'active',
            'created_at' => now('UTC')->toDateTimeString(),
            'updated_at' => now('UTC')->toDateTimeString(),
        ]);

        $bootstrap->completeDeveloperBootstrap($attemptId);

        $this->assertSame(
            PlatformBootstrapStatus::Initialized->value,
            DB::connection('central')->table('platform_bootstrap_state')->value('status')
        );

        $this->actingAs($developer, 'central');
        $this->getJson('/platform/super-admin/status')->assertOk();
        $this->getJson('/platform/developer/capability-check')->assertOk();

        $this->expectException(LogicException::class);
        $bootstrap->beginDeveloperBootstrap('Second Developer', 'second@orgsphere.test');
    }

    public function test_mass_assignment_cannot_escalate_platform_role_or_status(): void
    {
        $user = new PlatformUser([
            'display_name' => 'Mass Assign Test',
            'email' => 'mass@orgsphere.test',
            'platform_role' => 'super_admin',
            'status' => 'active',
        ]);

        $this->assertNull($user->platform_role);
        $this->assertNull($user->status);
    }

    public function test_unauthenticated_bootstrap_endpoint_does_not_exist(): void
    {
        $this->postJson('/platform/bootstrap', [
            'email' => 'attacker@orgsphere.test',
        ])->assertStatus(404);
    }

    private function createPlatformUser(string $email, string $status = 'active'): PlatformUser
    {
        $user = new PlatformUser([
            'display_name' => 'Platform Admin',
            'email' => $email,
            'password' => 'StrongPass!123',
        ]);
        $user->platform_role = PlatformUser::ROLE_SUPER_ADMIN;
        $user->status = $status;
        $user->save();

        return $user;
    }
}
