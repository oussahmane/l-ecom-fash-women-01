<?php

namespace App\Filament\Widgets;

use App\Dashboard\BusinessReport;
use App\Enums\OrderStatus;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class StatusChart extends ChartWidget
{
    use InteractsWithPageFilters;

    protected ?string $maxHeight = '280px';

    protected int|string|array $columnSpan = 1;

    protected ?string $filterChecksum = null;

    public function getHeading(): ?string
    {
        return __('admin.dashboard.status_distribution');
    }

    protected function getType(): string
    {
        return 'doughnut';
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
        $counts = BusinessReport::fromFilters($this->pageFilters)->orderCounts();
        $labels = [];
        $data = [];

        foreach (OrderStatus::cases() as $status) {
            $labels[] = $status->label();
            $data[] = $counts[$status->value];
        }

        return [
            'datasets' => [
                [
                    'data' => $data,
                    'backgroundColor' => ['#6E3B3B', '#A8847A', '#CDB3AA', '#1A1814', '#6F675E', '#E6E0D6'],
                ],
            ],
            'labels' => $labels,
        ];
    }
}
