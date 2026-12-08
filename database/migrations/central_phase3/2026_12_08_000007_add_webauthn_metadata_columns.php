<?php

use App\Database\Migrations\SafeCentralMigration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends SafeCentralMigration
{
    public function up(): void
    {
        if (Schema::connection('central_migration')->hasTable('platform_webauthn_credentials')
            && ! Schema::connection('central_migration')->hasColumn('platform_webauthn_credentials', 'credential_id')) {
            Schema::connection('central_migration')->table('platform_webauthn_credentials', function (Blueprint $table) {
                $table->text('credential_id')->nullable()->after('credential_id_hash');
                $table->string('label', 100)->nullable()->after('credential_kind');
                $table->string('aaguid', 36)->nullable()->after('sign_count');
                $table->string('attestation_type', 40)->nullable()->after('aaguid');
                $table->timestamp('revoked_at')->nullable()->after('last_used_at');
            });
        }
    }

    public function down(): void
    {
        $this->assertSafeToRollback();

        if (Schema::connection('central_migration')->hasTable('platform_webauthn_credentials')
            && Schema::connection('central_migration')->hasColumn('platform_webauthn_credentials', 'credential_id')) {
            Schema::connection('central_migration')->table('platform_webauthn_credentials', function (Blueprint $table) {
                $table->dropColumn([
                    'credential_id',
                    'label',
                    'aaguid',
                    'attestation_type',
                    'revoked_at',
                ]);
            });
        }
    }
};
