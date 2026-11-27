@extends('layouts.storefront')

@section('title', ($category->translated('seo_title') ?: $category->name).' — '.\App\Support\StoreConfig::name())
@section('description', $category->translated('seo_description') ?: ($category->translated('description') ?: __('store.meta.description')))

@section('content')
    <section class="mx-auto max-w-6xl px-5 py-16">
        <p class="text-xs tracking-[0.22em] text-muted uppercase">
            <a class="hover:text-rosewood" href="{{ route('storefront.products', ['locale' => app()->getLocale()]) }}">{{ __('store.products.index_title') }}</a>
        </p>
        <h1 class="font-display mt-4 text-5xl">{{ $category->name }}</h1>
        @if ($category->translated('description') !== '')
            <p class="mt-6 max-w-xl text-sm leading-relaxed text-muted">{{ $category->translated('description') }}</p>
        @endif

        @if ($products->isEmpty())
            <p class="mt-12 max-w-md text-sm text-muted">{{ __('store.category.empty') }}</p>
        @else
            <div class="mt-12 grid gap-10 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($products as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
            <div class="mt-12">
                {{ $products->links('storefront.partials.pagination') }}
            </div>
        @endif
    </section>
@endsection
