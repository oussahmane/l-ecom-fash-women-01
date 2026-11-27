<?php

namespace App\Support;

use App\Settings\StoreSettings;
use Illuminate\Support\Facades\Storage;

final class StoreConfig
{
    public static function name(): string
    {
        return app(StoreSettings::class)->text('general.name') ?: (string) config('store.name');
    }

    public static function description(): ?string
    {
        return app(StoreSettings::class)->text('general.description');
    }

    public static function defaultLocale(): string
    {
        $locale = app(StoreSettings::class)->text('general.default_locale', 'fr');

        return in_array($locale, ['fr', 'ar'], true) ? $locale : 'fr';
    }

    public static function homeTitle(): string
    {
        return app(StoreSettings::class)->text('seo.home_title') ?: self::name();
    }

    public static function homeDescription(): string
    {
        return app(StoreSettings::class)->text('seo.home_description') ?: (string) __('store.meta.description');
    }

    public static function footerNote(): string
    {
        return app(StoreSettings::class)->text('pages.footer') ?: (string) __('store.footer.note');
    }

    public static function contact(string $key): ?string
    {
        return app(StoreSettings::class)->text('contact.'.$key);
    }

    /**
     * @return array<string, string>
     */
    public static function socialLinks(): array
    {
        $settings = app(StoreSettings::class);
        $links = [];

        foreach (['instagram', 'facebook', 'tiktok'] as $network) {
            $url = $settings->text('social.'.$network) ?: config('store.social.'.$network);
            if (is_string($url) && $url !== '') {
                $links[$network] = $url;
            }
        }

        return $links;
    }

    public static function asset(string $key): ?string
    {
        $path = app(StoreSettings::class)->text($key);

        if (! is_string($path) || $path === '' || ! Storage::disk('uploads')->exists($path)) {
            return null;
        }

        return Storage::disk('uploads')->url($path);
    }
}
