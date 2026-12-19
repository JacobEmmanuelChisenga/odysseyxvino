<?php

namespace App\Filament\Warehouse\Resources\BranchOrders\Pages;

use App\Filament\Warehouse\Resources\BranchOrders\BranchOrderResource;
use Filament\Resources\Pages\ListRecords;

class ListBranchOrders extends ListRecords
{
    protected static string $resource = BranchOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
