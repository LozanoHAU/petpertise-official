@use('App\Support\Clinic')
@php
    $home = config('clinic.home');
    $hours = Clinic::hoursSummary();
    $phoneIcon = '<path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1Z"/>';

    // "Ready to give your pet the best care?" buttons. A button whose link is not set in config is left out.
    $contactButtons = array_values(array_filter([
        config('clinic.messenger') ? ['title' => 'Send us a Message', 'sub' => 'Chat with us on Messenger', 'href' => config('clinic.messenger'), 'external' => true,
            'icon' => '<path d="M12 2C6.5 2 2 6.1 2 11.2c0 2.9 1.4 5.5 3.7 7.2V22l3.4-1.9c.9.3 1.9.4 2.9.4 5.5 0 10-4.1 10-9.2S17.5 2 12 2Zm1 12.4-2.5-2.7-5 2.7 5.5-5.8 2.6 2.7 4.9-2.7-5.5 5.8Z"/>'] : null,
        ['title' => 'Call Us Today', 'sub' => config('clinic.phone'), 'href' => 'tel:' . config('clinic.phone_link'), 'external' => false, 'icon' => $phoneIcon],
        config('clinic.facebook') ? ['title' => 'Follow Us', 'sub' => config('clinic.facebook_label'), 'href' => config('clinic.facebook'), 'external' => true,
            'icon' => '<path d="M14 9V7c0-.9.2-1.5 1.6-1.5H17V2.2C16.7 2.1 15.7 2 14.6 2 12.2 2 10.6 3.4 10.6 6.1V9H8v3.7h2.6V22H14v-9.3h2.6L17 9h-3Z"/>'] : null,
    ]));
@endphp

