<?php

namespace App\Settings;

use App\Activity\ActivityLogger;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

final class StoreSettings
{
    public const CACHE_KEY = 'store.public-settings';

    /**
     * @return array<string, mixed>
     */
    public function publicMap(): array
    {
        if (! Schema::hasTable('settings')) {
            return [];
        }

        return Cache::remember(self::CACHE_KEY, 3600, function (): array {
            return Setting::query()
                ->whereNull('secret')
                ->get()
                ->mapWithKeys(function (Setting $setting): array {
                    $text = is_array($setting->value) ? ($setting->value['text'] ?? null) : null;

                    return [$setting->key => $text];
                })
                ->all();
        });
    }

    public function text(string $key, ?string $default = null): ?string
    {
        $value = $this->publicMap()[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : $default;
    }

    public function putText(string $group, string $key, ?string $value, ?User $user): void
    {
        $clean = is_string($value) ? trim($value) : '';

        Setting::query()->updateOrCreate(
            ['key' => $key],
            [
                'group' => $group,
                'value' => $clean === '' ? null : ['text' => $clean],
                'secret' => null,
                'updated_by' => $user?->id,
            ],
        );

        Cache::forget(self::CACHE_KEY);
    }

    public function putSecret(string $group, string $key, ?string $secret, ?User $user): void
    {
        $clean = is_string($secret) ? trim($secret) : '';

        if ($clean === '') {
            return;
        }

        Setting::query()->updateOrCreate(
            ['key' => $key],
            [
                'group' => $group,
                'value' => null,
                'secret' => $clean,
                'updated_by' => $user?->id,
            ],
        );

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @param  array<string, mixed>  $state
     */
    public function saveForm(array $state, ?User $user): void
    {
        $textKeys = [
            'general' => ['general.name', 'general.description', 'general.default_locale'],
            'contact' => ['contact.phone', 'contact.email', 'contact.address', 'contact.hours'],
            'social' => ['social.facebook', 'social.instagram', 'social.tiktok'],
            'seo' => ['seo.home_title', 'seo.home_description'],
            'pages' => ['pages.footer'],
            'meta' => ['meta.pixel_id'],
            'brand' => ['brand.logo', 'brand.favicon', 'seo.share_image'],
        ];

        foreach ($textKeys as $group => $keys) {
            foreach ($keys as $key) {
                $field = str_replace('.', '_', $key);
                $value = $state[$field] ?? null;

                if (is_array($value)) {
                    $value = $value[0] ?? null;
                }

                $this->putText($group, $key, is_string($value) ? $value : null, $user);
            }
        }

        $token = $state['meta_capi_token'] ?? null;

        if (is_string($token) && trim($token) !== '') {
            $this->putSecret('meta', 'meta.capi_token', $token, $user);
        }

        ActivityLogger::record($user, 'settings', 'settings.saved', null, [
            'keys' => array_merge(...array_values($textKeys)),
        ]);
    }

    /**
     * @return array<string, string|null>
     */
    public function formState(): array
    {
        $state = [];

        foreach ([
            'general.name',
            'general.description',
            'general.default_locale',
            'contact.phone',
            'contact.email',
            'contact.address',
            'contact.hours',
            'social.facebook',
            'social.instagram',
            'social.tiktok',
            'seo.home_title',
            'seo.home_description',
            'pages.footer',
            'meta.pixel_id',
            'brand.logo',
            'brand.favicon',
            'seo.share_image',
        ] as $key) {
            $state[str_replace('.', '_', $key)] = $this->text($key);
        }

        $state['meta_capi_token'] = null;

        return $state;
    }
}
