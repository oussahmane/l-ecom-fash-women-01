<?php

namespace App\Filament\Resources\Categories;

use App\Catalog\ImageStorage;
use App\Catalog\ReassignCategoryProducts;
use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Schemas\TranslatedFields;
use App\Models\Category;
use App\Rules\CatalogImage;
use App\Rules\CatalogSlug;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.catalog');
    }

    public static function getModelLabel(): string
    {
        return __('admin.categories.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.categories.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TranslatedFields::tabs(requireDescription: false),
            TextInput::make('slug')
                ->label(__('admin.catalog.slug'))
                ->maxLength(160)
                ->rules(['nullable', new CatalogSlug])
                ->unique(ignoreRecord: true)
                ->helperText(__('admin.catalog.slug_help')),
            FileUpload::make('image_path')
                ->label(__('admin.catalog.image'))
                ->disk('uploads')
                ->directory('categories')
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->maxSize(4096)
                ->rule(new CatalogImage)
                ->getUploadedFileNameForStorageUsing(function (TemporaryUploadedFile $file): string {
                    $inspected = app(ImageStorage::class)->inspect($file, false);

                    return (string) Str::uuid().'.'.$inspected['extension'];
                }),
            TextInput::make('sort_order')
                ->label(__('admin.catalog.sort_order'))
                ->numeric()
                ->minValue(0)
                ->default(0)
                ->required(),
            Toggle::make('is_active')
                ->label(__('admin.catalog.active'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_path')
                    ->label(__('admin.catalog.image'))
                    ->disk('uploads'),
                TextColumn::make('name')
                    ->label(__('admin.catalog.name'))
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $inner) use ($search): void {
                            $like = '%'.$search.'%';
                            $inner->where('name->fr', 'like', $like)
                                ->orWhere('name->ar', 'like', $like);
                        });
                    }),
                TextColumn::make('slug')
                    ->label(__('admin.catalog.slug'))
                    ->searchable(),
                IconColumn::make('is_active')
                    ->label(__('admin.catalog.active'))
                    ->boolean(),
                TextColumn::make('products_count')
                    ->counts('products')
                    ->label(__('admin.categories.products')),
            ])
            ->defaultSort('sort_order')
            ->filters([
                TernaryFilter::make('is_active')->label(__('admin.catalog.active')),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                self::safeDeleteAction(),
                RestoreAction::make(),
            ]);
    }

    public static function safeDeleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->schema(function (Category $record): array {
                if (! $record->products()->withTrashed()->exists()) {
                    return [];
                }

                return [
                    Select::make('reassign_to')
                        ->label(__('admin.categories.reassign_to'))
                        ->options(fn (): array => Category::query()
                            ->whereKeyNot($record->id)
                            ->orderBy('sort_order')
                            ->get()
                            ->mapWithKeys(fn (Category $category): array => [
                                $category->id => (string) $category->getTranslation('name', 'fr'),
                            ])
                            ->all())
                        ->required(),
                ];
            })
            ->using(function (Category $record, DeleteAction $action): bool {
                $target = $action->getData()['reassign_to'] ?? null;
                app(ReassignCategoryProducts::class)->delete($record, is_numeric($target) ? (int) $target : null);

                return true;
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCategories::route('/'),
            'create' => CreateCategory::route('/create'),
            'edit' => EditCategory::route('/{record}/edit'),
        ];
    }
}
