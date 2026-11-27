<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Filament\Support\TranslationForm;
use App\Models\ProductVariant;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class VariantsRelationManager extends RelationManager
{
    protected static string $relationship = 'variants';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.variants.plural');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('size')
                ->label(__('admin.variants.size'))
                ->options(fn (): array => collect(config('catalog.sizes'))->mapWithKeys(fn (string $size): array => [$size => $size])->all())
                ->searchable()
                ->required()
                ->native(false),
            Select::make('color_code')
                ->label(__('admin.variants.color'))
                ->options(function (?ProductVariant $record): array {
                    $options = collect(config('catalog.colors'))
                        ->mapWithKeys(fn (array $color, string $code): array => [$code => $color['fr'].' — '.$color['ar']]);

                    if ($record !== null && ! $options->has($record->color_code)) {
                        $options->put($record->color_code, $record->color_code);
                    }

                    return $options->all();
                })
                ->searchable()
                ->required()
                ->native(false)
                ->rule(function (Get $get, ?ProductVariant $record): \Closure {
                    return function (string $attribute, mixed $value, \Closure $fail) use ($get, $record): void {
                        $exists = ProductVariant::query()
                            ->where('product_id', $this->getOwnerRecord()->getKey())
                            ->where('size', (string) $get('size'))
                            ->where('color_code', (string) $value)
                            ->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))
                            ->exists();

                        if ($exists) {
                            $fail(__('admin.variants.duplicate'));
                        }
                    };
                }),
            TextInput::make('color_label_fr')
                ->label(__('admin.variants.color_fr'))
                ->maxLength(80),
            TextInput::make('color_label_ar')
                ->label(__('admin.variants.color_ar'))
                ->maxLength(80),
            TextInput::make('color_hex')
                ->label(__('admin.variants.hex'))
                ->maxLength(7)
                ->regex('/^#[0-9A-Fa-f]{6}$/'),
            TextInput::make('price')
                ->label(__('admin.variants.price_label'))
                ->numeric()
                ->minValue(0.01)
                ->step(0.01)
                ->required()
                ->suffix('DZD'),
            TextInput::make('sku')
                ->label(__('admin.variants.sku'))
                ->maxLength(64)
                ->unique(table: 'product_variants', column: 'sku', ignoreRecord: true),
            Toggle::make('is_active')
                ->label(__('admin.catalog.active'))
                ->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('size')->label(__('admin.variants.size')),
                TextColumn::make('color_label')->label(__('admin.variants.color')),
                TextColumn::make('price')
                    ->label(__('admin.variants.price_label'))
                    ->formatStateUsing(fn (string $state): string => \App\Support\Money::format($state)),
                TextColumn::make('sku')->label(__('admin.variants.sku'))->placeholder('—'),
                IconColumn::make('is_active')->label(__('admin.catalog.active'))->boolean(),
            ])
            ->defaultSort('size')
            ->headerActions([
                CreateAction::make()->mutateFormDataUsing(fn (array $data): array => $this->packVariant($data)),
            ])
            ->recordActions([
                EditAction::make()
                    ->mutateRecordDataUsing(function (array $data, ProductVariant $record): array {
                        return TranslationForm::unpack($record, $data, ['color_label']);
                    })
                    ->mutateFormDataUsing(fn (array $data): array => $this->packVariant($data)),
                DeleteAction::make(),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function packVariant(array $data): array
    {
        $known = config('catalog.colors.'.($data['color_code'] ?? ''));

        if (is_array($known)) {
            $data['color_label_fr'] = $data['color_label_fr'] ?: $known['fr'];
            $data['color_label_ar'] = $data['color_label_ar'] ?: $known['ar'];
            $data['color_hex'] = $data['color_hex'] ?: $known['hex'];
        }

        return TranslationForm::pack($data, ['color_label']);
    }
}
