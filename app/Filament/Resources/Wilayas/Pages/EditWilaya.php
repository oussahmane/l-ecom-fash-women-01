<?php

namespace App\Filament\Resources\Wilayas\Pages;

use App\Filament\Resources\Wilayas\WilayaResource;
use App\Filament\Support\TranslationForm;
use Filament\Resources\Pages\EditRecord;

class EditWilaya extends EditRecord
{
    protected static string $resource = WilayaResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return TranslationForm::unpack($this->getRecord(), $data, ['delivery_note']);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return TranslationForm::pack($data, [], ['delivery_note']);
    }
}