<x-layouts.app title="Home">

    {{-- ============ HERO ============ --}}
    <section class="relative overflow-hidden bg-brand-gradient text-white">
        <img src="{{ asset($home['hero_image']) }}" alt="" class="pointer-events-none absolute top-0 right-0 w-full select-none lg:top-auto lg:bottom-0 lg:h-[80%] lg:w-auto xl:h-full" fetchpriority="high">

        <div class="relative mx-auto max-w-6xl px-6 lg:grid lg:min-h-[34rem] lg:grid-cols-[minmax(0,36rem)_14rem] lg:items-center lg:gap-16 lg:pt-14 lg:pb-28 xl:gap-24">
            <div>
                <div class="flex min-h-[66vw] items-start justify-center pt-[9vw] text-center sm:min-h-[62vw] lg:block lg:min-h-0 lg:pt-0 lg:text-left">
                    <div>
                        <p class="hidden items-center gap-2 text-xs font-bold uppercase tracking-wide lg:flex">
                            <span class="inline-block size-3 bg-accent"></span>{{ $home['tagline'] }}
                        </p>
                        <h1 class="text-[1.75rem] leading-tight font-bold tracking-tight [text-shadow:0_2px_10px_rgba(0,0,0,0.25)] sm:text-4xl lg:mt-5 lg:text-[3.25rem] lg:leading-[1.1]">{{ $home['hero_title'] }}</h1>
                    </div>
                </div>

                <dl class="pt-8 text-sm lg:pt-8">
                    <div class="flex gap-3 border-b border-white/60 pb-5">
                        <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                        <div>
                            <dt class="text-[11px] font-bold uppercase tracking-wider lg:sr-only">Address</dt>
                            <dd class="mt-1 text-base lg:mt-0 lg:text-sm"><span class="lg:hidden">{{ config('clinic.address_short') }}</span><span class="hidden lg:inline">{{ config('clinic.address') }}</span></dd>
                        </div>
                    </div>
                    <div class="grid border-b border-white/60 lg:grid-cols-2 lg:gap-8">
                        <div class="flex gap-3 border-b border-white/60 py-5 lg:border-0">
                            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z"/></svg>
                            <div>
                                <dt class="text-[11px] font-bold uppercase tracking-wider">Inquiries &amp; Appointments</dt>
                                <dd class="mt-1.5 text-base font-semibold lg:text-sm"><a href="tel:{{ config('clinic.phone_link') }}" class="hover:underline">{{ config('clinic.phone') }}</a></dd>
                                @if (config('clinic.facebook'))
                                    <dd class="mt-1.5 text-base font-semibold lg:mt-3 lg:text-sm"><a href="{{ config('clinic.facebook') }}" target="_blank" rel="noopener" class="hover:underline">{{ config('clinic.facebook_label') }}</a></dd>
                                @endif
                            </div>
                        </div>
                        <div class="flex gap-3 py-5">
                            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                            <div>
                                <dt class="text-[11px] font-bold uppercase tracking-wider">Clinic Hours</dt>
                                <dd class="mt-1.5 text-base lg:text-sm">{{ $hours }}</dd>
                            </div>
                        </div>
                    </div>
                </dl>
            </div>

            <div class="flex flex-col gap-4 pt-8 pb-14 lg:-mt-16 lg:gap-7 lg:p-0">
                <a href="tel:{{ config('clinic.phone_link') }}" class="flex items-center justify-center gap-3 rounded-md bg-accent px-6 py-3.5 text-base font-semibold shadow-lg shadow-black/10 hover:bg-accent-dark lg:py-4 lg:text-lg lg:uppercase">
                    <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">{!! $phoneIcon !!}</svg>
                    Call Us
                </a>
                <a href="{{ Clinic::directionsUrl() }}" target="_blank" rel="noopener" class="flex items-center justify-center gap-3 rounded-md border-2 border-white/90 px-6 py-3 text-base font-semibold hover:bg-white/10 lg:py-3.5 lg:text-lg lg:uppercase">
                    <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21.7 2.3a1 1 0 0 0-1.1-.2l-18 8a1 1 0 0 0 .1 1.9l7.4 2 2 7.4a1 1 0 0 0 1.9.1l8-18a1 1 0 0 0-.3-1.2Z"/></svg>
                    Get Directions
                </a>
            </div>
        </div>
    </section>

    {{-- ============ HIGHLIGHTS (photo cards; swipe on phones) ============ --}}
    <section class="relative overflow-hidden bg-gradient-to-b from-slate-50 from-25% to-accent/70 py-12 lg:py-11">
        <div class="paw-pattern absolute inset-0 text-white/25" aria-hidden="true"></div>
        <div class="relative mx-auto max-w-6xl">
            <p class="mb-3 px-6 text-right text-xs font-semibold text-slate-600 md:hidden" aria-hidden="true">Swipe &rarr;</p>
            <div class="no-scrollbar flex snap-x snap-mandatory gap-5 overflow-x-auto px-6 pb-2 md:grid md:grid-cols-3 md:gap-10 md:overflow-visible">
                @foreach ($home['highlights'] as $i => $card)
                    <figure class="relative w-[82%] shrink-0 snap-center overflow-hidden rounded-md bg-slate-900 shadow-[8px_8px_0_rgba(255,255,255,0.55)] md:w-auto">
                        <div class="relative">
                            <img src="{{ asset($card['image']) }}" alt="" loading="lazy" class="aspect-[417/196] w-full object-cover">
                            <div class="absolute inset-x-0 bottom-0 h-1/2 bg-gradient-to-t from-slate-900 to-transparent"></div>
                        </div>
                        <figcaption class="px-5 pt-1 pb-5 text-white">
                            <p class="text-lg font-bold">{{ $card['title'] }}</p>
                            <span @class(['mt-2 block h-0.5 w-full', 'bg-brand' => $i % 2 === 0, 'bg-accent' => $i % 2 === 1])></span>
                            <p class="mt-3 text-[13px] leading-snug text-white/85">{{ $card['text'] }}</p>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============ OUR STORY ============ --}}
    <section id="about" class="relative overflow-hidden bg-gradient-to-r from-brand to-[color-mix(in_oklab,var(--clinic-primary)_80%,white)] text-white">
        <div class="paw-pattern absolute inset-0 text-white/[0.06]" aria-hidden="true"></div>
        <div class="relative mx-auto grid max-w-6xl items-center gap-12 px-6 py-14 lg:grid-cols-[1.55fr_1fr] lg:gap-16 lg:py-14">
            <div>
                <p class="text-sm font-bold uppercase tracking-wider">Our Story</p>
                <h2 class="mt-4 text-3xl font-bold tracking-tight lg:mt-6 lg:text-[2.6rem]">{{ $home['story_title'] }}</h2>
                @foreach ($home['story'] as $i => $paragraph)
                    <p @class(['max-w-2xl leading-relaxed', 'mt-6 text-[15px] lg:mt-8' => $i === 0, 'mt-5 text-sm text-white/90' => $i > 0])>{{ $paragraph }}</p>
                @endforeach
            </div>

            <figure class="relative order-first mx-auto w-full max-w-sm lg:order-none lg:max-w-none">
                <div class="absolute inset-0 translate-x-2.5 translate-y-2.5 bg-white/80" aria-hidden="true"></div>
                <div class="relative overflow-hidden rounded-sm bg-slate-900">
                    <div class="relative">
                        <img src="{{ asset($home['storefront_image']) }}" alt="{{ config('clinic.name') }} storefront" loading="lazy" class="aspect-[480/338] w-full object-cover">
                        <div class="absolute inset-x-0 bottom-0 h-1/2 bg-gradient-to-t from-slate-900 to-transparent"></div>
                    </div>
                    <figcaption class="px-6 pt-1 pb-6">
                        <p class="text-xl font-bold">{{ $home['storefront_title'] }}</p>
                        <span class="mt-2 block h-0.5 w-full bg-accent"></span>
                        <p class="mt-3 text-[13px] leading-snug text-white/85">{{ $home['storefront_text'] }}</p>
                    </figcaption>
                </div>
            </figure>
        </div>
    </section>

    {{-- ============ WHAT WE OFFER ============ --}}
    <section id="services" class="relative overflow-hidden bg-gradient-to-b from-brand-light to-white">
        <div class="paw-pattern absolute inset-0 text-brand/[0.08]" aria-hidden="true"></div>
        <div class="relative mx-auto max-w-6xl px-6 py-14 lg:py-16">
            <p class="text-xs font-bold uppercase tracking-wider text-brand-dark">What We Do</p>
            <h2 class="mt-2 text-3xl font-bold tracking-tight text-brand lg:text-[2.6rem]">What Do We Offer</h2>

            <div class="mt-8 grid items-start gap-6 lg:grid-cols-[1.65fr_1fr] lg:gap-12">
                <div class="space-y-5">
                    @foreach ($home['offers'] as $i => $offer)
                        <div @class(['rounded-sm px-5 py-4 text-white shadow-sm', 'bg-brand' => $i % 2 === 0, 'bg-brand/80' => $i % 2 === 1])>
                            <p class="flex items-center gap-2.5 font-semibold"><span class="inline-block size-1.5 shrink-0 rounded-full bg-white lg:rounded-none"></span>{{ $offer['title'] }}</p>
                            <p class="mt-2 text-sm leading-relaxed text-white/90 lg:text-[13px]">{{ $offer['text'] }}</p>
                        </div>
                    @endforeach
                </div>

                <aside class="relative overflow-hidden rounded-sm bg-brand p-6 text-white shadow-md lg:p-7">
                    <div class="paw-pattern absolute inset-0 text-white/[0.07]" aria-hidden="true"></div>
                    <div class="relative">
                        <p class="flex items-center gap-3 text-sm font-bold uppercase tracking-wide">
                            <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="6" y="2.5" width="12" height="19" rx="1"/><path d="M15 12h.01"/></svg>
                            Care Beyond Our Doors
                        </p>
                        <h3 class="mt-5 text-lg leading-snug font-bold">{{ $home['beyond']['title'] }}</h3>
                        <p class="mt-3 text-sm leading-relaxed text-white/90">{{ $home['beyond']['text'] }}</p>
                        <ul class="mt-5 space-y-3 text-sm font-semibold">
                            @foreach ($home['beyond']['points'] as $point)
                                <li class="flex items-center gap-2.5"><span class="inline-block size-1.5 bg-white"></span>{{ $point }}</li>
                            @endforeach
                        </ul>
                        <p class="mt-6 border-t border-white/50 pt-4 text-[11px] leading-relaxed text-white/80">{{ $home['beyond']['note'] }}</p>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    {{-- ============ LATEST ADVISORIES (only shown when staff have published some) ============ --}}
    @if (($latestPosts ?? collect())->isNotEmpty())
        <section class="border-t border-slate-200 bg-white">
            <div class="mx-auto max-w-6xl px-6 py-14">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-brand-dark">Disease Updates</p>
                        <h2 class="mt-2 text-3xl font-bold tracking-tight text-brand">Latest Advisories</h2>
                    </div>
                    <a href="{{ route('posts.index', ['type' => 'advisories']) }}" class="text-sm font-bold text-accent underline underline-offset-4 hover:text-accent-dark">View all</a>
                </div>

                <div class="mt-8 grid gap-6 md:grid-cols-3">
                    @foreach ($latestPosts as $p)
                        <a href="{{ route('posts.show', $p) }}" class="group flex flex-col overflow-hidden rounded-md border border-slate-200 bg-white shadow-sm hover:border-brand hover:shadow-md">
                            @if ($p->thumbnail_url)
                                <img src="{{ $p->thumbnail_url }}" alt="" loading="lazy" class="aspect-[16/10] w-full object-cover">
                            @else
                                <div class="flex aspect-[16/10] w-full items-center justify-center bg-brand-light text-brand" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" class="size-10 fill-none stroke-current stroke-[1.5]"><path d="M20 13c0 5-3.5 7.5-7.7 8.9a1 1 0 0 1-.6 0C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.2-2.7a1.2 1.2 0 0 1 1.6 0C14.5 3.8 17 5 19 5a1 1 0 0 1 1 1Z"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
                                </div>
                            @endif
                            <div class="flex flex-1 flex-col p-5">
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ $p->date_posted->format('M j, Y') }}</p>
                                <h3 class="mt-2 font-bold leading-snug group-hover:text-brand">{{ $p->title }}</h3>
                                @if (filled($p->body_text))
                                    <p class="mt-2 text-sm leading-relaxed text-slate-500">{{ $p->excerpt }}</p>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ============ CTA + MAP ============ --}}
    <section id="map" class="relative overflow-hidden bg-white">
        <div class="paw-pattern absolute inset-0 text-accent/[0.07]" aria-hidden="true"></div>
        <div class="absolute inset-0 bg-gradient-to-br from-transparent from-55% to-accent/60 [clip-path:polygon(100%_8%,100%_100%,0_100%,0_78%)] lg:[clip-path:polygon(100%_10%,100%_100%,0_100%,0_88%)]" aria-hidden="true"></div>

        <div class="relative mx-auto max-w-6xl px-6 py-14 lg:py-16">
            <h2 class="text-[1.75rem] leading-tight font-bold tracking-tight text-accent lg:text-center lg:text-[2.6rem]">Ready to Give Your Pet the Best Care?</h2>

            <div class="mt-8 grid items-center gap-8 lg:mt-14 lg:grid-cols-[1fr_1.6fr] lg:gap-14">
                <div class="space-y-4 lg:space-y-9 lg:px-6">
                    @foreach ($contactButtons as $btn)
                        <a href="{{ $btn['href'] }}" @if ($btn['external']) target="_blank" rel="noopener" @endif
                            class="flex items-center gap-4 rounded-md bg-gradient-to-r from-accent to-[color-mix(in_oklab,var(--clinic-accent)_70%,white)] px-5 py-4 text-white shadow-md transition hover:brightness-95 lg:flex-col lg:gap-2 lg:rounded-none lg:px-6 lg:py-7 lg:text-center">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-white text-accent">
                                <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">{!! $btn['icon'] !!}</svg>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-base font-bold lg:text-sm">{{ $btn['title'] }}</span>
                                <span class="block truncate text-sm text-white/90 lg:text-xs">{{ $btn['sub'] }}</span>
                            </span>
                            <svg class="size-5 shrink-0 lg:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                        </a>
                    @endforeach
                </div>

                <div>
                    <div class="bg-white p-2 shadow-xl lg:p-3">
                        <iframe src="{{ Clinic::mapEmbedUrl() }}" title="Map showing {{ config('clinic.name') }}" class="block aspect-[4/3] w-full border-0 lg:aspect-[7/6]" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                    </div>
                    <p class="mt-4 text-center">
                        <a href="{{ route('map') }}" class="inline-block rounded-full bg-white px-5 py-2 text-sm font-semibold text-accent shadow-md hover:bg-accent-light">Find us on the map &rarr;</a>
                    </p>
                </div>
            </div>
        </div>
    </section>

</x-layouts.app>
