@extends('layouts.storefront')

@php
    $title = $product->translated('seo_title') ?: $product->name;
    $description = $product->translated('seo_description') ?: $product->translated('description');
    $image = $product->images->first();
    $low = $product->activeVariants->min('price');
    $high = $product->activeVariants->max('price');
    $offers = [
        '@type' => 'AggregateOffer',
        'priceCurrency' => 'DZD',
        'lowPrice' => (string) $low,
        'highPrice' => (string) $high,
        'offerCount' => $product->activeVariants->count(),
        'availability' => 'https://schema.org/InStock',
    ];
    $structured = [
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->name,
        'description' => $description,
        'url' => url()->current(),
        'image' => $product->images->map(fn ($item) => $item->url())->filter()->values()->all(),
        'offers' => $offers,
    ];
@endphp

@section('title', $title.' — '.\App\Support\StoreConfig::name())
@section('description', \Illuminate\Support\Str::limit(strip_tags($description), 160, ''))

@push('head')
    <meta property="og:type" content="product">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($description), 200, '') }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:locale" content="{{ app()->getLocale() === 'ar' ? 'ar_DZ' : 'fr_DZ' }}">
    @if ($image?->url())
        <meta property="og:image" content="{{ $image->url() }}">
    @endif
    <script type="application/ld+json">{!! json_encode($structured, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
    <article class="mx-auto grid max-w-6xl gap-12 px-5 py-12 md:grid-cols-12 md:py-16">
        <div class="md:col-span-7">
            @if ($product->images->isEmpty())
                <div class="aspect-[3/4] border border-line bg-surface"></div>
            @else
                <div class="grid gap-3">
                    @foreach ($product->images as $photo)
                        <img
                            src="{{ $photo->url() }}"
                            alt="{{ $photo->altText() }}"
                            @if ($photo->width) width="{{ $photo->width }}" @endif
                            @if ($photo->height) height="{{ $photo->height }}" @endif
                            class="w-full border border-line bg-surface"
                            @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif
                        >
                    @endforeach
                </div>
            @endif
        </div>
        <div class="md:col-span-5">
            <p class="text-xs tracking-[0.22em] text-muted uppercase">
                <a class="hover:text-rosewood" href="{{ route('storefront.category', ['locale' => app()->getLocale(), 'slug' => $product->category->slug]) }}">
                    {{ $product->category->name }}
                </a>
            </p>
            <h1 class="font-display mt-4 text-5xl leading-tight">{{ $product->name }}</h1>
            <div class="mt-6 max-w-md text-sm leading-relaxed text-muted">
                {!! nl2br(e($product->translated('description'))) !!}
            </div>
            <div class="mt-10">
                <livewire:storefront.variant-picker :product-id="$product->id" />
            </div>
        </div>
    </article>
@endsection
