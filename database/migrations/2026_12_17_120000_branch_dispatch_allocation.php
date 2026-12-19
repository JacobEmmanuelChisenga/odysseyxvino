<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warehouses', function (Blueprint $table) {
            $table->string('code')->nullable()->unique()->after('name');
            $table->string('city')->nullable()->after('location');
            $table->text('address')->nullable()->after('city');
            $table->decimal('latitude', 10, 8)->nullable()->after('address');
            $table->decimal('longitude', 11, 8)->nullable()->after('latitude');
            $table->string('phone')->nullable()->after('longitude');
            $table->time('opens_at')->nullable()->after('phone');
            $table->time('closes_at')->nullable()->after('opens_at');
            $table->boolean('delivers')->default(false)->after('closes_at');
        });

        Schema::table('inventories', function (Blueprint $table) {
            $table->integer('quantity_reserved')->default(0)->after('quantity');
        });

        Schema::table('delivery_zones', function (Blueprint $table) {
            $table->foreignId('warehouse_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->decimal('min_radius_km', 8, 2)->nullable()->after('delivery_fee');
            $table->decimal('max_radius_km', 8, 2)->nullable()->after('min_radius_km');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('warehouse_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->string('stock_state', 20)->nullable()->after('order_status');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('warehouse_id');
            $table->dropColumn('stock_state');
        });

        Schema::table('delivery_zones', function (Blueprint $table) {
            $table->dropConstrainedForeignId('warehouse_id');
            $table->dropColumn(['min_radius_km', 'max_radius_km']);
        });

        Schema::table('inventories', function (Blueprint $table) {
            $table->dropColumn('quantity_reserved');
        });

        Schema::table('warehouses', function (Blueprint $table) {
            $table->dropColumn([
                'code',
                'city',
                'address',
                'latitude',
                'longitude',
                'phone',
                'opens_at',
                'closes_at',
                'delivers',
            ]);
        });
    }
};
