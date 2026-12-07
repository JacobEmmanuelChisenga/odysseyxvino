<?php

namespace App\Filament\Concerns;

use App\Support\StaffNavigation;
use Filament\Pages\Page;

trait PrependsStaffHomeBreadcrumb
{
    /**
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        $breadcrumbs = parent::getBreadcrumbs();

        if (StaffNavigation::isHomePage($this)) {
            return $breadcrumbs;
        }

        return [
            StaffNavigation::homeUrl() => StaffNavigation::homeLabel(),
            ...$breadcrumbs,
        ];
    }
}
