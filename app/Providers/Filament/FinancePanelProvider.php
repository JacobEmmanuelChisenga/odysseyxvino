<?php

namespace App\Providers\Filament;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Payments\PaymentResource;
use App\Filament\Widgets\LatestOrders;
use App\Filament\Widgets\LatestPayments;
use App\Filament\Widgets\PaymentsStatsOverview;
use App\Filament\Widgets\SalesStatsOverview;
use App\Providers\Filament\Concerns\ConfiguresStaffPanel;
use Filament\Panel;
use Filament\PanelProvider;

class FinancePanelProvider extends PanelProvider
{
    use ConfiguresStaffPanel;

    public function panel(Panel $panel): Panel
    {
        return $this->configureStaffPanel($panel, 'finance');
    }

    protected function panelResources(): array
    {
        return [
            OrderResource::class,
            PaymentResource::class,
        ];
    }

    protected function panelWidgets(): array
    {
        return [
            PaymentsStatsOverview::class,
            SalesStatsOverview::class,
            LatestPayments::class,
            LatestOrders::class,
        ];
    }
}
