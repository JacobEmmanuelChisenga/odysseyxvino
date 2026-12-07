<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('packages')
            ->where('chef_selection_mode', 'customer_chooses')
            ->update(['chef_selection_mode' => 'platform_assigns']);
    }

    public function down(): void
    {
        // Irreversible product change: customers no longer choose chefs.
    }
};
