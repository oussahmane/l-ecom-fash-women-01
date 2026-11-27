<?php

namespace App\Filament\Support;

use Illuminate\Database\Eloquent\Model;

final class TranslationForm
{
    /**
     * @param  list<string>  $attributes
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function unpack(Model $record, array $data, array $attributes): array
    {
        foreach ($attributes as $attribute) {
            foreach (['fr', 'ar'] as $locale) {
                $value = $record->getTranslation($attribute, $locale, false);
                $data[$attribute.'_'.$locale] = is_string($value) ? $value : '';
            }
        }

        return $data;
    }

    /**
     * @param  list<string>  $required
     * @param  list<string>  $optional
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function pack(array $data, array $required, array $optional = []): array
    {
        foreach ($required as $attribute) {
            $data[$attribute] = [
                'fr' => trim((string) ($data[$attribute.'_fr'] ?? '')),
                'ar' => trim((string) ($data[$attribute.'_ar'] ?? '')),
            ];
            unset($data[$attribute.'_fr'], $data[$attribute.'_ar']);
        }

        foreach ($optional as $attribute) {
            $french = trim((string) ($data[$attribute.'_fr'] ?? ''));
            $arabic = trim((string) ($data[$attribute.'_ar'] ?? ''));
            $data[$attribute] = ($french === '' && $arabic === '') ? null : ['fr' => $french, 'ar' => $arabic];
            unset($data[$attribute.'_fr'], $data[$attribute.'_ar']);
        }

        return $data;
    }
}
