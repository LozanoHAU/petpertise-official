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
    <title>{{ $title }} | Petpertise Staff</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white font-sans text-slate-900 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-8 gap-y-4 px-6 py-5">
            <a href="{{ $signedIn ? route('staff.dashboard') : route('staff.login') }}" class="flex items-center gap-3">
                <span class="flex size-11 items-center justify-center rounded-md border-2 border-slate-900 text-lg font-bold">P</span>
                <span class="leading-tight">
                    <span class="block text-sm font-bold tracking-wide">PETPERTISE</span>
                    <span class="block text-[11px] uppercase tracking-wider text-slate-500">{{ config('clinic.name') }} &middot; Staff</span>
                </span>
            </a>

            @if ($nav && $signedIn)
                <nav class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm" aria-label="Staff">
                    @foreach ($links as $link)
                        @if ($link['href'])
                            <a href="{{ $link['href'] }}"
                                @class([
                                    'border-b-2 pb-1 font-medium',
                                    'border-slate-900 text-slate-900' => $link['active'],
                                    'border-transparent text-slate-500 hover:text-slate-900' => ! $link['active'],
                                ])>{{ $link['label'] }}</a>
                        @else
                            <span class="cursor-not-allowed border-b-2 border-transparent pb-1 text-slate-400" title="{{ $link['note'] ?? 'Coming soon' }}">{{ $link['label'] }}</span>
                        @endif
                    @endforeach

                    <form method="POST" action="{{ route('staff.logout') }}">
                        @csrf
                        <button type="submit" class="rounded-sm border border-slate-300 px-3 py-1.5 text-xs font-bold uppercase tracking-wider text-slate-700 hover:border-slate-900 hover:text-slate-900">
                            Sign Out
                        </button>
                    </form>
                </nav>
            @endif
        </div>
    </header>

    <main>
        {{ $slot }}
    </main>

    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 px-6 py-8 text-xs text-slate-500">
            <p>&copy; {{ now()->year }} Petpertise. Staff access only.</p>
            <p>{{ config('clinic.name') }}</p>
        </div>
    </footer>
</body>
</html>
