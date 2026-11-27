<?php

namespace App\Http\Middleware;

use App\Actions\Orders\PlaceOrder;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CaptureAttribution
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin', 'admin/*') || $request->session()->has('attribution')) {
            return $next($request);
        }

        $keys = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'fbclid'];
        $captured = [];

        foreach ($keys as $key) {
            $value = $request->query($key);

            if (! is_string($value) || $value === '') {
                continue;
            }

            $captured[$key] = PlaceOrder::clean($value);
        }

        if ($captured === [] && ! $request->headers->has('referer')) {
            return $next($request);
        }

        $landing = $request->fullUrl();
        $fragment = strstr($landing, '#', true);
        $captured['landing_url'] = PlaceOrder::clean(is_string($fragment) ? $fragment : $landing);
        $referrer = $request->headers->get('referer');
        $captured['referrer'] = is_string($referrer) ? PlaceOrder::clean($referrer) : null;
        $captured['captured_at'] = now()->toIso8601String();

        if ($captured['utm_source'] ?? $captured['utm_medium'] ?? $captured['utm_campaign'] ?? $captured['utm_content'] ?? $captured['utm_term'] ?? $captured['fbclid'] ?? $captured['referrer']) {
            $request->session()->put('attribution', $captured);
        }

        return $next($request);
    }
}
