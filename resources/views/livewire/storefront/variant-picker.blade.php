<div>
    @if ($selected)
        <p class="font-display text-3xl">{{ \App\Support\Money::format((string) $selected->price) }}</p>
    @endif

    <fieldset class="mt-8">
        <legend class="text-xs tracking-[0.18em] text-muted uppercase">{{ __('store.product.size') }}</legend>
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach ($sizes as $option)
                <button
                    type="button"
                    wire:click="$set('size', '{{ $option }}')"
                    @class([
                        'border px-4 py-2 text-sm',
                        'border-ink bg-ink text-cream' => $size === $option,
                        'border-line bg-surface text-ink hover:border-ink' => $size !== $option,
                    ])
                    aria-pressed="{{ $size === $option ? 'true' : 'false' }}"
                >{{ $option }}</button>
            @endforeach
        </div>
    </fieldset>

    <fieldset class="mt-6">
        <legend class="text-xs tracking-[0.18em] text-muted uppercase">{{ __('store.product.color') }}</legend>
        <div class="mt-3 flex flex-wrap gap-2">
            @foreach ($colors as $option)
                <button
                    type="button"
                    wire:click="$set('colorCode', '{{ $option->color_code }}')"
                    @class([
                        'inline-flex items-center gap-2 border px-3 py-2 text-sm',
                        'border-ink' => $colorCode === $option->color_code,
                        'border-line hover:border-ink' => $colorCode !== $option->color_code,
                    ])
                    aria-pressed="{{ $colorCode === $option->color_code ? 'true' : 'false' }}"
                >
                    @if ($option->color_hex)
                        <span class="h-3 w-3 border border-line" style="background: {{ $option->color_hex }}"></span>
                    @endif
                    {{ $option->getTranslation('color_label', app()->getLocale()) }}
                </button>
            @endforeach
        </div>
    </fieldset>

    <section class="mt-10 border-t border-line pt-8" id="order">
        <h2 class="font-display text-2xl">{{ __('store.product.order_title') }}</h2>
        <p class="mt-3 max-w-sm text-sm leading-relaxed text-muted">{{ __('store.product.order_body') }}</p>
        <button type="button" class="mt-6 inline-flex cursor-not-allowed items-center justify-center bg-rosewood/40 px-5 py-3 text-sm tracking-wide text-cream" disabled>
            {{ __('store.product.order_action') }}
        </button>
    </section>
</div>
