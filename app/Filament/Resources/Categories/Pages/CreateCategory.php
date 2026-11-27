<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Support\TranslationForm;
use App\Models\Category;
use App\Support\UniqueSlug;
use Filament\Resources\Pages\CreateRecord;

class CreateCategory extends CreateRecord
{
    protected static string $resource = CategoryResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (blank($data['slug'] ?? null)) {
            $data['slug'] = UniqueSlug::from((string) ($data['name_fr'] ?? ''), Category::class);
        }

        return TranslationForm::pack($data, ['name'], ['description', 'seo_title', 'seo_description']);
    }
}
