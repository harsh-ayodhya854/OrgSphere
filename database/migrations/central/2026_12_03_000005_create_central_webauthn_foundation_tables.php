<?php

use App\Database\Migrations\SafeCentralMigration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends SafeCentralMigration
{
    public function up(): void
    {
        Schema::connection('central_migration')->create('platform_webauthn_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('platform_user_id')->constrained('platform_users')->restrictOnDelete();
            $table->char('credential_id_hash', 64)->unique();
            $table->binary('public_key');
            $table->unsignedBigInteger('sign_count')->default(0);
            $table->enum('credential_kind', ['primary', 'backup']);
            $table->boolean('backup_eligible')->default(false);
            $table->boolean('backup_state')->default(false);
            $table->json('transports')->nullable();
            $table->enum('status', ['active', 'revoked'])->default('active');
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
            $table->index(['platform_user_id', 'credential_kind', 'status'], 'platform_webauthn_user_kind_status_idx');
        });

        Schema::connection('central_migration')->create('platform_recovery_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('platform_user_id')->constrained('platform_users')->restrictOnDelete();
            $table->char('code_hash', 64)->unique();
            $table->timestamp('used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['platform_user_id', 'used_at']);
        });
    }

    public function down(): void
    {
        $this->assertSafeToRollback();
        $this->dropCentralTables([
            'platform_recovery_codes',
            'platform_webauthn_credentials',
        ]);
    }
};
