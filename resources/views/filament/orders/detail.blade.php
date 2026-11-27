@php
    /** @var \App\Models\Order $order */
@endphp

<article class="order-sheet space-y-8">
    <style>
        @media print {
            .fi-sidebar, .fi-topbar, .fi-header, .no-print { display: none !important; }
            .order-sheet { color: #1A1814; }
        }
    </style>

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-sm text-gray-500">{{ $order->reference }}</p>
            <h2 class="text-2xl font-semibold">{{ $order->status->label() }}</h2>
            <p class="text-sm">{{ $order->created_at?->timezone('Africa/Algiers')->format('Y-m-d H:i') }}</p>
        </div>
        <button type="button" class="no-print rounded border px-3 py-2 text-sm" onclick="window.print()">{{ __('admin.orders.print') }}</button>
    </div>

    <section>
        <h3 class="text-sm font-semibold uppercase tracking-wide">{{ __('admin.orders.customer') }}</h3>
        <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
            <div><dt class="text-gray-500">{{ __('admin.orders.name') }}</dt><dd>{{ $order->customer_name }}</dd></div>
            <div><dt class="text-gray-500">{{ __('admin.orders.phone') }}</dt><dd><a href="tel:{{ $order->customer_phone }}">{{ $order->customer_phone }}</a></dd></div>
            <div><dt class="text-gray-500">{{ __('admin.delivery.wilaya') }}</dt><dd>{{ $order->wilaya_name }}</dd></div>
            <div><dt class="text-gray-500">{{ __('admin.delivery.commune') }}</dt><dd>{{ $order->commune_name }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-gray-500">{{ __('admin.orders.address') }}</dt><dd>{{ $order->delivery_address }}</dd></div>
            @if ($order->customer_note)
                <div class="sm:col-span-2"><dt class="text-gray-500">{{ __('admin.orders.customer_note') }}</dt><dd>{{ $order->customer_note }}</dd></div>
            @endif
        </dl>
    </section>

    <section>
        <h3 class="text-sm font-semibold uppercase tracking-wide">{{ __('admin.orders.product') }}</h3>
        <div class="mt-3 flex gap-4 text-sm">
            @if ($order->item?->product?->primaryImage)
                <img src="{{ $order->item->product->primaryImage->url() }}" alt="{{ $order->item->product_name }}" class="h-28 w-20 object-cover">
            @endif
            <dl class="grid gap-2">
                <div><dt class="text-gray-500">{{ __('admin.orders.product') }}</dt><dd>{{ $order->item?->product_name }}</dd></div>
                <div><dt class="text-gray-500">{{ __('admin.variants.size') }}</dt><dd>{{ $order->item?->size }}</dd></div>
                <div><dt class="text-gray-500">{{ __('admin.variants.color') }}</dt><dd>{{ $order->item?->color_label }}</dd></div>
                <div><dt class="text-gray-500">{{ __('admin.orders.quantity') }}</dt><dd>{{ $order->item?->quantity }}</dd></div>
                <div><dt class="text-gray-500">{{ __('admin.orders.unit') }}</dt><dd>{{ \App\Support\Money::format((string) $order->item?->unit_price) }}</dd></div>
            </dl>
        </div>
    </section>

    <section>
        <h3 class="text-sm font-semibold uppercase tracking-wide">{{ __('admin.orders.amounts') }}</h3>
        <dl class="mt-3 max-w-sm space-y-2 text-sm">
            <div class="flex justify-between"><dt>{{ __('admin.orders.subtotal') }}</dt><dd>{{ \App\Support\Money::format((string) $order->subtotal) }}</dd></div>
            <div class="flex justify-between"><dt>{{ __('admin.orders.delivery_fee') }}</dt><dd>{{ \App\Support\Money::format((string) $order->delivery_fee) }}</dd></div>
            <div class="flex justify-between text-base font-semibold"><dt>{{ __('admin.orders.total') }}</dt><dd>{{ \App\Support\Money::format((string) $order->total) }}</dd></div>
            <div class="flex justify-between"><dt>{{ __('admin.orders.payment') }}</dt><dd>{{ __('admin.orders.cod') }}</dd></div>
        </dl>
    </section>

    <section>
        <h3 class="text-sm font-semibold uppercase tracking-wide">{{ __('admin.orders.history') }}</h3>
        <ol class="mt-3 space-y-3 text-sm">
            @foreach ($order->histories as $entry)
                <li class="border-s ps-3">
                    <p>{{ $entry->from_status?->label() ?? '—' }} → {{ $entry->to_status->label() }}</p>
                    <p class="text-gray-500">{{ $entry->created_at?->timezone('Africa/Algiers')->format('Y-m-d H:i') }} · {{ $entry->user?->name ?? __('admin.orders.system') }}</p>
                    @if ($entry->note)
                        <p>{{ $entry->note }}</p>
                    @endif
                </li>
            @endforeach
        </ol>
    </section>
</article>
