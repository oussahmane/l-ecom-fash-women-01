<?php

namespace App\Filament\Resources\Orders;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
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

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.orders');
    }

    public static function getModelLabel(): string
    {
        return __('admin.orders.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.orders.plural');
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
                TextColumn::make('reference')->label(__('admin.orders.reference'))->searchable()->sortable(),
                TextColumn::make('customer_name')->label(__('admin.orders.customer'))->searchable(),
                TextColumn::make('customer_phone')->label(__('admin.orders.phone'))->searchable(),
                TextColumn::make('item.product_name')->label(__('admin.orders.product')),
                TextColumn::make('item.size')->label(__('admin.variants.size')),
                TextColumn::make('item.color_label')->label(__('admin.variants.color')),
                TextColumn::make('item.quantity')->label(__('admin.orders.quantity')),
                TextColumn::make('status')
                    ->label(__('admin.orders.status'))
                    ->badge()
                    ->formatStateUsing(fn (OrderStatus $state): string => $state->label()),
                TextColumn::make('wilaya_name')->label(__('admin.delivery.wilaya')),
                TextColumn::make('total')
                    ->label(__('admin.orders.total'))
                    ->formatStateUsing(fn (string $state): string => Money::format($state))
                    ->sortable(),
                TextColumn::make('created_at')->label(__('admin.orders.placed'))->dateTime()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label(__('admin.orders.status'))
                    ->options(OrderStatus::options()),
                SelectFilter::make('wilaya_id')
                    ->label(__('admin.delivery.wilaya'))
                    ->options(fn (): array => Wilaya::query()->orderBy('sort_order')->get()->mapWithKeys(
                        fn (Wilaya $wilaya): array => [$wilaya->id => $wilaya->code.' — '.$wilaya->getTranslation('name', 'fr')]
                    )->all()),
                Filter::make('placed')
                    ->label(__('admin.orders.placed'))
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
        return parent::getEloquentQuery()->with(['item', 'wilaya']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'view' => ViewOrder::route('/{record}'),
        ];
    }
}
