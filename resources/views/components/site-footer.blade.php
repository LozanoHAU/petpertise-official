@php
    $quickLinks = [
        'Home' => route('user.home'),
        'Services' => route('services'),
        'View Map' => route('map'),
        'Posts & Events' => route('posts.index'),
        'About Us' => route('about'),
    ];
    $socials = array_filter(config('clinic.socials', []));
    $groups = array_filter(['Quick Links' => $quickLinks, 'Social Connections' => $socials]);
@endphp

<footer class="relative overflow-hidden bg-brand text-white">
    <div class="paw-pattern absolute inset-0 text-white/[0.07]" aria-hidden="true"></div>

    <div class="relative mx-auto grid max-w-6xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-[1fr_1.1fr] md:py-14">
        <div class="text-center md:text-left">
            <p class="text-2xl font-bold">At {{ config('clinic.name') }},</p>
            <p class="mx-auto mt-3 max-w-md text-sm leading-relaxed text-white/90 md:mx-0">{{ config('clinic.footer_blurb') }}</p>
        </div>

        {{-- Desktop: open lists --}}
        <div class="hidden space-y-7 md:block">
            @foreach ($groups as $heading => $items)
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider">{{ $heading }}</p>
                    <ul class="mt-3 flex flex-wrap gap-x-7 gap-y-2 text-sm text-white/85">
                        @foreach ($items as $label => $href)
                            <li><a href="{{ $href }}" @if ($heading === 'Social Connections') target="_blank" rel="noopener" @endif class="hover:text-white hover:underline hover:underline-offset-4">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>

        {{-- Phone: collapsible groups --}}
        <div class="space-y-4 md:hidden">
            @foreach ($groups as $heading => $items)
                <details class="group rounded-lg border border-white/80">
                    <summary class="flex cursor-pointer list-none items-center justify-between px-5 py-4 text-base font-semibold [&::-webkit-details-marker]:hidden">
                        {{ $heading }}
                        <span class="text-xl leading-none group-open:hidden" aria-hidden="true">+</span>
                        <span class="hidden text-xl leading-none group-open:inline" aria-hidden="true">&minus;</span>
                    </summary>
                    <ul class="space-y-3 px-5 pb-4 text-sm text-white/90">
                        @foreach ($items as $label => $href)
                            <li><a href="{{ $href }}" @if ($heading === 'Social Connections') target="_blank" rel="noopener" @endif class="hover:underline">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </details>
            @endforeach
        </div>
    </div>

    <div class="relative bg-brand-gradient">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-1 px-4 py-3 text-xs font-semibold sm:flex-row sm:px-6">
            <p>&copy; {{ date('Y') }} {{ config('clinic.name') }}. All rights reserved.</p>
            <p class="text-white/80">Powered by Petpertise</p>
        </div>
    </div>
</footer>
