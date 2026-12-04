<?php

use App\Database\Migrations\SafeCentralMigration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends SafeCentralMigration
{
    public function up(): void
    {
        if (! Schema::connection('central_migration')->hasTable('platform_users')) {
            Schema::connection('central_migration')->create('platform_users', function (Blueprint $table) {
                $table->id();
                $table->string('display_name', 150);
                $table->string('email', 254)->unique();
                $table->enum('platform_role', ['super_admin']);
                $table->enum('status', ['active', 'suspended', 'disabled'])->default('active');
                $table->timestamps();
            });
        }

        if (! Schema::connection('central_migration')->hasTable('platform_bootstrap_state')) {
            Schema::connection('central_migration')->create('platform_bootstrap_state', function (Blueprint $table) {
                $table->enum('state_key', ['platform'])->primary();
                $table->enum('status', ['uninitialized', 'in_progress', 'failed_recoverable', 'initialized'])
                    ->default('uninitialized');
                $table->uuid('attempt_id')->nullable()->unique();
                $table->string('failure_code', 80)->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::connection('central_migration')->hasTable('platform_user_capabilities')) {
            Schema::connection('central_migration')->create('platform_user_capabilities', function (Blueprint $table) {
                $table->id();
                $table->foreignId('platform_user_id')->constrained('platform_users')->restrictOnDelete();
                $table->string('capability', 120);
                $table->enum('status', ['active', 'revoked'])->default('active');
                $table->foreignId('granted_by_platform_user_id')
                    ->nullable()
                    ->constrained('platform_users')
                    ->restrictOnDelete();
                $table->timestamp('granted_at')->useCurrent();
                $table->timestamps();
                $table->unique(['platform_user_id', 'capability']);
            });
        }

        if (! Schema::connection('central_migration')->hasTable('platform_developer_identity')) {
            Schema::connection('central_migration')->create('platform_developer_identity', function (Blueprint $table) {
                $table->enum('singleton_key', ['developer'])->primary();
                $table->foreignId('platform_user_id')->unique()->constrained('platform_users')->restrictOnDelete();
                $table->enum('status', ['active', 'revoked'])->default('active');
                $table->timestamp('designated_at')->useCurrent();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();
            });
        }

    }

    public function down(): void
    {
        $this->assertSafeToRollback();
        $this->dropCentralTables([
            'platform_developer_identity',
            'platform_user_capabilities',
            'platform_bootstrap_state',
            'platform_users',
        ]);
    }
};
