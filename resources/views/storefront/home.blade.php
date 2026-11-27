@extends('layouts.storefront')

@section('title', \App\Support\StoreConfig::homeTitle())

@section('content')
    <section class="mx-auto grid max-w-6xl gap-10 px-5 py-16 md:grid-cols-12 md:py-24">
        <div class="md:col-span-7">
            <p class="text-xs tracking-[0.22em] text-muted uppercase">{{ __('store.hero.kicker') }}</p>
            <h1 class="font-display mt-4 max-w-xl text-5xl leading-tight text-ink md:text-6xl">
                {{ __('store.hero.title') }}
            </h1>
            <p class="mt-6 max-w-md text-base leading-relaxed text-muted">
                {{ __('store.hero.lede') }}
            </p>
            <div class="mt-8">
                <x-button :href="route('storefront.products', ['locale' => app()->getLocale()])">
                    {{ __('store.hero.collection') }}
                </x-button>
            </div>
        </div>
        <div class="hidden md:col-span-5 md:block">
            <div class="flex aspect-[4/5] flex-col justify-between border border-line bg-surface p-8">
                <p class="text-xs tracking-[0.22em] text-muted uppercase">{{ __('store.footer.note') }}</p>
                <p class="font-display max-w-xs text-3xl leading-snug">{{ __('store.house.cod_title') }}</p>
            </div>
        </div>
    </section>

    <section id="maison" class="border-t border-line">
        <div class="mx-auto max-w-6xl px-5 py-16">
            <h2 class="font-display text-3xl">{{ __('store.house.title') }}</h2>
            <div class="mt-10 grid gap-10 md:grid-cols-3">
                <article>
                    <h3 class="text-sm tracking-wide">{{ __('store.house.direct_title') }}</h3>
                    <p class="mt-3 text-sm leading-relaxed text-muted">{{ __('store.house.direct_body') }}</p>
                </article>
                <article>
                    <h3 class="text-sm tracking-wide">{{ __('store.house.cod_title') }}</h3>
                    <p class="mt-3 text-sm leading-relaxed text-muted">{{ __('store.house.cod_body') }}</p>
                </article>
                <article>
                    <h3 class="text-sm tracking-wide">{{ __('store.house.call_title') }}</h3>
                    <p class="mt-3 text-sm leading-relaxed text-muted">{{ __('store.house.call_body') }}</p>
                </article>
            </div>
        </div>
    </section>

    <section id="commander" class="border-t border-line">
        <div class="mx-auto max-w-6xl px-5 py-16">
            <h2 class="font-display text-3xl">{{ __('store.collection.title') }}</h2>
            @if ($categories->isNotEmpty())
                <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-3 text-sm">
                    @foreach ($categories as $category)
                        <li>
                            <a class="hover:text-rosewood" href="{{ route('storefront.category', ['locale' => app()->getLocale(), 'slug' => $category->slug]) }}">
                                {{ $category->name }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
            @if ($featured->isNotEmpty())
                <h3 class="mt-12 text-sm tracking-wide">{{ __('store.products.featured') }}</h3>
                <div class="mt-6 grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($featured as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            @endif
            @if ($arrivals->isNotEmpty())
                <h3 class="mt-12 text-sm tracking-wide">{{ __('store.products.new') }}</h3>
                <div class="mt-6 grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($arrivals as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            @endif
            @if ($featured->isEmpty() && $arrivals->isEmpty())
                <p class="mt-4 max-w-md text-sm text-muted">{{ __('store.collection.empty') }}</p>
            @endif
        </div>
    </section>

    <section id="contact" class="border-t border-line">
        <div class="mx-auto max-w-6xl px-5 py-16">
            <h2 class="font-display text-3xl">{{ __('store.contact.title') }}</h2>
            @if (\App\Support\StoreConfig::contact('phone') || \App\Support\StoreConfig::contact('email') || \App\Support\StoreConfig::contact('address'))
                <dl class="mt-6 grid gap-3 text-sm sm:grid-cols-3">
                    @if ($phone = \App\Support\StoreConfig::contact('phone'))
                        <div><dt class="text-muted">{{ __('store.contact.phone') }}</dt><dd><a href="tel:{{ $phone }}">{{ $phone }}</a></dd></div>
                    @endif
                    @if ($email = \App\Support\StoreConfig::contact('email'))
                        <div><dt class="text-muted">{{ __('store.contact.email') }}</dt><dd><a href="mailto:{{ $email }}">{{ $email }}</a></dd></div>
                    @endif
                    @if ($address = \App\Support\StoreConfig::contact('address'))
                        <div><dt class="text-muted">{{ __('store.contact.address') }}</dt><dd>{{ $address }}</dd></div>
                    @endif
                </dl>
            @endif
            <livewire:storefront.contact-form />
        </div>
    </section>
@endsection
