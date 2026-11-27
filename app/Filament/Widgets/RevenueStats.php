<?php

namespace App\Filament\Widgets;

use App\Dashboard\BusinessReport;
use App\Models\Order;
use App\Support\Money;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

class RevenueStats extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected ?string $filterChecksum = null;

    protected function getColumns(): int|array|null
    {
        return ['@xl' => 3, '!@lg' => 2];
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
        $now = Carbon::now('Africa/Algiers');
        $report = BusinessReport::fromFilters($this->pageFilters);

        return [
            Stat::make(__('admin.dashboard.revenue_period'), Money::format($report->deliveredRevenue())),
            Stat::make(__('admin.dashboard.revenue_today'), Money::format(Order::deliveredRevenue($now->copy()->startOfDay(), $now->copy()->endOfDay()))),
            Stat::make(__('admin.dashboard.revenue_week'), Money::format(Order::deliveredRevenue($now->copy()->startOfWeek(), $now->copy()->endOfDay()))),
            Stat::make(__('admin.dashboard.revenue_month'), Money::format(Order::deliveredRevenue($now->copy()->startOfMonth(), $now->copy()->endOfDay()))),
            Stat::make(__('admin.dashboard.revenue_total'), Money::format(Order::deliveredRevenue())),
        ];
    }
}
