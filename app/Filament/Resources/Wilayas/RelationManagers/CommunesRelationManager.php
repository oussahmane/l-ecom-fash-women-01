<?php

namespace App\Filament\Resources\Wilayas\RelationManagers;

use App\Filament\Support\TranslationForm;
use App\Models\Commune;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CommunesRelationManager extends RelationManager
{
    protected static string $relationship = 'communes';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.delivery.communes');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name_fr')->label(__('admin.delivery.name_fr'))->required()->maxLength(120),
            TextInput::make('name_ar')->label(__('admin.delivery.name_ar'))->required()->maxLength(120),
            TextInput::make('slug')
                ->label(__('admin.catalog.slug'))
                ->maxLength(160)
                ->helperText(__('admin.catalog.slug_help')),
            Toggle::make('is_active')->label(__('admin.catalog.active'))->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('admin.catalog.name')),
                TextColumn::make('slug')->label(__('admin.catalog.slug')),
                IconColumn::make('is_active')->label(__('admin.catalog.active'))->boolean(),
            ])
            ->headerActions([
                CreateAction::make()->mutateFormDataUsing(fn (array $data): array => $this->pack($data)),
            ])
            ->recordActions([
                EditAction::make()
                    ->mutateRecordDataUsing(fn (array $data, Commune $record): array => TranslationForm::unpack($record, $data, ['name']))
                    ->mutateFormDataUsing(fn (array $data): array => $this->pack($data, keepSlug: true)),
                DeleteAction::make(),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function pack(array $data, bool $keepSlug = false): array
    {
        $slug = trim((string) ($data['slug'] ?? ''));

        if ($slug === '') {
            $base = Str::slug((string) ($data['name_fr'] ?? '')) ?: 'commune';
            $slug = $base;
            $suffix = 2;

            while ($this->getOwnerRecord()->communes()->where('slug', $slug)->exists()) {
                $slug = $base.'-'.$suffix;
                $suffix++;
            }
        }

        $data['slug'] = $slug;

        return TranslationForm::pack($data, ['name']);
    }
}
