<?php

namespace App\Http\Middleware;

use App\Support\LocaleUrl;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->route('locale');

        if (! LocaleUrl::isSupported(is_string($locale) ? $locale : null)) {
            abort(404);
        }

        app()->setLocale($locale);

        return $next($request)->withCookie(cookie('locale', $locale, 60 * 24 * 365));
    }
}
