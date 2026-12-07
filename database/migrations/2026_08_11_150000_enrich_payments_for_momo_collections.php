<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive columns for environments that already ran the original payments migration.
 * Fresh installs already include these on create_payments_table.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('payments', 'external_id')) {
            Schema::table('payments', function (Blueprint $table) {
                if (! Schema::hasColumn('payments', 'user_id')) {
                    $table->foreignId('user_id')->nullable()->after('order_id')->constrained()->nullOnDelete();
                }

                $table->string('phone', 20)->nullable()->after('provider');
                $table->string('currency', 3)->default('ZMW')->after('amount');
                $table->uuid('external_id')->nullable()->unique()->after('transaction_reference');
                $table->string('provider_status')->nullable()->after('status');
                $table->string('payer_message')->nullable()->after('provider_status');
                $table->json('meta')->nullable()->after('payer_message');
                $table->timestamp('failed_at')->nullable()->after('paid_at');
            });
        }

        // Best-effort: make order_id nullable for existing installations.
        try {
            Schema::table('payments', function (Blueprint $table) {
                $table->dropForeign(['order_id']);
            });

            Schema::table('payments', function (Blueprint $table) {
                $table->foreignId('order_id')->nullable()->change();
            });

            Schema::table('payments', function (Blueprint $table) {
                $table->foreign('order_id')->references('id')->on('orders')->nullOnDelete();
            });
        } catch (\Throwable) {
            // Fresh installs / drivers that already match — ignore.
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('payments', 'external_id')) {
            Schema::table('payments', function (Blueprint $table) {
                if (Schema::hasColumn('payments', 'user_id')) {
                    $table->dropConstrainedForeignId('user_id');
                }

                $table->dropUnique(['external_id']);
                $table->dropColumn([
                    'phone',
                    'currency',
                    'external_id',
                    'provider_status',
                    'payer_message',
                    'meta',
                    'failed_at',
                ]);
            });
        }
    }
};
