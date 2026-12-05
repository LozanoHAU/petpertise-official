@props(['title' => 'Staff', 'nav' => true])

@php
    $signedIn = auth('staff')->check();

    // Dashboard, Appointments, Patients, Service Transactions, Advisories and Profile exist so far. The other links are shown muted until those pages are built.
    // Advisories & Events is for the veterinarian only; other roles see it muted.
    $canPost = \App\Models\Post::canManage(auth('staff')->user());

    $links = [
        ['label' => 'Dashboard', 'href' => route('staff.dashboard'), 'active' => request()->routeIs('staff.dashboard')],
        ['label' => 'Appointments', 'href' => route('staff.appointments'), 'active' => request()->routeIs('staff.appointments*')],
        ['label' => 'Patients', 'href' => route('staff.patients'), 'active' => request()->routeIs('staff.patients*')],
        ['label' => 'Service Transactions', 'href' => route('staff.transactions'), 'active' => request()->routeIs('staff.transactions*')],
        ['label' => 'Advisories & Events', 'href' => $canPost ? route('staff.posts') : null, 'active' => request()->routeIs('staff.posts*'), 'note' => 'Veterinarian only'],
        ['label' => 'Profile', 'href' => route('staff.profile'), 'active' => request()->routeIs('staff.profile*')],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | {{ config('clinic.name') }} Staff</title>
    <link rel="icon" type="image/png" href="{{ asset(config('clinic.logo')) }}">
    <meta name="clinic-phone" content="{{ config('clinic.phone') }}" data-link="tel:{{ config('clinic.phone_link') }}">
    <style>:root { --clinic-primary: {{ config('clinic.colors.primary', '#2581cb') }}; --clinic-accent: {{ config('clinic.colors.accent', '#ff2525') }}; }</style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-white font-sans text-slate-900 antialiased">
    <div class="h-1 bg-brand-gradient" aria-hidden="true"></div>
    <header class="sticky top-0 z-40 border-b border-slate-200 bg-white shadow-[0_2px_8px_rgba(15,23,42,0.06)]">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-8 gap-y-3 px-4 py-3 sm:px-6">
            <a href="{{ $signedIn ? route('staff.dashboard') : route('staff.login') }}" class="flex min-w-0 items-center gap-2.5">
                <img src="{{ asset(config('clinic.logo')) }}" alt="" class="h-11 w-auto shrink-0">
                <span class="min-w-0 leading-none">
                    <span class="block truncate text-lg font-extrabold uppercase tracking-wide text-accent">{{ config('clinic.logo_title') }}</span>
                    <span class="mt-1 block truncate text-[11px] font-semibold tracking-wide text-brand">{{ config('clinic.logo_subtitle') }} &middot; Staff portal</span>
                </span>
            </a>

            @if ($nav && $signedIn)
                <button type="button" id="staff-menu-toggle" class="-mr-2 flex size-11 items-center justify-center rounded-md text-accent lg:hidden" aria-expanded="false" aria-controls="staff-nav">
                    <span class="sr-only">Open menu</span>
                    <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
                </button>

                <nav id="staff-nav" class="hidden w-full flex-col gap-1 border-t border-slate-200 pt-2 pb-1 text-sm lg:flex lg:w-auto lg:flex-row lg:flex-wrap lg:items-center lg:gap-x-6 lg:gap-y-2 lg:border-0 lg:p-0" aria-label="Staff">
                    @foreach ($links as $link)
                        @if ($link['href'])
                            <a href="{{ $link['href'] }}" @if ($link['active']) aria-current="page" @endif
                                @class([
                                    'border-l-4 py-2.5 pl-3 lg:border-l-0 lg:border-b-2 lg:py-0 lg:pb-1 lg:pl-0',
                                    'border-accent font-bold text-accent' => $link['active'],
                                    'border-transparent font-medium text-slate-600 hover:text-accent' => ! $link['active'],
                                ])>{{ $link['label'] }}</a>
                        @else
                            <span class="cursor-not-allowed border-l-4 border-transparent py-2.5 pl-3 text-slate-400 lg:border-l-0 lg:border-b-2 lg:py-0 lg:pb-1 lg:pl-0" title="{{ $link['note'] ?? 'Coming soon' }}">{{ $link['label'] }}</span>
                        @endif
                    @endforeach

                    <form method="POST" action="{{ route('staff.logout') }}" class="pt-2 lg:pt-0">
                        @csrf
                        <button type="submit" class="w-full rounded-md border-2 border-brand px-3 py-2 text-xs font-bold uppercase tracking-wider text-brand hover:bg-brand hover:text-white lg:w-auto lg:py-1.5">
                            Sign Out
                        </button>
                    </form>
                </nav>
            @endif
        </div>
    </header>

    <main class="flex-1">
        {{ $slot }}
    </main>

    <footer class="bg-brand text-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 px-6 py-5 text-xs font-semibold">
            <p>&copy; {{ now()->year }} {{ config('clinic.name') }}. Staff access only.</p>
            <p class="text-white/80">Powered by Petpertise</p>
        </div>
    </footer>

    <script>
        (() => {
            const btn = document.getElementById('staff-menu-toggle');
            const nav = document.getElementById('staff-nav');
            if (!btn || !nav) return;
            btn.addEventListener('click', () => {
                const open = btn.getAttribute('aria-expanded') !== 'true';
                btn.setAttribute('aria-expanded', open);
                nav.classList.toggle('hidden', !open);
                nav.classList.toggle('flex', open);
            });
        })();
    </script>
</body>
</html>
