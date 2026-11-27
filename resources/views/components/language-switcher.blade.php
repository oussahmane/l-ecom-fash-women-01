<div role="group" aria-label="{{ __('store.language.label') }}" class="flex items-center gap-3 text-xs tracking-wide">
    @foreach (['fr' => __('store.language.fr'), 'ar' => __('store.language.ar')] as $locale => $label)
        <a
            href="{{ \App\Support\LocaleUrl::switch($locale) }}"
            hreflang="{{ $locale }}"
            @class(['text-ink' => app()->getLocale() === $locale, 'text-muted hover:text-ink' => app()->getLocale() !== $locale])
            @if (app()->getLocale() === $locale) aria-current="true" @endif
            onclick="this.closest('details') && (this.closest('details').open = false)"
        >{{ $label }}</a>
    @endforeach
</div>
