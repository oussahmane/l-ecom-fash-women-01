@extends('layouts.storefront')

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <section class="mx-auto max-w-6xl px-5 py-24">
        <p class="text-xs tracking-[0.22em] text-muted uppercase">404</p>
        <h1 class="font-display mt-4 text-5xl">{{ __('store.errors.title') }}</h1>
        <p class="mt-4 max-w-md text-sm text-muted">{{ __('store.errors.body') }}</p>
        <div class="mt-8">
            <x-button :href="route('storefront.home', ['locale' => app()->getLocale()])">
                {{ __('store.errors.action') }}
            </x-button>
        </div>
    </section>
@endsection
