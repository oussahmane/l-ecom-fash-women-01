@php
    $report = $this->report();
    $names = $this->categoryNames();
@endphp

<div class="grid gap-6 lg:grid-cols-2">
    <section class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5">
        <h2 class="text-base font-semibold">{{ __('admin.dashboard.recent_orders') }}</h2>
        @forelse ($report->recentOrders() as $order)
            <a class="mt-3 flex items-center justify-between gap-3 text-sm" href="{{ \App\Filament\Resources\Orders\OrderResource::getUrl('view', ['record' => $order]) }}">
                <span>{{ $order->reference }} · {{ $order->customer_name }}</span>
                <span>{{ \App\Support\Money::format((string) $order->total) }}</span>
            </a>
        @empty
            <p class="mt-3 text-sm text-gray-500">{{ __('admin.dashboard.empty') }}</p>
        @endforelse
    </section>

    <section class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5">
        <h2 class="text-base font-semibold">{{ __('admin.dashboard.popular_products') }}</h2>
        @forelse ($report->popularProducts() as $product)
            <p class="mt-3 flex justify-between text-sm"><span>{{ $product->product_name }}</span><span>{{ $product->units }}</span></p>
        @empty
            <p class="mt-3 text-sm text-gray-500">{{ __('admin.dashboard.empty') }}</p>
        @endforelse

        <h2 class="mt-6 text-base font-semibold">{{ __('admin.dashboard.popular_categories') }}</h2>
        @forelse ($report->popularCategories() as $category)
            <p class="mt-3 flex justify-between text-sm"><span>{{ $names[$category->id] ?? '—' }}</span><span>{{ $category->units }}</span></p>
        @empty
            <p class="mt-3 text-sm text-gray-500">{{ __('admin.dashboard.empty') }}</p>
        @endforelse
    </section>

    <section class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 lg:col-span-2">
        <h2 class="text-base font-semibold">{{ __('admin.dashboard.recent_customers') }}</h2>
        @forelse ($report->recentCustomers() as $customer)
            <a class="mt-3 block text-sm" href="{{ \App\Filament\Resources\Customers\CustomerResource::getUrl('view', ['record' => $customer]) }}">
                {{ $customer->full_name }} · {{ $customer->wilaya?->name }}
            </a>
        @empty
            <p class="mt-3 text-sm text-gray-500">{{ __('admin.dashboard.empty') }}</p>
        @endforelse
    </section>
</div>
