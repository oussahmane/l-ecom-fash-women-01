<?php

namespace App\Filament\Resources\Products;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\Pages\ViewProduct;
use App\Filament\Resources\Products\RelationManagers\ImagesRelationManager;
use App\Filament\Resources\Products\RelationManagers\VariantsRelationManager;
use App\Filament\Schemas\TranslatedFields;
use App\Models\Category;
use App\Rules\CatalogSlug;
use App\Models\Product;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.catalog');
    }

    public static function getModelLabel(): string
    {
        return __('admin.products.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.products.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TranslatedFields::tabs(requireDescription: true),
            TextInput::make('slug')
                ->label(__('admin.catalog.slug'))
                ->maxLength(160)
                ->rules(['nullable', new CatalogSlug])
                ->unique(ignoreRecord: true)
                ->helperText(__('admin.catalog.slug_help')),
            Select::make('category_id')
                ->label(__('admin.products.category'))
                ->options(fn (): array => Category::query()
                    ->orderBy('sort_order')
                    ->get()
                    ->mapWithKeys(fn (Category $category): array => [
                        $category->id => (string) $category->getTranslation('name', app()->getLocale()),
                    ])
                    ->all())
                ->searchable()
                ->required(),
            TextInput::make('sort_order')
                ->label(__('admin.catalog.sort_order'))
                ->numeric()
                ->minValue(0)
                ->default(0)
                ->required(),
            Toggle::make('is_active')
                ->label(__('admin.catalog.active'))
                ->hiddenOn('create')
                ->helperText(__('admin.products.needs_variant')),
            Toggle::make('is_featured')
                ->label(__('admin.products.featured')),
            Toggle::make('is_new_arrival')
                ->label(__('admin.products.new_arrival')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('admin.catalog.name'))
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->searchName($search)),
                TextColumn::make('category.name')
                    ->label(__('admin.products.category')),
                TextColumn::make('slug')
                    ->label(__('admin.catalog.slug'))
                    ->toggleable(),
                IconColumn::make('is_active')
                    ->label(__('admin.catalog.active'))
                    ->boolean(),
                IconColumn::make('is_featured')
                    ->label(__('admin.products.featured'))
                    ->boolean(),
                IconColumn::make('is_new_arrival')
                    ->label(__('admin.products.new_arrival'))
                    ->boolean(),
                TextColumn::make('updated_at')
                    ->label(__('admin.catalog.updated'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('sort_order')
            ->filters([
                SelectFilter::make('category_id')
                    ->label(__('admin.products.category'))
                    ->options(fn (): array => Category::query()
                        ->orderBy('sort_order')
                        ->get()
                        ->mapWithKeys(fn (Category $category): array => [
                            $category->id => (string) $category->getTranslation('name', app()->getLocale()),
                        ])
                        ->all()),
                TernaryFilter::make('is_active')->label(__('admin.catalog.active')),
                TernaryFilter::make('is_featured')->label(__('admin.products.featured')),
                TernaryFilter::make('is_new_arrival')->label(__('admin.products.new_arrival')),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('category');
    }

    public static function getRelations(): array
    {
        return [
            VariantsRelationManager::class,
            ImagesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'view' => ViewProduct::route('/{record}'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }
}
