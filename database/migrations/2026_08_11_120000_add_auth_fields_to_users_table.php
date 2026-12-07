<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * No-op on fresh installs (auth columns live on users migration).
 * Retained so environments that already ran the base users table can alter.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'pin')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('pin')->nullable()->after('password');
                $table->unsignedTinyInteger('failed_pin_attempts')->default(0)->after('pin');
                $table->timestamp('pin_locked_until')->nullable()->after('failed_pin_attempts');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'pin')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn(['pin', 'failed_pin_attempts', 'pin_locked_until']);
            });
        }
    }
};
