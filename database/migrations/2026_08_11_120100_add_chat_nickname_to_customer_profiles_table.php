<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('customer_profiles', 'chat_nickname')) {
            Schema::table('customer_profiles', function (Blueprint $table) {
                $table->string('chat_nickname')->nullable()->unique()->after('age_verified');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('customer_profiles', 'chat_nickname')) {
            Schema::table('customer_profiles', function (Blueprint $table) {
                $table->dropUnique(['chat_nickname']);
                $table->dropColumn('chat_nickname');
            });
        }
    }
};
