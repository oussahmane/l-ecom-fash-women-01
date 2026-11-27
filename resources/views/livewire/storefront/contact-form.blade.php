<div>
    @if ($sent)
        <p class="text-sm" role="status">{{ __('store.contact.sent') }}</p>
    @endif

    <form wire:submit="submit" class="mt-8 grid max-w-xl gap-4">
        @if ($errors->any())
            <p class="border border-rosewood/30 bg-surface px-4 py-3 text-sm text-rosewood" role="alert">{{ $errors->first() }}</p>
        @endif

        <div class="absolute -left-[9999px] h-0 w-0 overflow-hidden" aria-hidden="true">
            <label for="contact-website">Website</label>
            <input id="contact-website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
        </div>

        <label class="block text-sm">
            {{ __('store.contact.name') }}
            <input wire:model="name" type="text" required maxlength="120" class="mt-2 w-full border border-line bg-surface px-3 py-3 text-base">
        </label>
        <label class="block text-sm">
            {{ __('store.contact.phone') }}
            <input wire:model="phone" type="tel" class="mt-2 w-full border border-line bg-surface px-3 py-3 text-base" dir="ltr">
        </label>
        <label class="block text-sm">
            {{ __('store.contact.email') }}
            <input wire:model="email" type="email" class="mt-2 w-full border border-line bg-surface px-3 py-3 text-base" dir="ltr">
        </label>
        <label class="block text-sm">
            {{ __('store.contact.preferred') }}
            <select wire:model="preferredContact" class="mt-2 w-full border border-line bg-surface px-3 py-3 text-base">
                <option value="">{{ __('store.order.choose') }}</option>
                <option value="phone">{{ __('store.contact.phone') }}</option>
                <option value="email">{{ __('store.contact.email') }}</option>
            </select>
        </label>
        <label class="block text-sm">
            {{ __('store.contact.subject') }}
            <input wire:model="subject" type="text" maxlength="160" class="mt-2 w-full border border-line bg-surface px-3 py-3 text-base">
        </label>
        <label class="block text-sm">
            {{ __('store.contact.message') }}
            <textarea wire:model="body" required rows="5" maxlength="5000" class="mt-2 w-full border border-line bg-surface px-3 py-3 text-base"></textarea>
        </label>
        <button type="submit" class="bg-rosewood px-5 py-3 text-sm text-cream disabled:opacity-60" wire:loading.attr="disabled">
            <span wire:loading.remove>{{ __('store.contact.send') }}</span>
            <span wire:loading>{{ __('store.order.sending') }}</span>
        </button>
    </form>
</div>
