<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (! Schema::hasColumn('payments', 'experience_booking_id')) {
                $table->foreignId('experience_booking_id')
                    ->nullable()
                    ->after('order_id')
                    ->constrained()
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (Schema::hasColumn('payments', 'experience_booking_id')) {
                $table->dropConstrainedForeignId('experience_booking_id');
            }
        });
    }
};
