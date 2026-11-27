<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Catalog\ImageStorage;
use App\Filament\Support\TranslationForm;
use App\Models\ProductImage;
use App\Rules\CatalogImage;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ImagesRelationManager extends RelationManager
{
    protected static string $relationship = 'images';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.images.plural');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            FileUpload::make('path')
                ->label(__('admin.catalog.image'))
                ->disk('uploads')
                ->directory('products')
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->maxSize(4096)
                ->required(fn (string $operation): bool => $operation === 'create')
                ->rule(new CatalogImage(requireMinEdge: true))
                ->getUploadedFileNameForStorageUsing(function (TemporaryUploadedFile $file): string {
                    $inspected = app(ImageStorage::class)->inspect($file, true);

                    return (string) Str::uuid().'.'.$inspected['extension'];
                }),
            TextInput::make('alt_fr')
                ->label(__('admin.images.alt_fr'))
                ->maxLength(180),
            TextInput::make('alt_ar')
                ->label(__('admin.images.alt_ar'))
                ->maxLength(180),
            TextInput::make('sort_order')
                ->label(__('admin.catalog.sort_order'))
                ->numeric()
                ->minValue(0)
                ->default(0)
                ->required(),
            Toggle::make('is_primary')
                ->label(__('admin.images.primary')),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('path')->label(__('admin.catalog.image'))->disk('uploads'),
                TextColumn::make('alt')->label(__('admin.images.alt_fr')),
                TextColumn::make('sort_order')->label(__('admin.catalog.sort_order'))->sortable(),
                IconColumn::make('is_primary')->label(__('admin.images.primary'))->boolean(),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->headerActions([
                CreateAction::make()->mutateFormDataUsing(fn (array $data): array => TranslationForm::pack($data, [], ['alt'])),
            ])
            ->recordActions([
                EditAction::make()
                    ->mutateRecordDataUsing(fn (array $data, ProductImage $record): array => TranslationForm::unpack($record, $data, ['alt']))
                    ->mutateFormDataUsing(fn (array $data): array => TranslationForm::pack($data, [], ['alt'])),
                DeleteAction::make(),
            ]);
    }
}
