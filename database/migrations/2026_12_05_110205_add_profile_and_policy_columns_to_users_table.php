<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'nik')) {
                $table->string('nik', 32)->nullable()->index()->after('member_number');
            }
            if (! Schema::hasColumn('users', 'category')) {
                $table->string('category', 60)->nullable()->after('phone');
            }
            if (! Schema::hasColumn('users', 'address')) {
                $table->text('address')->nullable()->after('category');
            }
            if (! Schema::hasColumn('users', 'borrow_quota')) {
                $table->unsignedInteger('borrow_quota')->default(3)->after('address');
            }
            if (! Schema::hasColumn('users', 'repo_access')) {
                $table->string('repo_access', 80)->default('Standar OPAC')->after('borrow_quota');
            }
            if (! Schema::hasColumn('users', 'fine_dispensation')) {
                $table->string('fine_dispensation', 80)->default('Nonaktif (Standar)')->after('repo_access');
            }
            if (! Schema::hasColumn('users', 'auth_type')) {
                $table->string('auth_type', 80)->default('Standard Auth')->after('fine_dispensation');
            }
            if (! Schema::hasColumn('users', 'valid_until')) {
                $table->date('valid_until')->nullable()->after('auth_type');
            }
            if (! Schema::hasColumn('users', 'is_verified')) {
                $table->boolean('is_verified')->default(true)->after('valid_until');
            }
            if (! Schema::hasColumn('users', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable()->after('status');
            }
            if (! Schema::hasColumn('users', 'session_revoked_at')) {
                $table->timestamp('session_revoked_at')->nullable()->after('last_login_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = [
                'nik',
                'category',
                'address',
                'borrow_quota',
                'repo_access',
                'fine_dispensation',
                'auth_type',
                'valid_until',
                'is_verified',
                'last_login_at',
                'session_revoked_at',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
