@props(['product'])

<a href="{{ route('storefront.product', ['locale' => app()->getLocale(), 'slug' => $product->slug]) }}" class="group block">
    <div class="aspect-[3/4] overflow-hidden border border-line bg-surface">
        @if ($product->primaryImage)
            <img
                src="{{ $product->primaryImage->url() }}"
                alt="{{ $product->primaryImage->altText() }}"
                @if ($product->primaryImage->width) width="{{ $product->primaryImage->width }}" @endif
                @if ($product->primaryImage->height) height="{{ $product->primaryImage->height }}" @endif
                class="h-full w-full object-cover"
                loading="lazy"
            >
        @endif
    </div>
    <div class="mt-4 flex items-start justify-between gap-4">
        <h3 class="font-display text-xl leading-snug">{{ $product->name }}</h3>
        @if ($product->is_new_arrival)
            <span class="text-xs tracking-wide text-muted">{{ __('store.badges.new') }}</span>
        @elseif ($product->is_featured)
            <span class="text-xs tracking-wide text-muted">{{ __('store.badges.featured') }}</span>
        @endif
    </div>
    @if ($product->lowest_price !== null)
        <p class="mt-2 text-sm text-ink">
            @if ($product->hasPriceRange())
                {{ __('store.price.from', ['price' => \App\Support\Money::format((string) $product->lowest_price)]) }}
            @else
                {{ \App\Support\Money::format((string) $product->lowest_price) }}
            @endif
        </p>
    @endif
</a>
