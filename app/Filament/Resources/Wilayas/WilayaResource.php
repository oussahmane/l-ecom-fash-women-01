<?php

namespace App\Filament\Resources\Wilayas;

use App\Filament\Resources\Wilayas\Pages\EditWilaya;
use App\Filament\Resources\Wilayas\Pages\ListWilayas;
use App\Filament\Resources\Wilayas\RelationManagers\CommunesRelationManager;
use App\Models\Wilaya;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class WilayaResource extends Resource
{
    protected static ?string $model = Wilaya::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.delivery');
    }

    public static function getModelLabel(): string
    {
        return __('admin.delivery.wilaya');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.delivery.wilayas');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label(__('admin.delivery.code'))->disabled()->dehydrated(false),
            TextInput::make('delivery_fee')
                ->label(__('admin.delivery.fee'))
                ->numeric()
                ->minValue(0.01)
                ->step(0.01)
                ->suffix('DZD'),
            Textarea::make('delivery_note_fr')->label(__('admin.delivery.note_fr'))->rows(3),
            Textarea::make('delivery_note_ar')->label(__('admin.delivery.note_ar'))->rows(3),
            Toggle::make('is_deliverable')->label(__('admin.delivery.deliverable')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label(__('admin.delivery.code'))->searchable()->sortable(),
                TextColumn::make('name')->label(__('admin.catalog.name'))->searchable(),
                TextColumn::make('delivery_fee')
                    ->label(__('admin.delivery.fee'))
                    ->formatStateUsing(fn (?string $state): string => $state ? \App\Support\Money::format($state) : '—'),
                IconColumn::make('is_deliverable')->label(__('admin.delivery.deliverable'))->boolean(),
                TextColumn::make('communes_count')->counts('communes')->label(__('admin.delivery.communes')),
            ])
            ->defaultSort('sort_order');
    }

    public static function getRelations(): array
    {
        return [
            CommunesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWilayas::route('/'),
            'edit' => EditWilaya::route('/{record}/edit'),
        ];
    }
}
