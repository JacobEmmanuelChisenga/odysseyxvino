<?php

namespace Database\Seeders;

use App\Services\Staff\ChefAccountLinker;
use Illuminate\Database\Seeder;

class ChefStaffSeeder extends Seeder
{
    public function run(): void
    {
        app(ChefAccountLinker::class)->linkUnlinkedProfilesByName();
    }
}