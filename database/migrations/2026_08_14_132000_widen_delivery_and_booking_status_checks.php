<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        $deliveryStatuses = implode(',', array_map(
            fn (string $status) => "'{$status}'",
            [
                'pending',
                'confirmed',
                'preparing',
                'ready_for_delivery',
                'assigned',
                'picked_up',
                'in_transit',
                'out_for_delivery',
                'delivered',
                'cancelled',
                'failed',
                'returned',
            ],
        ));

        $bookingStatuses = implode(',', array_map(
            fn (string $status) => "'{$status}'",
            [
                'pending',
                'paid',
                'awaiting_chef',
                'confirmed',
                'preparing',
                'on_the_way',
                'arrived',
                'in_progress',
                'completed',
                'cancelled',
            ],
        ));

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE deliveries DROP CONSTRAINT IF EXISTS deliveries_status_check');
            DB::statement('ALTER TABLE deliveries ALTER COLUMN status TYPE VARCHAR(32)');
            DB::statement("ALTER TABLE deliveries ADD CONSTRAINT deliveries_status_check CHECK (status::text IN ({$deliveryStatuses}))");

            DB::statement('ALTER TABLE experience_bookings DROP CONSTRAINT IF EXISTS experience_bookings_status_check');
            DB::statement('ALTER TABLE experience_bookings ALTER COLUMN status TYPE VARCHAR(32)');
            DB::statement("ALTER TABLE experience_bookings ADD CONSTRAINT experience_bookings_status_check CHECK (status::text IN ({$bookingStatuses}))");
        } elseif ($driver === 'mysql') {
            DB::statement("ALTER TABLE deliveries MODIFY status VARCHAR(32) NOT NULL DEFAULT 'pending'");
            DB::statement("ALTER TABLE experience_bookings MODIFY status VARCHAR(32) NOT NULL DEFAULT 'pending'");
        }
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE deliveries DROP CONSTRAINT IF EXISTS deliveries_status_check');
            DB::statement("ALTER TABLE deliveries ADD CONSTRAINT deliveries_status_check CHECK (status::text IN ('pending','assigned','picked_up','in_transit','delivered','failed'))");

            DB::statement('ALTER TABLE experience_bookings DROP CONSTRAINT IF EXISTS experience_bookings_status_check');
            DB::statement("ALTER TABLE experience_bookings ADD CONSTRAINT experience_bookings_status_check CHECK (status::text IN ('pending','confirmed','completed','cancelled'))");
        }
    }
};
