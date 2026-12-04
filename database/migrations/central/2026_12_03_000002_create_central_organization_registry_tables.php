<?php

use App\Database\Migrations\SafeCentralMigration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends SafeCentralMigration
{
    public function up(): void
    {
        if (! Schema::connection('central_migration')->hasTable('organizations')) {
            Schema::connection('central_migration')->create('organizations', function (Blueprint $table) {
                $table->id();
                $table->uuid('opaque_tenant_id')->unique();
                $table->string('legal_name', 200);
                $table->string('slug', 120)->unique();
                $table->enum('status', [
                    'pending',
                    'provisioning',
                    'active',
                    'provisioning_failed',
                    'suspended',
                    'archived',
                ])->default('pending');
                $table->timestamps();
                $table->index(['status', 'id']);
            });
        }

        if (! Schema::connection('central_migration')->hasTable('tenant_databases')) {
            Schema::connection('central_migration')->create('tenant_databases', function (Blueprint $table) {
                $table->id();
                $table->foreignId('organization_id')->unique()->constrained()->restrictOnDelete();
                $table->string('opaque_database_name', 64)->unique();
                $table->string('cluster_reference', 191);
                $table->string('connection_secret_reference', 191)->nullable();
                $table->enum('status', [
                    'pending',
                    'provisioning',
                    'active',
                    'provisioning_failed',
                    'suspended',
                    'archived',
                ])->default('pending');
                $table->timestamps();
                $table->index(['status', 'id']);
            });
        }

        if (! Schema::connection('central_migration')->hasTable('organization_domains')) {
            Schema::connection('central_migration')->create('organization_domains', function (Blueprint $table) {
                $table->id();
                $table->foreignId('organization_id')->constrained()->restrictOnDelete();
                $table->string('domain', 253)->unique();
                $table->enum('verification_state', ['pending', 'verified', 'rejected'])->default('pending');
                $table->char('verification_token_hash', 64)->nullable()->unique();
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();
                $table->index(['organization_id', 'verification_state']);
            });
        }
    }

    public function down(): void
    {
        $this->assertSafeToRollback();
        $this->dropCentralTables([
            'organization_domains',
            'tenant_databases',
            'organizations',
        ]);
    }
};
