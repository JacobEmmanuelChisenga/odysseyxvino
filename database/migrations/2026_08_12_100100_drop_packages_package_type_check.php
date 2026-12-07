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

        DB::statement('ALTER TABLE packages DROP CONSTRAINT IF EXISTS packages_package_type_check');
        DB::statement('ALTER TABLE packages ALTER COLUMN package_type TYPE VARCHAR(50) USING package_type::text');
    }

    public function down(): void
    {
        // Intentionally left open — package types are extensible.
    }
};
