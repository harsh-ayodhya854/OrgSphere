<?php

use App\Database\Migrations\SafeCentralMigration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends SafeCentralMigration
{
    public function up(): void
    {
        if (Schema::connection('central_migration')->hasTable('platform_users')
            && ! Schema::connection('central_migration')->hasColumn('platform_users', 'password')) {
            Schema::connection('central_migration')->table('platform_users', function (Blueprint $table) {
                $table->string('password')->nullable()->after('platform_role');
                $table->rememberToken()->after('status');
                $table->timestamp('last_login_at')->nullable()->after('remember_token');
            });
        }
    }

    public function down(): void
    {
        $this->assertSafeToRollback();

        if (Schema::connection('central_migration')->hasTable('platform_users')
            && Schema::connection('central_migration')->hasColumn('platform_users', 'password')) {
            Schema::connection('central_migration')->table('platform_users', function (Blueprint $table) {
                $table->dropColumn(['password', 'remember_token', 'last_login_at']);
            });
        }
    }
};
