<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (! Schema::hasColumn('payments', 'refunded_at')) {
                $table->timestamp('refunded_at')->nullable()->after('failed_at');
            }
            if (! Schema::hasColumn('payments', 'refund_reason')) {
                $table->string('refund_reason')->nullable()->after('refunded_at');
            }
        });

        // Widen status to allow "refunded" across drivers.
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE payments DROP CONSTRAINT IF EXISTS payments_status_check');
            DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_status_check CHECK (status IN ('pending','successful','failed','refunded'))");
        } elseif ($driver === 'mysql') {
            DB::statement("ALTER TABLE payments MODIFY status ENUM('pending','successful','failed','refunded') NOT NULL DEFAULT 'pending'");
        }
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (Schema::hasColumn('payments', 'refund_reason')) {
                $table->dropColumn('refund_reason');
            }
            if (Schema::hasColumn('payments', 'refunded_at')) {
                $table->dropColumn('refunded_at');
            }
        });
    }
};
