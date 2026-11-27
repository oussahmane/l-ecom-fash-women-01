<?php

namespace App\Filament\Widgets;

use App\Dashboard\BusinessReport;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class WilayaChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected ?string $maxHeight = '280px';

    protected int|string|array $columnSpan = 1;

    protected ?string $filterChecksum = null;

    public function getHeading(): ?string
    {
        return __('admin.dashboard.orders_by_wilaya');
    }

    protected function getType(): string
    {
        return 'bar';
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
        $rows = BusinessReport::fromFilters($this->pageFilters)->ordersByWilaya();

        return [
            'datasets' => [
                [
                    'label' => __('admin.dashboard.orders'),
                    'data' => $rows->pluck('aggregate')->map(fn ($count): int => (int) $count)->all(),
                    'backgroundColor' => '#6E3B3B',
                ],
            ],
            'labels' => $rows->pluck('wilaya_name')->all(),
        ];
    }
}
