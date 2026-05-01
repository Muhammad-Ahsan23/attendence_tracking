<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| STRATEGY: Laravel already creates a `users` table via its own default
| migration (0001_01_01_000000_create_users_table.php).
|
| This migration safely ADDS our custom columns to that existing table
| instead of trying to create it again.
|
| Run order: make sure this file timestamp is AFTER Laravel's default
| users migration. The filename 2024_01_01_000002 ensures that.
|--------------------------------------------------------------------------
*/
return new class extends Migration
{
    public function up(): void
    {
        // ── Step 1: Add our custom columns to the existing users table ───────
        Schema::table('users', function (Blueprint $table) {

            // Only add columns that don't already exist
            if (!Schema::hasColumn('users', 'role')) {
                $table->enum('role', ['admin', 'employee'])->default('employee')->after('password');
            }
            if (!Schema::hasColumn('users', 'team_id')) {
                $table->foreignId('team_id')->nullable()->after('role');
            }
            if (!Schema::hasColumn('users', 'employee_id')) {
                $table->string('employee_id')->nullable()->unique()->after('team_id');
            }
            if (!Schema::hasColumn('users', 'phone')) {
                $table->string('phone')->nullable()->after('employee_id');
            }
            if (!Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('phone');
            }
            if (!Schema::hasColumn('users', 'deleted_at')) {
                $table->softDeletes()->after('updated_at');
            }
        });

        // ── Step 2: Add the team_id foreign key constraint separately ────────
        // (done after column creation to avoid issues on some MySQL versions)
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'team_id')) {
                try {
                    $table->foreign('team_id')
                          ->references('id')->on('teams')
                          ->nullOnDelete();
                } catch (\Exception $e) {
                    // FK may already exist — safe to ignore
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Drop FK first
            try { $table->dropForeign(['team_id']); } catch (\Exception $e) {}

            $cols = ['role', 'team_id', 'employee_id', 'phone', 'is_active', 'deleted_at'];
            foreach ($cols as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
