<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE packages DROP CONSTRAINT IF EXISTS packages_package_type_check');
            DB::statement('ALTER TABLE packages ALTER COLUMN package_type TYPE VARCHAR(50) USING package_type::text');
        } else {
            Schema::table('packages', function (Blueprint $table) {
                $table->string('package_type', 50)->change();
            });
        }
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'pgsql') {
            DB::statement("
                ALTER TABLE packages
                ALTER COLUMN package_type TYPE VARCHAR(255)
                USING package_type::text
            ");
            DB::statement("
                ALTER TABLE packages
                ADD CONSTRAINT packages_package_type_check
                CHECK (package_type IN (
                    'wine_package',
                    'food_package',
                    'chef_experience',
                    'wine_chef_experience',
                    'event_package',
                    'custom_experience'
                ))
            ");
        } else {
            Schema::table('packages', function (Blueprint $table) {
                $table->enum('package_type', [
                    'wine_package',
                    'food_package',
                    'chef_experience',
                    'wine_chef_experience',
                    'event_package',
                    'custom_experience',
                ])->change();
            });
        }
    }
};
