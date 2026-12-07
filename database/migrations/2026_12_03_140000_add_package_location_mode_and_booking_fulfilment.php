<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->string('location_mode', 32)->default('at_customer')->after('requires_location');
            $table->string('venue_name')->nullable()->after('location_mode');
            $table->string('venue_address_line')->nullable()->after('venue_name');
            $table->string('venue_city')->nullable()->after('venue_address_line');
            $table->string('venue_area')->nullable()->after('venue_city');
            $table->text('venue_directions')->nullable()->after('venue_area');
        });

        Schema::table('experience_bookings', function (Blueprint $table) {
            $table->string('fulfilment_location_mode', 32)->nullable()->after('location_notes');
            $table->string('venue_display')->nullable()->after('fulfilment_location_mode');
        });

        if (Schema::hasTable('packages')) {
            DB::table('packages')->where('slug', 'private-wine-tasting')->update([
                'location_mode' => 'at_venue',
                'requires_location' => false,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('experience_bookings', function (Blueprint $table) {
            $table->dropColumn(['fulfilment_location_mode', 'venue_display']);
        });

        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn([
                'location_mode',
                'venue_name',
                'venue_address_line',
                'venue_city',
                'venue_area',
                'venue_directions',
            ]);
        });
    }
};