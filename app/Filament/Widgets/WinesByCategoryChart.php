<?php

namespace App\Filament\Widgets;

use App\Models\Category;
use App\Support\AdminAccess;
use Filament\Widgets\ChartWidget;

class WinesByCategoryChart extends ChartWidget
{
    protected static ?int $sort = 2;

    public static function canView(): bool
    {
        return AdminAccess::can('catalog.wines');
    }

    protected static bool $isLazy = false;

    protected ?string $heading = 'Wines by category';

    protected ?string $description = 'Active products across your catalog mix.';

    protected int|string|array $columnSpan = [
        'md' => 1,
        'xl' => 1,
    ];

    protected ?string $maxHeight = '280px';

    protected function getData(): array
    {
        $rows = Category::query()
            ->where('status', true)
            ->withCount(['wines' => fn ($q) => $q->where('status', true)])
            ->orderByDesc('wines_count')
            ->limit(8)
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'Active wines',
                    'data' => $rows->pluck('wines_count')->all(),
                    'backgroundColor' => [
                        '#9B011D',
                        '#C4A35A',
                        '#4A0F18',
                        '#A34555',
                        '#8B7355',
                        '#5C2A33',
                        '#D4B56D',
                        '#3D1520',
                    ],
                    'borderWidth' => 0,
                ],
            ],
            'labels' => $rows->pluck('name')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                ],
            ],
            'cutout' => '62%',
        ];
    }
}
