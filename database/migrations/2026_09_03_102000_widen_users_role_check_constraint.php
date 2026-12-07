<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');

        // Remap legacy role slugs used before the multi-portal staff redesign.
        DB::table('users')->where('role', 'sales')->update(['role' => 'store_staff']);
        DB::table('users')->where('role', 'accountant')->update(['role' => 'finance']);
        DB::table('users')->where('role', 'delivery')->update(['role' => 'driver']);

        $roles = implode(',', array_map(
            static fn (string $role): string => "'{$role}'",
            [
                'super_admin',
                'admin',
                'operations',
                'store_staff',
                'warehouse',
                'finance',
                'experience_coordinator',
                'moderator',
                'driver',
                'chef',
            ],
        ));

        DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IS NULL OR role::text IN ({$roles}))");
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');

        DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role::text = ANY (ARRAY['super_admin'::character varying, 'admin'::character varying, 'sales'::character varying, 'warehouse'::character varying, 'accountant'::character varying, 'delivery'::character varying]::text[]))");
    }
};
