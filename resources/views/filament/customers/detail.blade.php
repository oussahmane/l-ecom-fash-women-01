@php
    /** @var \App\Models\Customer $customer */
    $revenue = '0.00';
    $delivered = 0;
    $cancelled = 0;
    foreach ($customer->orders as $order) {
        if ($order->status === \App\Enums\OrderStatus::Delivered) {
            $delivered++;
            $revenue = \App\Support\Money::add($revenue, (string) $order->total);
        }
        if ($order->status === \App\Enums\OrderStatus::Cancelled) {
            $cancelled++;
        }
    }
@endphp

<dl class="record-sheet">
    <div><dt class="text-gray-500">{{ __('admin.orders.name') }}</dt><dd>{{ $customer->full_name }}</dd></div>
    <div><dt class="text-gray-500">{{ __('admin.orders.phone') }}</dt><dd><a href="tel:{{ $customer->phone }}">{{ $customer->phone }}</a></dd></div>
    <div><dt class="text-gray-500">{{ __('admin.delivery.wilaya') }}</dt><dd>{{ $customer->wilaya?->name }}</dd></div>
    <div><dt class="text-gray-500">{{ __('admin.delivery.commune') }}</dt><dd>{{ $customer->commune?->name }}</dd></div>
    <div class="record-wide"><dt class="text-gray-500">{{ __('admin.orders.address') }}</dt><dd>{{ $customer->address }}</dd></div>
    <div><dt class="text-gray-500">{{ __('admin.customers.orders') }}</dt><dd>{{ $customer->orders->count() }}</dd></div>
    <div><dt class="text-gray-500">{{ __('admin.customers.delivered') }}</dt><dd>{{ $delivered }}</dd></div>
    <div><dt class="text-gray-500">{{ __('admin.customers.cancelled') }}</dt><dd>{{ $cancelled }}</dd></div>
    <div><dt class="text-gray-500">{{ __('admin.customers.revenue') }}</dt><dd>{{ \App\Support\Money::format($revenue) }}</dd></div>
</dl>

<ul class="mt-6 space-y-2 text-sm">
    @foreach ($customer->orders as $order)
        <li><a class="underline" href="{{ \App\Filament\Resources\Orders\OrderResource::getUrl('view', ['record' => $order]) }}">{{ $order->reference }}</a></li>
    @endforeach
</ul>
