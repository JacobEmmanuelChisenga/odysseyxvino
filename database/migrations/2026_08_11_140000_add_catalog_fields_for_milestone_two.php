<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wines', function (Blueprint $table) {
            $table->boolean('is_featured')->default(false)->after('status');
        });

        Schema::table('wine_variants', function (Blueprint $table) {
            $table->unsignedInteger('stock_quantity')->default(0)->after('status');
        });

        Schema::table('wishlists', function (Blueprint $table) {
            $table->unique('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('wishlists', function (Blueprint $table) {
            $table->dropUnique(['user_id']);
        });

        Schema::table('wine_variants', function (Blueprint $table) {
            $table->dropColumn('stock_quantity');
        });

        Schema::table('wines', function (Blueprint $table) {
            $table->dropColumn('is_featured');
        });
    }
};
