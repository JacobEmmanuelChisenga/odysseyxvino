<?php

namespace App\Filament\Warehouse\Resources\BranchOrders\Pages;

use App\Filament\Warehouse\Resources\BranchOrders\BranchOrderActions;
use App\Filament\Warehouse\Resources\BranchOrders\BranchOrderResource;
use Filament\Resources\Pages\ViewRecord;

class ViewBranchOrder extends ViewRecord
{
    protected static string $resource = BranchOrderResource::class;

    protected function getHeaderActions(): array
    {
        return BranchOrderActions::make();
    }
}
