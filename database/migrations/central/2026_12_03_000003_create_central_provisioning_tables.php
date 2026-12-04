<?php

use App\Database\Migrations\SafeCentralMigration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends SafeCentralMigration
{
    public function up(): void
    {
        Schema::connection('central_migration')->create('tenant_provisioning_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_platform_user_id')
                ->nullable()
                ->constrained('platform_users')
                ->restrictOnDelete();
            $table->uuid('request_id')->index();
            $table->enum('state', [
                'pending',
                'provisioning',
                'active',
                'provisioning_failed',
                'suspended',
                'archived',
            ]);
            $table->enum('result', ['started', 'success', 'failure']);
            $table->string('failure_code', 80)->nullable();
            $table->unsignedSmallInteger('retry_count')->default(0);
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'created_at']);
        });

        Schema::connection('central_migration')->create('tenant_migration_status', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_database_id')->constrained()->restrictOnDelete();
            $table->string('migration_name', 191);
            $table->unsignedInteger('batch')->nullable();
            $table->enum('status', ['pending', 'running', 'completed', 'failed'])->default('pending');
            $table->string('failure_code', 80)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['tenant_database_id', 'migration_name']);
            $table->index(['tenant_database_id', 'status']);
        });
    }

    public function down(): void
    {
        $this->assertSafeToRollback();
        $this->dropCentralTables([
            'tenant_migration_status',
            'tenant_provisioning_logs',
        ]);
    }
};
