@php /** @var \App\Models\Customer $customer */ @endphp

<dl class="grid gap-3 text-sm sm:grid-cols-2">
    <div><dt class="text-gray-500">{{ __('admin.orders.name') }}</dt><dd>{{ $customer->full_name }}</dd></div>
    <div><dt class="text-gray-500">{{ __('admin.orders.phone') }}</dt><dd><a href="tel:{{ $customer->phone }}">{{ $customer->phone }}</a></dd></div>
    <div><dt class="text-gray-500">{{ __('admin.delivery.wilaya') }}</dt><dd>{{ $customer->wilaya?->name }}</dd></div>
    <div><dt class="text-gray-500">{{ __('admin.delivery.commune') }}</dt><dd>{{ $customer->commune?->name }}</dd></div>
    <div class="sm:col-span-2"><dt class="text-gray-500">{{ __('admin.orders.address') }}</dt><dd>{{ $customer->address }}</dd></div>
</dl>

<ul class="mt-6 space-y-2 text-sm">
    @foreach ($customer->orders as $order)
        <li><a class="underline" href="{{ \App\Filament\Resources\Orders\OrderResource::getUrl('view', ['record' => $order]) }}">{{ $order->reference }}</a></li>
    @endforeach
</ul>
