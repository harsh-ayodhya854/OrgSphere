<?php

namespace Tests\Feature;

use App\Models\Central\PlatformDeveloperIdentity;
use App\Models\Central\PlatformUser;
use App\Models\Central\PlatformUserCapability;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class CentralAuthenticationTest extends TestCase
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

        $this->seedBootstrapState();
    }

    public function test_super_admin_can_login_with_session_regeneration_and_isolated_cookie(): void
    {
        config(['session.driver' => 'file']);
        app('session')->forgetDrivers();

        $user = $this->createPlatformUser('admin@orgsphere.test', 'StrongPass!123');

        $initialSessionId = $this->app['session']->getId();

        $response = $this->postJson('/platform/login', [
            'email' => 'admin@orgsphere.test',
            'password' => 'StrongPass!123',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.email', 'admin@orgsphere.test')
            ->assertJsonPath('user.platform_role', 'super_admin')
            ->assertJsonPath('user.is_developer', false)
            ->assertCookie('orgsphere_central_session');

        $this->assertAuthenticatedAs($user, 'central');
        $this->assertFalse(Auth::guard('web')->check());
        $this->assertNotSame($initialSessionId, session()->getId());
        $this->assertNotNull($user->fresh()->last_login_at);

        $this->assertDatabaseHas('platform_audit_logs', [
            'action' => 'central.login.success',
            'result' => 'success',
            'actor_reference' => (string) $user->id,
        ], 'central');
    }

    public function test_invalid_credentials_are_rejected_and_audited(): void
    {
        $this->createPlatformUser('admin@orgsphere.test', 'StrongPass!123');

        $this->postJson('/platform/login', [
            'email' => 'admin@orgsphere.test',
            'password' => 'WrongPass',
        ])->assertStatus(401);

        $this->assertGuest('central');
        $this->assertDatabaseHas('platform_audit_logs', [
            'action' => 'central.login.failure',
            'result' => 'failure',
            'reason_code' => 'invalid_credentials',
        ], 'central');
    }

    public function test_web_user_cannot_authenticate_through_central_guard(): void
    {
        $webUser = new User([
            'name' => 'Tenant Or Web User',
            'email' => 'web@orgsphere.test',
            'password' => Hash::make('StrongPass!123'),
        ]);
        $webUser->id = 999;

        $this->actingAs($webUser, 'web');

        $this->getJson('/platform/me')->assertStatus(401);
        $this->assertFalse(Auth::guard('central')->check());
    }

    public function test_inactive_user_cannot_login_and_mid_session_suspension_revokes_access(): void
    {
        $suspended = $this->createPlatformUser('suspended@orgsphere.test', 'StrongPass!123', 'suspended');

        $this->postJson('/platform/login', [
            'email' => 'suspended@orgsphere.test',
            'password' => 'StrongPass!123',
        ])->assertStatus(403);

        $active = $this->createPlatformUser('active@orgsphere.test', 'StrongPass!123', 'active');
        $this->postJson('/platform/login', [
            'email' => 'active@orgsphere.test',
            'password' => 'StrongPass!123',
        ])->assertOk();

        $active->forceFill(['status' => 'disabled'])->save();

        $this->getJson('/platform/me')->assertStatus(401);
        $this->assertGuest('central');

        $this->assertDatabaseHas('platform_audit_logs', [
            'action' => 'central.session.revoked_inactive',
            'result' => 'failure',
            'actor_reference' => (string) $active->id,
        ], 'central');
    }

    public function test_developer_cannot_bypass_webauthn_with_password_only_login(): void
    {
        $dev = $this->createPlatformUser('dev@orgsphere.test', 'StrongPass!123');

        PlatformUserCapability::query()->create([
            'platform_user_id' => $dev->id,
            'capability' => PlatformUser::CAPABILITY_DEVELOPER_CONSOLE,
            'status' => 'active',
        ]);

        PlatformDeveloperIdentity::query()->create([
            'singleton_key' => PlatformDeveloperIdentity::SINGLETON_KEY,
            'platform_user_id' => $dev->id,
            'status' => 'active',
        ]);

        $this->postJson('/platform/login', [
            'email' => 'dev@orgsphere.test',
            'password' => 'StrongPass!123',
        ])->assertStatus(403);

        $this->assertGuest('central');
        $this->assertDatabaseHas('platform_audit_logs', [
            'action' => 'central.login.failure',
            'reason_code' => 'webauthn_required',
        ], 'central');
    }

    public function test_login_is_rate_limited_after_configured_attempts(): void
    {
        $this->createPlatformUser('admin@orgsphere.test', 'StrongPass!123');
        RateLimiter::clear('central-login:admin@orgsphere.test|127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/platform/login', [
                'email' => 'admin@orgsphere.test',
                'password' => 'WrongPass',
            ])->assertStatus(401);
        }

        $this->postJson('/platform/login', [
            'email' => 'admin@orgsphere.test',
            'password' => 'StrongPass!123',
        ])->assertStatus(429);

        $this->assertDatabaseHas('platform_audit_logs', [
            'action' => 'central.login.throttled',
            'reason_code' => 'rate_limited',
        ], 'central');
    }

    public function test_logout_invalidates_central_session(): void
    {
        $this->createPlatformUser('admin@orgsphere.test', 'StrongPass!123');

        $this->postJson('/platform/login', [
            'email' => 'admin@orgsphere.test',
            'password' => 'StrongPass!123',
        ])->assertOk();

        $this->getJson('/platform/me')->assertOk();

        $this->postJson('/platform/logout')->assertOk();

        $this->assertGuest('central');
        $this->getJson('/platform/me')->assertStatus(401);

        $this->assertDatabaseHas('platform_audit_logs', [
            'action' => 'central.logout',
            'result' => 'success',
        ], 'central');
    }

    private function createPlatformUser(string $email, string $password, string $status = 'active'): PlatformUser
    {
        $user = new PlatformUser([
            'display_name' => 'Test Admin',
            'email' => $email,
            'password' => $password,
        ]);
        $user->platform_role = PlatformUser::ROLE_SUPER_ADMIN;
        $user->status = $status;
        $user->save();

        return $user;
    }

    private function seedBootstrapState(): void
    {
        DB::connection('central')->table('platform_bootstrap_state')->insert([
            'state_key' => 'platform',
            'status' => 'uninitialized',
            'created_at' => now('UTC')->toDateTimeString(),
            'updated_at' => now('UTC')->toDateTimeString(),
        ]);
    }
}
