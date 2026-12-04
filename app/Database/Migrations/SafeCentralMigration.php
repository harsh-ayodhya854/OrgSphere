<?php

namespace App\Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;

abstract class SafeCentralMigration extends Migration
{
    private const DATA_TABLES = [
        'platform_users',
        'platform_user_capabilities',
        'platform_developer_identity',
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
    ];

    protected function assertSafeToRollback(): void
    {
        $connection = DB::connection('central_migration');

        foreach (self::DATA_TABLES as $table) {
            if (Schema::connection('central_migration')->hasTable($table)
                && $connection->table($table)->exists()) {
                throw new LogicException("Refusing to roll back Central schema while {$table} contains data.");
            }
        }

        if (! Schema::connection('central_migration')->hasTable('platform_bootstrap_state')) {
            return;
        }

        $states = $connection->table('platform_bootstrap_state')->get();

        if ($states->isEmpty()) {
            return;
        }

        if ($states->count() !== 1) {
            throw new LogicException('Refusing to roll back Central schema with unexpected bootstrap state.');
        }

        $state = $states->first();

        if ($state->state_key !== 'platform'
            || $state->status !== 'uninitialized'
            || $state->attempt_id !== null
            || $state->failure_code !== null
            || $state->started_at !== null
            || $state->completed_at !== null) {
            throw new LogicException('Refusing to roll back Central schema after bootstrap state has changed.');
        }
    }

    protected function dropCentralTables(array $tables): void
    {
        foreach ($tables as $table) {
            Schema::connection('central_migration')->drop($table);
        }
    }
}
