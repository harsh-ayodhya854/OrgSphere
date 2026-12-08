<?php

namespace Tests\Feature;

use App\Enums\PlatformBootstrapStatus;
use App\Services\Central\CentralDatabaseHealthCheck;
use App\Services\Central\PlatformAuditLogger;
use App\Services\Central\PlatformBootstrapStateService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;

class CentralDatabaseFoundationTest extends TestCase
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
            '--path' => 'database/migrations/central',
            '--force' => true,
        ])->assertExitCode(0);

        $this->seedBootstrapState();
    }

    public function test_central_schema_has_expected_identity_registry_and_security_tables(): void
    {
        foreach ([
            'platform_users',
            'platform_user_capabilities',
            'platform_developer_identity',
            'platform_bootstrap_state',
            'organizations',
            'tenant_databases',
            'organization_domains',
            'tenant_provisioning_logs',
            'tenant_migration_status',
            'platform_audit_logs',
            'platform_monitoring_snapshots',
            'platform_error_logs',
            'platform_webauthn_credentials',
            'platform_recovery_codes',
        ] as $table) {
            $this->assertTrue(Schema::connection('central_migration')->hasTable($table), "Missing {$table}.");
        }

        $this->assertSame(
            5,
            DB::connection('central_migration')->table('central_migrations')->count()
        );
        $this->assertSame(
            'uninitialized',
            DB::connection('central')->table('platform_bootstrap_state')->value('status')
        );
    }

    public function test_central_schema_enforces_single_tenant_database_per_organization(): void
    {
        $organizationId = $this->createOrganization();
        $now = now('UTC')->toDateTimeString();

        DB::connection('central_migration')->table('tenant_databases')->insert([
            'organization_id' => $organizationId,
            'opaque_database_name' => 'tenant_a',
            'cluster_reference' => 'local-test',
            'status' => 'pending',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        try {
            DB::connection('central_migration')->table('tenant_databases')->insert([
                'organization_id' => $organizationId,
                'opaque_database_name' => 'tenant_b',
                'cluster_reference' => 'local-test',
                'status' => 'pending',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $this->fail('A second tenant database for one organization was accepted.');
        } catch (QueryException) {
            $this->assertSame(
                1,
                DB::connection('central_migration')->table('tenant_databases')
                    ->where('organization_id', $organizationId)
                    ->count()
            );
        }
    }

    public function test_developer_designation_is_a_singleton_and_only_super_admin_is_a_central_role(): void
    {
        $userId = $this->createPlatformUser();
        $now = now('UTC')->toDateTimeString();

        DB::connection('central_migration')->table('platform_developer_identity')->insert([
            'singleton_key' => 'developer',
            'platform_user_id' => $userId,
            'status' => 'active',
            'designated_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        try {
            DB::connection('central_migration')->table('platform_developer_identity')->insert([
                'singleton_key' => 'developer',
                'platform_user_id' => $userId,
                'status' => 'active',
                'designated_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $this->fail('A second Developer designation was accepted.');
        } catch (QueryException) {
            $this->assertSame(
                1,
                DB::connection('central_migration')->table('platform_developer_identity')->count()
            );
        }

        try {
            DB::connection('central_migration')->table('platform_users')->insert([
                'display_name' => 'Tenant Admin',
                'email' => 'admin@example.test',
                'platform_role' => 'admin',
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $this->fail('A tenant role was accepted as a Central platform role.');
        } catch (QueryException) {
            $this->assertSame(1, DB::connection('central_migration')->table('platform_users')->count());
        }
    }

    public function test_bootstrap_state_retries_after_failure_and_rejects_stale_attempts(): void
    {
        $service = app(PlatformBootstrapStateService::class);
        $firstAttempt = $service->beginAttempt();
        $service->markFailed($firstAttempt, 'connection_failed');

        $this->assertSame(PlatformBootstrapStatus::FailedRecoverable, $service->currentStatus());

        $secondAttempt = $service->beginAttempt();

        try {
            $service->markFailed($firstAttempt, 'stale_attempt');
            $this->fail('A stale bootstrap attempt changed the state.');
        } catch (LogicException) {
            $this->assertSame(PlatformBootstrapStatus::InProgress, $service->currentStatus());
        }

        $service->markFailed($secondAttempt, 'retry_failed');
        $this->assertSame(PlatformBootstrapStatus::FailedRecoverable, $service->currentStatus());
    }

    public function test_bootstrap_cannot_complete_without_a_valid_developer_identity_and_primary_credential(): void
    {
        $service = app(PlatformBootstrapStateService::class);
        $attemptId = $service->beginAttempt();

        try {
            $service->markInitialized($attemptId);
            $this->fail('Bootstrap completed without a designated Developer identity.');
        } catch (LogicException) {
            $this->assertSame(PlatformBootstrapStatus::InProgress, $service->currentStatus());
        }

        $userId = $this->createPlatformUser();
        $now = now('UTC')->toDateTimeString();

        DB::connection('central_migration')->table('platform_developer_identity')->insert([
            'singleton_key' => 'developer',
            'platform_user_id' => $userId,
            'status' => 'active',
            'designated_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::connection('central_migration')->table('platform_user_capabilities')->insert([
            'platform_user_id' => $userId,
            'capability' => 'platform.developer_console.access',
            'status' => 'active',
            'granted_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        try {
            $service->markInitialized($attemptId);
            $this->fail('Bootstrap completed without an active primary credential record.');
        } catch (LogicException) {
            $this->assertSame(PlatformBootstrapStatus::InProgress, $service->currentStatus());
        }

        DB::connection('central_migration')->table('platform_webauthn_credentials')->insert([
            'platform_user_id' => $userId,
            'credential_id_hash' => hash('sha256', 'synthetic-feature-test-credential'),
            'public_key' => 'synthetic-test-public-key',
            'sign_count' => 0,
            'credential_kind' => 'primary',
            'backup_eligible' => false,
            'backup_state' => false,
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $service->markInitialized($attemptId);

        $this->assertSame(PlatformBootstrapStatus::Initialized, $service->currentStatus());
    }

    public function test_developer_designation_rejects_an_invalid_platform_user_reference(): void
    {
        $now = now('UTC')->toDateTimeString();

        try {
            DB::connection('central_migration')->table('platform_developer_identity')->insert([
                'singleton_key' => 'developer',
                'platform_user_id' => 999999,
                'status' => 'active',
                'designated_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $this->fail('A Developer designation accepted an unknown platform user.');
        } catch (QueryException) {
            $this->assertSame(
                0,
                DB::connection('central_migration')->table('platform_developer_identity')->count()
            );
        }
    }

    public function test_audit_metadata_redacts_sensitive_values_recursively(): void
    {
        app(PlatformAuditLogger::class)->record(
            action: 'platform.test.redaction',
            result: 'success',
            metadata: [
                'password' => 'not-persisted',
                'nested' => [
                    'access_token' => 'not-persisted',
                    'count' => 2,
                ],
            ],
        );

        $metadata = json_decode(
            DB::connection('central')->table('platform_audit_logs')->value('metadata'),
            true,
            flags: JSON_THROW_ON_ERROR
        );

        $this->assertSame('[REDACTED]', $metadata['password']);
        $this->assertSame('[REDACTED]', $metadata['nested']['access_token']);
        $this->assertSame(2, $metadata['nested']['count']);
        $this->assertStringNotContainsString('not-persisted', json_encode($metadata, JSON_THROW_ON_ERROR));
    }

    public function test_rollback_refuses_to_drop_schema_after_application_data_exists(): void
    {
        $this->createOrganization();
        $migration = require database_path(
            'migrations/central/2026_12_03_000005_create_central_webauthn_foundation_tables.php'
        );

        try {
            $migration->down();
            $this->fail('A rollback was allowed after Central application data was created.');
        } catch (LogicException) {
            $this->assertTrue(Schema::connection('central_migration')->hasTable('organizations'));
            $this->assertTrue(Schema::connection('central_migration')->hasTable('platform_webauthn_credentials'));
            $this->assertSame(1, DB::connection('central_migration')->table('organizations')->count());
        }
    }

    public function test_empty_central_migration_set_can_be_rolled_back_and_reapplied(): void
    {
        $this->artisan('migrate:rollback', [
            '--database' => 'central_migration',
            '--path' => 'database/migrations/central',
            '--step' => 5,
            '--force' => true,
        ])->assertExitCode(0);

        $this->assertFalse(Schema::connection('central_migration')->hasTable('platform_users'));
        $this->assertFalse(Schema::connection('central_migration')->hasTable('organizations'));

        $this->artisan('migrate', [
            '--database' => 'central_migration',
            '--path' => 'database/migrations/central',
            '--force' => true,
        ])->assertExitCode(0);

        $this->seedBootstrapState();
        $this->assertTrue(Schema::connection('central_migration')->hasTable('platform_users'));
        $this->assertSame(
            'uninitialized',
            DB::connection('central')->table('platform_bootstrap_state')->value('status')
        );
    }

    public function test_health_check_supports_sqlite_test_connection(): void
    {
        $result = app(CentralDatabaseHealthCheck::class)->check();

        $this->assertSame('ok', $result['status']);
        $this->assertSame('sqlite', $result['driver']);
    }

    private function createOrganization(): int
    {
        $now = now('UTC')->toDateTimeString();

        return (int) DB::connection('central_migration')->table('organizations')->insertGetId([
            'opaque_tenant_id' => (string) Str::uuid(),
            'legal_name' => 'Example Test Organization',
            'slug' => 'example-'.Str::lower(Str::random(8)),
            'status' => 'pending',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function seedBootstrapState(): void
    {
        $now = now('UTC')->toDateTimeString();

        DB::connection('central_migration')->table('platform_bootstrap_state')->insert([
            'state_key' => 'platform',
            'status' => 'uninitialized',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function createPlatformUser(): int
    {
        $now = now('UTC')->toDateTimeString();

        return (int) DB::connection('central_migration')->table('platform_users')->insertGetId([
            'display_name' => 'Synthetic Test Developer',
            'email' => Str::uuid().'@example.test',
            'platform_role' => 'super_admin',
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
