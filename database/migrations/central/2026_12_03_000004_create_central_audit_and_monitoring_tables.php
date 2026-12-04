<?php

use App\Database\Migrations\SafeCentralMigration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends SafeCentralMigration
{
    public function up(): void
    {
        Schema::connection('central_migration')->create('platform_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->enum('actor_type', ['system', 'platform_user']);
            $table->string('actor_reference', 191)->nullable();
            $table->foreignId('organization_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('action', 120);
            $table->enum('result', ['success', 'failure']);
            $table->string('target_type', 120)->nullable();
            $table->string('target_reference', 191)->nullable();
            $table->uuid('correlation_id')->nullable();
            $table->string('reason_code', 80)->nullable();
            $table->json('metadata')->nullable();
            $table->string('source_ip', 45)->nullable();
            $table->string('device_reference', 191)->nullable();
            $table->timestamp('occurred_at');
            $table->index(['actor_type', 'actor_reference', 'occurred_at'], 'platform_audit_actor_time_idx');
            $table->index(['organization_id', 'occurred_at']);
            $table->index(['action', 'occurred_at']);
        });

        Schema::connection('central_migration')->create('platform_monitoring_snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('metric_key', 120);
            $table->timestamp('period_start');
            $table->timestamp('period_end');
            $table->json('aggregate_values');
            $table->unsignedInteger('tenant_count')->nullable();
            $table->timestamp('recorded_at');
            $table->unique(['metric_key', 'period_start']);
            $table->index(['period_end', 'metric_key']);
        });

        Schema::connection('central_migration')->create('platform_error_logs', function (Blueprint $table) {
            $table->id();
            $table->enum('severity', ['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info']);
            $table->string('source', 120);
            $table->string('environment', 40);
            $table->char('fingerprint', 64);
            $table->unsignedInteger('occurrence_count')->default(1);
            $table->string('sanitized_message', 500)->nullable();
            $table->timestamp('first_seen_at');
            $table->timestamp('last_seen_at');
            $table->unique(['source', 'fingerprint']);
            $table->index(['severity', 'last_seen_at']);
        });
    }

    public function down(): void
    {
        $this->assertSafeToRollback();
        $this->dropCentralTables([
            'platform_error_logs',
            'platform_monitoring_snapshots',
            'platform_audit_logs',
        ]);
    }
};
