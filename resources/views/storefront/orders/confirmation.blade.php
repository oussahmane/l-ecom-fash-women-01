@extends('layouts.storefront')

@section('title', __('store.confirmation.title').' — '.\App\Support\StoreConfig::name())
@section('description', __('store.confirmation.lead'))

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <article class="mx-auto max-w-3xl px-5 py-16">
        <p class="text-xs tracking-[0.22em] text-muted uppercase">{{ \App\Support\StoreConfig::name() }}</p>
        <h1 class="font-display mt-4 text-5xl">{{ __('store.confirmation.title') }}</h1>
        <p class="mt-6 max-w-xl text-sm leading-relaxed text-muted">{{ __('store.confirmation.lead') }}</p>
        <p class="mt-8 font-display text-3xl">{{ $order->reference }}</p>

        <div class="mt-10 grid gap-8 border border-line bg-surface p-5 sm:grid-cols-[8rem_1fr]">
            @if ($order->item?->product?->primaryImage)
                <img src="{{ $order->item->product->primaryImage->url() }}" alt="{{ $order->item->product_name }}" class="aspect-[3/4] w-full border border-line object-cover">
            @else
                <div class="aspect-[3/4] border border-line bg-cream"></div>
            @endif
            <dl class="space-y-3 text-sm">
                <div>
                    <dt class="text-muted">{{ __('store.confirmation.product') }}</dt>
                    <dd class="mt-1">{{ $order->item?->product_name }}</dd>
                </div>
                <div>
                    <dt class="text-muted">{{ __('store.product.size') }}</dt>
                    <dd class="mt-1">{{ $order->item?->size }}</dd>
                </div>
                <div>
                    <dt class="text-muted">{{ __('store.product.color') }}</dt>
                    <dd class="mt-1">{{ $order->item?->color_label }}</dd>
                </div>
                <div>
                    <dt class="text-muted">{{ __('store.order.quantity') }}</dt>
                    <dd class="mt-1">{{ $order->item?->quantity }}</dd>
                </div>
                <div>
                    <dt class="text-muted">{{ __('store.confirmation.unit') }}</dt>
                    <dd class="mt-1">{{ \App\Support\Money::format((string) $order->item?->unit_price) }}</dd>
                </div>
                <div>
                    <dt class="text-muted">{{ __('store.order.subtotal') }}</dt>
                    <dd class="mt-1">{{ \App\Support\Money::format((string) $order->subtotal) }}</dd>
                </div>
                <div>
                    <dt class="text-muted">{{ __('store.order.delivery') }}</dt>
                    <dd class="mt-1">{{ \App\Support\Money::format((string) $order->delivery_fee) }}</dd>
                </div>
                <div>
                    <dt class="text-muted">{{ __('store.order.total') }}</dt>
                    <dd class="mt-1 font-display text-2xl">{{ \App\Support\Money::format((string) $order->total) }}</dd>
                </div>
                <div>
                    <dt class="text-muted">{{ __('store.confirmation.payment') }}</dt>
                    <dd class="mt-1">{{ __('store.order.pay_on_delivery') }}</dd>
                </div>
            </dl>
        </div>
    </article>
@endsection
