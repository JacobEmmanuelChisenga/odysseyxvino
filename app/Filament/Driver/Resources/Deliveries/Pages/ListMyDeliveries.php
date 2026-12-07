<?php

namespace App\Filament\Driver\Resources\Deliveries\Pages;

use App\Filament\Driver\Resources\Deliveries\MyDeliveryResource;
use Filament\Resources\Pages\ListRecords;

class ListMyDeliveries extends ListRecords
{
    protected static string $resource = MyDeliveryResource::class;

    protected static ?string $title = 'All jobs';
}
