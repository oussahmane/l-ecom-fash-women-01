<footer class="border-t border-line">
    <div class="mx-auto flex max-w-6xl flex-col gap-8 px-5 py-12 md:flex-row md:items-end md:justify-between">
        <div>
            <p class="font-display text-2xl">{{ \App\Support\StoreConfig::name() }}</p>
            <p class="mt-2 text-sm text-muted">{{ \App\Support\StoreConfig::footerNote() }}</p>
        </div>

        @php($socialLinks = \App\Support\StoreConfig::socialLinks())
        @if ($socialLinks !== [])
            <ul class="flex gap-5 text-sm">
                @foreach ($socialLinks as $network => $url)
                    <li>
                        <a href="{{ $url }}" class="hover:text-rosewood" target="_blank" rel="noopener noreferrer">{{ ucfirst($network) }}</a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
    <div class="border-t border-line">
        <p class="mx-auto max-w-6xl px-5 py-4 text-xs text-muted">
            © {{ now()->year }} {{ \App\Support\StoreConfig::name() }}. {{ __('store.footer.rights') }}
        </p>
    </div>
</footer>
