<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_time_slots', function (Blueprint $table) {
            $table->id();
            $table->string('label');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('address_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->foreignId('delivery_zone_id')->nullable()->after('delivery_fee')->constrained()->nullOnDelete();
            $table->date('delivery_date')->nullable()->after('delivery_zone_id');
            $table->foreignId('delivery_time_slot_id')->nullable()->after('delivery_date')->constrained()->nullOnDelete();
            $table->text('delivery_notes')->nullable()->after('delivery_address');
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE deliveries DROP CONSTRAINT IF EXISTS deliveries_status_check');
            DB::statement('ALTER TABLE deliveries ALTER COLUMN status TYPE VARCHAR(32)');
            DB::statement('ALTER TABLE experience_bookings DROP CONSTRAINT IF EXISTS experience_bookings_status_check');
            DB::statement('ALTER TABLE experience_bookings ALTER COLUMN status TYPE VARCHAR(32)');
        } elseif (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE deliveries MODIFY status VARCHAR(32) NOT NULL DEFAULT \'pending\'');
            DB::statement('ALTER TABLE experience_bookings MODIFY status VARCHAR(32) NOT NULL DEFAULT \'pending\'');
        }

        Schema::table('deliveries', function (Blueprint $table) {
            $table->timestamp('picked_up_at')->nullable()->after('assigned_at');
            $table->timestamp('out_for_delivery_at')->nullable()->after('picked_up_at');
            $table->date('delivery_date')->nullable()->after('delivery_notes');
            $table->foreignId('delivery_time_slot_id')->nullable()->after('delivery_date')->constrained()->nullOnDelete();
            $table->text('delivery_address')->nullable()->after('delivery_time_slot_id');
            $table->string('proof_of_delivery')->nullable()->after('delivery_address');
            $table->string('recipient_name')->nullable()->after('proof_of_delivery');
            $table->string('recipient_phone')->nullable()->after('recipient_name');
            $table->text('failure_reason')->nullable()->after('recipient_phone');
        });

        DB::table('deliveries')->where('status', 'in_transit')->update(['status' => 'out_for_delivery']);

        Schema::table('experience_bookings', function (Blueprint $table) {
            $table->string('assignment_status', 32)->default('not_required')->after('status');
            $table->unsignedSmallInteger('travel_buffer_minutes')->nullable()->after('end_time');
        });

        Schema::table('chefs', function (Blueprint $table) {
            $table->unsignedSmallInteger('travel_buffer_minutes')->default(60)->after('status');
            $table->string('service_area')->nullable()->after('travel_buffer_minutes');
        });

        Schema::create('chef_availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chef_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week')->nullable();
            $table->date('date')->nullable();
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();

            $table->index(['chef_id', 'date']);
            $table->index(['chef_id', 'day_of_week']);
        });

        Schema::create('chef_unavailabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chef_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('reason')->nullable();
            $table->timestamps();

            $table->index(['chef_id', 'date']);
        });

        Schema::create('quote_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('guests')->nullable();
            $table->date('preferred_date')->nullable();
            $table->string('location')->nullable();
            $table->string('budget_range')->nullable();
            $table->text('requirements')->nullable();
            $table->string('status', 32)->default('pending');
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quote_requests');
        Schema::dropIfExists('chef_unavailabilities');
        Schema::dropIfExists('chef_availabilities');

        Schema::table('chefs', function (Blueprint $table) {
            $table->dropColumn(['travel_buffer_minutes', 'service_area']);
        });

        Schema::table('experience_bookings', function (Blueprint $table) {
            $table->dropColumn(['assignment_status', 'travel_buffer_minutes']);
        });

        Schema::table('deliveries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('delivery_time_slot_id');
            $table->dropColumn([
                'picked_up_at',
                'out_for_delivery_at',
                'delivery_date',
                'delivery_address',
                'proof_of_delivery',
                'recipient_name',
                'recipient_phone',
                'failure_reason',
            ]);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('delivery_time_slot_id');
            $table->dropConstrainedForeignId('delivery_zone_id');
            $table->dropConstrainedForeignId('address_id');
            $table->dropColumn(['delivery_date', 'delivery_notes']);
        });

        Schema::dropIfExists('delivery_time_slots');
    }
};
