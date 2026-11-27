<?php

namespace App\Filament\Resources\Customers;

use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Wilaya;
use App\Support\Money;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.orders');
    }

    public static function getModelLabel(): string
    {
        return __('admin.customers.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.customers.plural');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('full_name')->label(__('admin.orders.name'))->searchable(),
                TextColumn::make('phone')->label(__('admin.orders.phone'))->searchable(),
                TextColumn::make('wilaya.name')->label(__('admin.delivery.wilaya')),
                TextColumn::make('orders_count')->label(__('admin.customers.orders'))->sortable(),
                TextColumn::make('delivered_orders_count')->label(__('admin.customers.delivered')),
                TextColumn::make('cancelled_orders_count')->label(__('admin.customers.cancelled')),
                TextColumn::make('delivered_revenue')
                    ->label(__('admin.customers.revenue'))
                    ->formatStateUsing(fn ($state): string => Money::format((string) ($state ?: '0'))),
                TextColumn::make('last_order_at')->label(__('admin.customers.last_order'))->dateTime()->sortable(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->filters([
                SelectFilter::make('wilaya_id')
                    ->label(__('admin.delivery.wilaya'))
                    ->options(fn (): array => Wilaya::query()->orderBy('sort_order')->get()->mapWithKeys(
                        fn (Wilaya $wilaya): array => [$wilaya->id => $wilaya->code.' — '.$wilaya->getTranslation('name', 'fr')]
                    )->all()),
                Filter::make('joined')
                    ->schema([
                        \Filament\Forms\Components\DatePicker::make('from')->label(__('admin.orders.from')),
                        \Filament\Forms\Components\DatePicker::make('until')->label(__('admin.orders.until')),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $inner, string $date): Builder => $inner->whereDate('created_at', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $inner, string $date): Builder => $inner->whereDate('created_at', '<=', $date));
                    }),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with('wilaya')
            ->withCount([
                'orders',
                'orders as delivered_orders_count' => fn (Builder $query): Builder => $query->where('status', 'delivered'),
                'orders as cancelled_orders_count' => fn (Builder $query): Builder => $query->where('status', 'cancelled'),
            ])
            ->addSelect([
                'delivered_revenue' => Order::query()
                    ->selectRaw('coalesce(sum(total), 0)')
                    ->whereColumn('orders.customer_id', 'customers.id')
                    ->where('status', 'delivered'),
                'last_order_at' => Order::query()
                    ->selectRaw('max(created_at)')
                    ->whereColumn('orders.customer_id', 'customers.id'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomers::route('/'),
            'view' => ViewCustomer::route('/{record}'),
        ];
    }
}
