<?php

namespace App\Support;

use Illuminate\Http\Request;

final class LocaleUrl
{
    /**
     * @var list<string>
     */
    public const LOCALES = ['fr', 'ar'];

    public static function isSupported(?string $locale): bool
    {
        return in_array($locale, self::LOCALES, true);
    }

    public static function direction(?string $locale = null): string
    {
        return ($locale ?? app()->getLocale()) === 'ar' ? 'rtl' : 'ltr';
    }

    public static function switch(string $locale, ?Request $request = null): string
    {
        $request ??= request();
        $segments = $request->segments();

        if ($segments !== [] && self::isSupported($segments[0])) {
            $segments[0] = $locale;
        } else {
            array_unshift($segments, $locale);
        }

        $url = url(implode('/', $segments));
        $query = $request->getQueryString();

        return $query ? $url.'?'.$query : $url;
    }
}
