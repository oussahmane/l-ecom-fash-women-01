<header class="sticky top-0 z-40 border-b border-line bg-cream/95 backdrop-blur">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-6 px-5 py-4">
        <a href="{{ route('storefront.home', ['locale' => app()->getLocale()]) }}" class="font-display text-2xl tracking-tight text-ink">
            @if ($logo = \App\Support\StoreConfig::asset('brand.logo'))
                <img src="{{ $logo }}" alt="{{ \App\Support\StoreConfig::name() }}" class="h-8 w-auto">
            @else
                {{ \App\Support\StoreConfig::name() }}
            @endif
        </a>

        <nav class="hidden items-center gap-8 text-sm md:flex" aria-label="{{ __('store.nav.home') }}">
            <a href="{{ route('storefront.products', ['locale' => app()->getLocale()]) }}" class="hover:text-rosewood">{{ __('store.nav.collection') }}</a>
            <a href="{{ route('storefront.home', ['locale' => app()->getLocale()]) }}#maison" class="hover:text-rosewood">{{ __('store.nav.house') }}</a>
            <a href="{{ route('storefront.home', ['locale' => app()->getLocale()]) }}#commander" class="hover:text-rosewood">{{ __('store.nav.order') }}</a>
            <a href="{{ route('storefront.home', ['locale' => app()->getLocale()]) }}#contact" class="hover:text-rosewood">{{ __('store.nav.contact') }}</a>
            <x-language-switcher />
        </nav>

        <details class="group relative md:hidden">
            <summary class="cursor-pointer list-none text-sm tracking-wide [&::-webkit-details-marker]:hidden">
                <span class="group-open:hidden">{{ __('store.nav.open_menu') }}</span>
                <span class="hidden group-open:inline">{{ __('store.nav.close_menu') }}</span>
            </summary>
            <nav class="absolute end-0 z-50 mt-3 w-56 border border-line bg-surface p-4 text-sm" aria-label="{{ __('store.nav.open_menu') }}">
                <a class="block py-2" href="{{ route('storefront.products', ['locale' => app()->getLocale()]) }}" onclick="this.closest('details').open = false">{{ __('store.nav.collection') }}</a>
                <a class="block py-2" href="{{ route('storefront.home', ['locale' => app()->getLocale()]) }}#maison" onclick="this.closest('details').open = false">{{ __('store.nav.house') }}</a>
                <a class="block py-2" href="{{ route('storefront.home', ['locale' => app()->getLocale()]) }}#commander" onclick="this.closest('details').open = false">{{ __('store.nav.order') }}</a>
                <a class="block py-2" href="{{ route('storefront.home', ['locale' => app()->getLocale()]) }}#contact" onclick="this.closest('details').open = false">{{ __('store.nav.contact') }}</a>
                <div class="mt-3 border-t border-line pt-3">
                    <x-language-switcher />
                </div>
            </nav>
        </details>
    </div>
</header>
