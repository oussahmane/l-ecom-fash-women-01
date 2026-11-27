<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Support\LocaleUrl::direction() }}" @class(['font-arabic' => app()->getLocale() === 'ar'])>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', \App\Support\StoreConfig::name())</title>
    <meta name="description" content="@yield('description', \App\Support\StoreConfig::homeDescription())">
    @if ($favicon = \App\Support\StoreConfig::asset('brand.favicon'))
        <link rel="icon" href="{{ $favicon }}">
    @endif
    <link rel="canonical" href="{{ $canonical ?? url()->current() }}">
    <link rel="alternate" hreflang="fr" href="{{ \App\Support\LocaleUrl::switch('fr') }}">
    <link rel="alternate" hreflang="ar" href="{{ \App\Support\LocaleUrl::switch('ar') }}">
    <link rel="alternate" hreflang="x-default" href="{{ \App\Support\LocaleUrl::switch('fr') }}">
    @stack('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-cream text-ink antialiased">
    <a href="#content" class="sr-only focus:not-sr-only focus:absolute focus:start-4 focus:top-4 focus:z-50 focus:bg-surface focus:px-3 focus:py-2">
        {{ __('store.nav.home') }}
    </a>

    @include('storefront.partials.header')

    <main id="content">
        @yield('content')
    </main>

    @include('storefront.partials.footer')
</body>
</html>
