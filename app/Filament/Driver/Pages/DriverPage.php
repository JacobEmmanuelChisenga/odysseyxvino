<?php

namespace App\Filament\Driver\Pages;

use App\Filament\Concerns\PrependsStaffHomeBreadcrumb;
use Filament\Pages\Page;

abstract class DriverPage extends Page
{
    use PrependsStaffHomeBreadcrumb;
}
