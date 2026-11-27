<div class="pb-24 md:pb-0">
    @if ($selected)
        <p class="font-display text-3xl">{{ \App\Support\Money::format((string) $selected->price) }}</p>
    @else
        <p class="text-sm text-muted">{{ __('store.order.unavailable_combination') }}</p>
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
                @php $available = $availableColors->contains($option->color_code); @endphp
                <button
                    type="button"
                    @if ($available) wire:click="$set('colorCode', '{{ $option->color_code }}')" @endif
                    @disabled(! $available)
                    @class([
                        'inline-flex items-center gap-2 border px-3 py-2 text-sm',
                        'border-ink' => $available && $colorCode === $option->color_code,
                        'border-line hover:border-ink' => $available && $colorCode !== $option->color_code,
                        'cursor-not-allowed border-line text-muted opacity-40' => ! $available,
                    ])
                    aria-pressed="{{ $available && $colorCode === $option->color_code ? 'true' : 'false' }}"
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
        <h2 class="font-display text-2xl">{{ __('store.order.title') }}</h2>
        <p class="mt-3 max-w-sm text-sm leading-relaxed text-muted">{{ __('store.order.cod') }}</p>

        @if ($errors->any())
            <div class="mt-4 border border-line bg-surface px-4 py-3 text-sm" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form wire:submit="submit" class="mt-8 max-w-md space-y-5">
            <div class="absolute -left-[9999px] h-0 w-0 overflow-hidden" aria-hidden="true">
                <label for="website">Website</label>
                <input id="website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
            </div>

            <label class="block text-sm">
                <span>{{ __('store.order.quantity') }}</span>
                <select wire:model.live="quantity" class="mt-2 w-full border border-line bg-surface px-3 py-3 text-base">
                    @for ($i = 1; $i <= $maxQuantity; $i++)
                        <option value="{{ $i }}">{{ $i }}</option>
                    @endfor
                </select>
            </label>

            <label class="block text-sm">
                <span>{{ __('store.order.name') }}</span>
                <input wire:model="fullName" type="text" autocomplete="name" required maxlength="160" class="mt-2 w-full border border-line bg-surface px-3 py-3 text-base">
                @error('fullName') <span class="mt-1 block text-rosewood">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm">
                <span>{{ __('store.order.phone') }}</span>
                <input wire:model="phone" type="tel" inputmode="tel" autocomplete="tel" required class="mt-2 w-full border border-line bg-surface px-3 py-3 text-base" dir="ltr">
                @error('phone') <span class="mt-1 block text-rosewood">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm">
                <span>{{ __('store.order.wilaya') }}</span>
                <select wire:model.live="wilayaId" required class="mt-2 w-full border border-line bg-surface px-3 py-3 text-base">
                    <option value="">{{ __('store.order.choose') }}</option>
                    @foreach ($wilayas as $option)
                        <option value="{{ $option->id }}">{{ $option->code }} — {{ $option->name }}</option>
                    @endforeach
                </select>
                @error('wilayaId') <span class="mt-1 block text-rosewood">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm">
                <span>{{ __('store.order.commune') }}</span>
                <select wire:model="communeId" required class="mt-2 w-full border border-line bg-surface px-3 py-3 text-base" @disabled($wilayaId === null || $communes->isEmpty())>
                    <option value="">{{ __('store.order.choose') }}</option>
                    @foreach ($communes as $option)
                        <option value="{{ $option->id }}">{{ $option->name }}</option>
                    @endforeach
                </select>
                @if ($wilayaId !== null && $communes->isEmpty())
                    <span class="mt-1 block text-muted">{{ __('store.order.no_commune') }}</span>
                @endif
                @error('communeId') <span class="mt-1 block text-rosewood">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm">
                <span>{{ __('store.order.address') }}</span>
                <textarea wire:model="address" required rows="3" maxlength="500" class="mt-2 w-full border border-line bg-surface px-3 py-3 text-base"></textarea>
                @error('address') <span class="mt-1 block text-rosewood">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm">
                <span>{{ __('store.order.note') }}</span>
                <textarea wire:model="note" rows="2" maxlength="2000" class="mt-2 w-full border border-line bg-surface px-3 py-3 text-base"></textarea>
            </label>

            <dl class="space-y-2 border border-line bg-surface px-4 py-4 text-sm">
                <div class="flex items-center justify-between gap-4">
                    <dt>{{ __('store.order.subtotal') }}</dt>
                    <dd>{{ $subtotal ? \App\Support\Money::format($subtotal) : '—' }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt>{{ __('store.order.delivery') }}</dt>
                    <dd>{{ $fee !== null ? \App\Support\Money::format($fee) : __('store.order.delivery_pending') }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 border-t border-line pt-2 font-display text-xl">
                    <dt>{{ __('store.order.total') }}</dt>
                    <dd>{{ $total ? \App\Support\Money::format($total) : '—' }}</dd>
                </div>
                <p class="text-muted">{{ __('store.order.pay_on_delivery') }}</p>
            </dl>

            <button
                type="submit"
                class="inline-flex w-full items-center justify-center bg-rosewood px-5 py-3 text-sm tracking-wide text-cream disabled:cursor-wait disabled:opacity-60"
                wire:loading.attr="disabled"
                wire:target="submit"
                @disabled($selected === null || $wilayas->isEmpty())
            >
                <span wire:loading.remove wire:target="submit">{{ __('store.order.submit') }}</span>
                <span wire:loading wire:target="submit">{{ __('store.order.sending') }}</span>
            </button>
        </form>
    </section>

    <div class="fixed inset-x-0 bottom-0 z-20 border-t border-line bg-cream/95 p-3 md:hidden">
        <a href="#order" class="flex items-center justify-between bg-rosewood px-4 py-3 text-sm text-cream">
            <span>{{ __('store.order.sticky') }}</span>
            <span>{{ $total ? \App\Support\Money::format($total) : ($selected ? \App\Support\Money::format((string) $selected->price) : '') }}</span>
        </a>
    </div>
</div>
