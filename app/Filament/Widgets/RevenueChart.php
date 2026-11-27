<?php

namespace App\Filament\Widgets;

use App\Dashboard\BusinessReport;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class RevenueChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected ?string $maxHeight = '280px';

    protected int|string|array $columnSpan = 1;

    protected ?string $filterChecksum = null;

    public function getHeading(): ?string
    {
        return __('admin.dashboard.revenue_over_time');
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getCachedData(): array
    {
        $key = md5((string) json_encode($this->pageFilters));

        if ($this->filterChecksum !== $key) {
            $this->cachedData = null;
            $this->filterChecksum = $key;
        }

        return $this->cachedData ??= $this->getData();
    }

    protected function getData(): array
    {
        $series = BusinessReport::fromFilters($this->pageFilters)->revenueByDay();

        return [
            'datasets' => [
                [
                    'label' => __('admin.dashboard.revenue'),
                    'data' => array_map(fn (string $amount): float => (float) $amount, array_values($series)),
                    'borderColor' => '#6E3B3B',
                    'backgroundColor' => '#6E3B3B',
                ],
            ],
            'labels' => array_keys($series),
        ];
    }
}
