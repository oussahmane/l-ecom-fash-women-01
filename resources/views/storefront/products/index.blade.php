@extends('layouts.storefront')

@section('title', __('store.products.index_title').' — '.\App\Support\StoreConfig::name())
@section('description', __('store.products.index_description'))

@section('content')
    <section class="mx-auto max-w-6xl px-5 py-16">
        <p class="text-xs tracking-[0.22em] text-muted uppercase">{{ \App\Support\StoreConfig::name() }}</p>
        <h1 class="font-display mt-4 text-5xl">{{ __('store.products.index_title') }}</h1>

        @if ($categories->isNotEmpty())
            <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-3 text-sm">
                @foreach ($categories as $category)
                    <li>
                        <a class="hover:text-rosewood" href="{{ route('storefront.category', ['locale' => app()->getLocale(), 'slug' => $category->slug]) }}">
                            {{ $category->name }}
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($products->isEmpty())
            <p class="mt-12 max-w-md text-sm text-muted">{{ __('store.products.empty') }}</p>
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
