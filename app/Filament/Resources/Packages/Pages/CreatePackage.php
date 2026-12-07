<?php

namespace App\Filament\Resources\Packages\Pages;

use App\Filament\Resources\Packages\PackageResource;
use App\Filament\Resources\Packages\Pages\Concerns\SyncsPackageAddons;
use Filament\Resources\Pages\CreateRecord;

class CreatePackage extends CreateRecord
{
    use SyncsPackageAddons;

    protected static string $resource = PackageResource::class;

    protected function afterCreate(): void
    {
        $this->syncPackageAddons();
    }
}
