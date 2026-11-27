<?php

namespace App\Filament\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;

final class TranslatedFields
{
    public static function tabs(bool $requireDescription): Tabs
    {
        return Tabs::make('translations')
            ->tabs([
                self::tab('fr', __('store.language.fr'), $requireDescription),
                self::tab('ar', __('store.language.ar'), $requireDescription),
            ])
            ->columnSpanFull();
    }

    private static function tab(string $locale, string $label, bool $requireDescription): Tab
    {
        return Tab::make($label)->schema([
            TextInput::make('name_'.$locale)
                ->label(__('admin.catalog.name'))
                ->required()
                ->maxLength(180),
            Textarea::make('description_'.$locale)
                ->label(__('admin.catalog.description'))
                ->required($requireDescription)
                ->rows(5)
                ->maxLength(5000),
            TextInput::make('seo_title_'.$locale)
                ->label(__('admin.catalog.seo_title'))
                ->maxLength(180),
            Textarea::make('seo_description_'.$locale)
                ->label(__('admin.catalog.seo_description'))
                ->rows(3)
                ->maxLength(300),
        ]);
    }
}
