@php
    // Static for now. Swap `$isSignedIn` for @auth / auth()->check() when you wire up auth.
    $isSignedIn = auth()->check();

    $links = $isSignedIn
        ? [
            ['label' => 'Home', 'href' => url('/'), 'active' => request()->is('/')],
            ['label' => 'About Us', 'href' => url('/about'), 'active' => request()->is('about')],
            ['label' => 'Services', 'href' => url('/services'), 'active' => request()->is('services')],
            ['label' => 'Posts', 'href' => url('/posts'), 'active' => request()->is('posts*')],
            ['label' => 'My Pets', 'href' => url('/my-pets'), 'active' => request()->is('my-pets*')],
            ['label' => 'Profile', 'href' => url('/profile'), 'active' => request()->is('profile*')],
        ]
        : [
            ['label' => 'Home', 'href' => url('/'), 'active' => request()->is('/')],
            ['label' => 'About Us', 'href' => url('/about'), 'active' => request()->is('about')],
            ['label' => 'Services', 'href' => url('/services'), 'active' => request()->is('services')],
            ['label' => 'Posts', 'href' => url('/posts'), 'active' => request()->is('posts*')],
            ['label' => 'Sign In', 'href' => url('/login'), 'active' => request()->is('login')],
        ];
@endphp

<header class="border-b border-slate-300 bg-white">
    <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
        <a href="{{ url('/') }}" class="flex items-center gap-3">
            <span class="flex size-10 items-center justify-center rounded-md border-2 border-slate-900 text-lg font-bold">P</span>
            <span class="leading-tight">
                <span class="block text-sm font-bold tracking-wide">PETPERTISE</span>
                <span class="block text-[10px] font-medium uppercase tracking-wider text-slate-500">Mabalacat Pet Clinic</span>
            </span>
        </a>

        <nav class="flex items-center gap-6 text-sm">
            @foreach ($links as $link)
                <a
                    href="{{ $link['href'] }}"
                    @class([
                        'border-b-2 pb-1 transition-colors',
                        'border-slate-900 font-semibold text-slate-900' => $link['active'],
                        'border-transparent text-slate-500 hover:text-slate-900' => ! $link['active'],
                    ])
                >{{ $link['label'] }}</a>
            @endforeach

            @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-sm border border-slate-900 px-4 py-2 text-xs font-bold uppercase tracking-wider hover:bg-slate-900 hover:text-white">
                        Sign Out
                    </button>
                </form>
            @endauth
        </nav>
    </div>
</header>
