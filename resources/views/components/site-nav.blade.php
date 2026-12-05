@php
    $isSignedIn = auth()->check();

    // Main menu, same order as the design. About Us lives in the footer.
    $links = [
        ['label' => 'Home', 'href' => route('user.home'), 'active' => request()->routeIs('user.home')],
        ['label' => 'Services', 'href' => route('services'), 'active' => request()->routeIs('services', 'book.*')],
        ['label' => 'View Map', 'href' => route('map'), 'active' => request()->routeIs('map')],
        ['label' => 'Posts & Events', 'href' => route('posts.index'), 'active' => request()->routeIs('posts.*')],
    ];

    // Extra rows in the phone menu
    $accountLinks = $isSignedIn
        ? [
            ['label' => 'My Pets', 'href' => route('pets.index'), 'active' => request()->routeIs('pets.*')],
            ['label' => 'Profile', 'href' => route('profile.show'), 'active' => request()->routeIs('profile.*')],
        ]
        : [
            ['label' => 'Sign In', 'href' => route('login'), 'active' => request()->routeIs('login', 'register')],
        ];
@endphp

<header class="sticky top-0 z-40 border-b border-slate-200 bg-white shadow-[0_2px_8px_rgba(15,23,42,0.06)]">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-6 px-4 py-3 sm:px-6">
        {{-- Logo (image + two lines of text from config/clinic.php) --}}
        <a href="{{ route('user.home') }}" class="flex min-w-0 items-center gap-2.5">
            <img src="{{ asset(config('clinic.logo')) }}" alt="" class="h-11 w-auto shrink-0 sm:h-12">
            <span class="min-w-0 leading-none">
                <span class="block truncate text-lg font-extrabold uppercase tracking-wide text-accent sm:text-xl">{{ config('clinic.logo_title') }}</span>
                <span class="mt-1 block truncate text-[11px] font-semibold tracking-wide text-brand">{{ config('clinic.logo_subtitle') }}</span>
            </span>
        </a>

        {{-- Desktop menu --}}
        <nav class="hidden items-center gap-8 lg:flex" aria-label="Main">
            <ul class="flex items-center gap-7 text-sm">
                @foreach ($links as $link)
                    <li>
                        <a href="{{ $link['href'] }}" @if ($link['active']) aria-current="page" @endif
                            @class([
                                'border-b-2 pb-1 transition-colors',
                                'border-accent font-bold text-accent' => $link['active'],
                                'border-transparent text-slate-600 hover:text-accent' => ! $link['active'],
                            ])>{{ $link['label'] }}</a>
                    </li>
                @endforeach
            </ul>

            @if ($isSignedIn)
                <div class="flex items-center gap-5">
                    <a href="{{ route('pets.index') }}" class="group flex flex-col items-center gap-1 text-[11px] font-semibold text-slate-600" @if (request()->routeIs('pets.*')) aria-current="page" @endif>
                        <span @class(['flex size-10 items-center justify-center rounded-full border-2 border-brand transition-colors', 'bg-brand text-white' => request()->routeIs('pets.*'), 'text-brand group-hover:bg-brand group-hover:text-white' => ! request()->routeIs('pets.*')])>
                            <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><ellipse cx="12" cy="16" rx="4.5" ry="3.6"/><ellipse cx="6.2" cy="10.6" rx="1.9" ry="2.5" transform="rotate(-20 6.2 10.6)"/><ellipse cx="9.8" cy="7.2" rx="1.9" ry="2.5"/><ellipse cx="14.2" cy="7.2" rx="1.9" ry="2.5"/><ellipse cx="17.8" cy="10.6" rx="1.9" ry="2.5" transform="rotate(20 17.8 10.6)"/></svg>
                        </span>
                        My Pets
                    </a>
                    <a href="{{ route('profile.show') }}" class="group flex flex-col items-center gap-1 text-[11px] font-semibold text-slate-600" @if (request()->routeIs('profile.*')) aria-current="page" @endif>
                        <span @class(['flex size-10 items-center justify-center rounded-full border-2 border-accent transition-colors', 'bg-accent text-white' => request()->routeIs('profile.*'), 'text-accent group-hover:bg-accent group-hover:text-white' => ! request()->routeIs('profile.*')])>
                            <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 20.5c0-4 3.6-6.5 8-6.5s8 2.5 8 6.5a.5.5 0 0 1-.5.5h-15a.5.5 0 0 1-.5-.5Z"/></svg>
                        </span>
                        Profile
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="text-xs font-semibold text-slate-500 underline-offset-4 hover:text-accent hover:underline">Sign Out</button>
                    </form>
                </div>
            @else
                <a href="{{ route('login') }}" class="rounded-md bg-accent px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-white shadow-sm hover:bg-accent-dark">Sign In</a>
            @endif
        </nav>

        {{-- Phone menu button --}}
        <button type="button" id="menu-toggle" class="-mr-2 flex size-11 items-center justify-center rounded-md text-accent lg:hidden" aria-expanded="false" aria-controls="mobile-menu">
            <span class="sr-only">Open menu</span>
            <svg data-icon="open" class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
            <svg data-icon="close" class="hidden size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
    </div>

    {{-- Phone menu panel --}}
    <div id="mobile-menu" class="hidden h-[calc(100dvh-4.25rem)] flex-col overflow-y-auto border-t border-slate-200 bg-white lg:hidden">
        <nav class="px-4" aria-label="Main">
            <ul class="divide-y divide-slate-200">
                @foreach (array_merge($links, $accountLinks) as $link)
                    <li>
                        <a href="{{ $link['href'] }}" @if ($link['active']) aria-current="page" @endif
                            @class([
                                'flex items-center justify-between border-l-4 py-4 pl-3 pr-1 text-base',
                                'border-accent font-bold text-accent' => $link['active'],
                                'border-transparent text-slate-700' => ! $link['active'],
                            ])>
                            {{ $link['label'] }}
                            <svg class="size-4 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                        </a>
                    </li>
                @endforeach
                @if ($isSignedIn)
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center justify-between border-l-4 border-transparent py-4 pl-3 pr-1 text-left text-base text-slate-700">Sign Out</button>
                        </form>
                    </li>
                @endif
            </ul>
        </nav>

        <div class="mt-auto space-y-3 border-t border-slate-200 px-4 py-5">
            <p class="text-center text-xs text-slate-500">Need urgent care? Call <a href="tel:{{ config('clinic.phone_link') }}" class="font-semibold text-slate-700">{{ config('clinic.phone') }}</a></p>
            <a href="{{ route('services') }}" class="flex items-center justify-center rounded-md bg-accent px-6 py-3.5 text-sm font-bold text-white hover:bg-accent-dark">Book an Appointment</a>
            <a href="tel:{{ config('clinic.phone_link') }}" class="flex items-center justify-center gap-2 rounded-md border-2 border-brand px-6 py-3 text-sm font-bold text-brand hover:bg-brand-light">
                <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1Z"/></svg>
                Call Us
            </a>
        </div>
    </div>
</header>

<script>
    (() => {
        const btn = document.getElementById('menu-toggle');
        const panel = document.getElementById('mobile-menu');
        if (!btn || !panel) return;
        const set = (open) => {
            btn.setAttribute('aria-expanded', open);
            panel.classList.toggle('hidden', !open);
            panel.classList.toggle('flex', open);
            btn.querySelector('[data-icon=open]').classList.toggle('hidden', open);
            btn.querySelector('[data-icon=close]').classList.toggle('hidden', !open);
            btn.querySelector('.sr-only').textContent = open ? 'Close menu' : 'Open menu';
            document.body.classList.toggle('overflow-hidden', open);
        };
        btn.addEventListener('click', () => set(btn.getAttribute('aria-expanded') !== 'true'));
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') set(false); });
        window.matchMedia('(min-width: 1024px)').addEventListener('change', (e) => { if (e.matches) set(false); });
    })();
</script>
