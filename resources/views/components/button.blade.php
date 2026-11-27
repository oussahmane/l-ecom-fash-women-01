@props([
    'href' => null,
    'variant' => 'primary',
])

@php
    $classes = match ($variant) {
        'ghost' => 'inline-flex items-center justify-center border border-line bg-transparent px-5 py-3 text-sm tracking-wide text-ink transition hover:border-ink',
        default => 'inline-flex items-center justify-center bg-rosewood px-5 py-3 text-sm tracking-wide text-cream transition hover:bg-rosewood-dark',
    };
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button {{ $attributes->merge(['class' => $classes, 'type' => 'button']) }}>
        {{ $slot }}
    </button>
@endif
