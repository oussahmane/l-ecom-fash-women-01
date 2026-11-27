@php
    $user = auth()->user();
    $role = $user?->roleName();
@endphp

<section class="mx-auto max-w-3xl rounded-xl border border-gray-200 bg-white p-8">
    <p class="text-sm text-gray-500">{{ \App\Support\StoreConfig::name() }}</p>
    <h2 class="mt-3 text-2xl font-semibold text-gray-950">
        {{ __('admin.dashboard.greeting', ['name' => $user?->name]) }}
    </h2>
    @if ($role)
        <p class="mt-2 text-sm text-gray-600">
            {{ __('admin.dashboard.role', ['role' => \App\Enums\StaffRole::from($role)->label()]) }}
        </p>
    @endif
    <p class="mt-6 text-sm leading-relaxed text-gray-600">{{ __('admin.dashboard.body') }}</p>
</section>
