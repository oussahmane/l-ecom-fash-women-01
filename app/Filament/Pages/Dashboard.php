<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\OrderStats;
use App\Filament\Widgets\OrdersChart;
use App\Filament\Widgets\RevenueChart;
use App\Filament\Widgets\RevenueStats;
use App\Filament\Widgets\ShopActivity;
use App\Filament\Widgets\StatusChart;
use App\Filament\Widgets\WilayaChart;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected static bool $isDiscovered = false;

    public function getWidgets(): array
    {
        return [
            OrderStats::class,
            RevenueStats::class,
            OrdersChart::class,
            RevenueChart::class,
            StatusChart::class,
            WilayaChart::class,
            ShopActivity::class,
        ];
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('range')
                ->label(__('admin.dashboard.period'))
                ->options([
                    'today' => __('admin.dashboard.today'),
                    'yesterday' => __('admin.dashboard.yesterday'),
                    'last_7' => __('admin.dashboard.last_7'),
                    'last_30' => __('admin.dashboard.last_30'),
                    'this_month' => __('admin.dashboard.this_month'),
                    'last_month' => __('admin.dashboard.last_month'),
                    'custom' => __('admin.dashboard.custom'),
                ])
                ->default('last_30')
                ->native(false),
            DatePicker::make('from')
                ->label(__('admin.orders.from'))
                ->visible(fn ($get): bool => $get('range') === 'custom'),
            DatePicker::make('until')
                ->label(__('admin.orders.until'))
                ->visible(fn ($get): bool => $get('range') === 'custom'),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.dashboard.home'),
            $this->getFiltersFormContentComponent(),
            $this->getWidgetsContentComponent(),
        ]);
    }
}
