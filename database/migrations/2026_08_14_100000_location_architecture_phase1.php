<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('addresses', function (Blueprint $table) {
            $table->string('place_id')->nullable()->after('longitude');
            $table->string('formatted_address')->nullable()->after('place_id');
            $table->string('landmark')->nullable()->after('formatted_address');
            $table->text('delivery_instructions')->nullable()->after('landmark');
        });

        Schema::table('delivery_zones', function (Blueprint $table) {
            $table->json('areas')->nullable()->after('delivery_fee');
            $table->unsignedSmallInteger('estimated_delivery_minutes_min')->nullable()->after('areas');
            $table->unsignedSmallInteger('estimated_delivery_minutes_max')->nullable()->after('estimated_delivery_minutes_min');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('delivery_latitude', 10, 8)->nullable()->after('delivery_address');
            $table->decimal('delivery_longitude', 11, 8)->nullable()->after('delivery_latitude');
            $table->string('delivery_zone_name')->nullable()->after('delivery_longitude');
            $table->string('delivery_area')->nullable()->after('delivery_zone_name');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'delivery_latitude',
                'delivery_longitude',
                'delivery_zone_name',
                'delivery_area',
            ]);
        });

        Schema::table('delivery_zones', function (Blueprint $table) {
            $table->dropColumn([
                'areas',
                'estimated_delivery_minutes_min',
                'estimated_delivery_minutes_max',
            ]);
        });

        Schema::table('addresses', function (Blueprint $table) {
            $table->dropColumn([
                'place_id',
                'formatted_address',
                'landmark',
                'delivery_instructions',
            ]);
        });
    }
};
