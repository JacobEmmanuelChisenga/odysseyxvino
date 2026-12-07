<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('payments')
            ->whereIn('currency', ['EUR', 'GBP', 'USD', '£'])
            ->update(['currency' => 'ZMW']);
    }

    public function down(): void
    {
        // Currency normalization is not reversed.
    }
};
