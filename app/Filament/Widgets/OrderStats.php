<?php

namespace App\Filament\Widgets;

use App\Dashboard\BusinessReport;
use App\Enums\OrderStatus;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OrderStats extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected ?string $filterChecksum = null;

    protected function getColumns(): int|array|null
    {
        return ['@xl' => 4, '!@lg' => 2];
    }

    protected function getCachedStats(): array
    {
        $key = md5((string) json_encode($this->pageFilters));

        if ($this->filterChecksum !== $key) {
            $this->cachedStats = null;
            $this->filterChecksum = $key;
        }

        return parent::getCachedStats();
    }

    protected function getStats(): array
    {
        $counts = BusinessReport::fromFilters($this->pageFilters)->orderCounts();
        $stats = [
            Stat::make(__('admin.dashboard.total_orders'), (string) $counts['total']),
        ];

        foreach (OrderStatus::cases() as $status) {
            $stats[] = Stat::make($status->label(), (string) $counts[$status->value]);
        }

        return $stats;
    }
}
