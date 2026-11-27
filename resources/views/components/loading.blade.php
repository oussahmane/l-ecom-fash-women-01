<div {{ $attributes->merge(['class' => 'grid gap-4 sm:grid-cols-3', 'role' => 'status']) }}>
    @for ($frame = 0; $frame < 3; $frame++)
        <div class="aspect-[3/4] animate-pulse bg-line/70"></div>
    @endfor
    <span class="sr-only">{{ $slot }}</span>
</div>
