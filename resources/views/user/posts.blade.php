@php
    // 1 2 3 ... style pager (same look as the staff side and My Pets). Plain links, no "Showing x of y" text.
    $pager = function ($p) {
        if (! $p->hasPages()) {
            return '';
        }

        $cur = $p->currentPage();
        $last = $p->lastPage();
        $pages = collect([1, $last])->merge(range(max(1, $cur - 1), min($last, $cur + 1)))->unique()->sort()->values();
        $base = 'inline-flex min-w-9 items-center justify-center rounded-md border px-3 py-2 text-xs font-bold';
        $link = fn ($url, $text) => '<a href="' . e($url) . '" class="' . $base . ' border-slate-300 bg-white hover:border-brand">' . $text . '</a>';

        $html = $p->onFirstPage()
            ? '<span class="' . $base . ' cursor-not-allowed border-slate-200 text-slate-300">Previous</span>'
            : $link($p->previousPageUrl(), 'Previous');

        $before = 0;
        foreach ($pages as $n) {
            if ($n - $before > 1) {
                $html .= '<span class="px-1 text-slate-400">…</span>';
            }
            $html .= $n === $cur
                ? '<span aria-current="page" class="' . $base . ' border-brand bg-brand text-white">' . $n . '</span>'
                : $link($p->url($n), $n);
            $before = $n;
        }

        $html .= $p->hasMorePages()
            ? $link($p->nextPageUrl(), 'Next')
            : '<span class="' . $base . ' cursor-not-allowed border-slate-200 text-slate-300">Next</span>';

        return new \Illuminate\Support\HtmlString('<nav class="flex flex-wrap items-center gap-2" aria-label="Pages">' . $html . '</nav>');
    };

    // Filter links keep the search words. "all" has no ?type= in its address.
    $typeUrl = fn (string $t) => route('posts.index', array_filter(['type' => $t === 'all' ? null : $t, 'q' => $q !== '' ? $q : null]));
    $chips = ['all' => 'All', 'advisories' => 'Disease updates', 'events' => 'Community events'];
    $heading = match ($type) {
        'advisories' => 'Disease Updates',
        'events' => 'Community Events',
        default => 'Posts',
    };
    $intro = match ($type) {
        'advisories' => 'Health advisories from our veterinarian about illnesses and precautions every pet owner should know about. Check here for the latest.',
        'events' => 'Events run by ' . config('clinic.name') . '. Anyone can read about them. Open one to sign your pets up.',
        default => 'Health advisories from our veterinarian and community events run by the clinic, all in one place. Open an event to sign your pets up.',
    };
@endphp


<x-layouts.app title="Posts">

    {{-- ============ HEADER + SEARCH + FILTER ============ --}}
    <section class="border-b border-slate-300 bg-gradient-to-b from-brand-light via-white to-white">
        <div class="mx-auto max-w-6xl px-6 py-16">
            <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-accent">
                <span class="inline-block size-2.5 border border-slate-400"></span>
                Posts
            </p>
            <h1 class="text-brand-dark mt-4 text-4xl font-extrabold leading-tight tracking-tight md:text-5xl">{{ $heading }}</h1>
            <p class="mt-4 max-w-2xl leading-relaxed text-slate-600">{{ $intro }}</p>

            <form method="GET" action="{{ route('posts.index') }}" role="search" class="mt-8 flex max-w-xl gap-3">
                @if ($type !== 'all')
                    <input type="hidden" name="type" value="{{ $type }}">
                @endif
                <div class="relative flex-1">
                    <svg viewBox="0 0 24 24" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 fill-none stroke-current stroke-2 text-slate-400" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input type="search" name="q" value="{{ $q }}" maxlength="100" autocomplete="off" aria-label="Search posts"
                        placeholder="Search by title or text…"
                        class="w-full rounded-md border border-slate-300 bg-white py-3 pl-10 pr-3 text-sm placeholder:text-slate-400 focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand">
                </div>
                <button type="submit" class="rounded-md bg-brand px-6 py-3 text-xs font-bold uppercase tracking-wider text-white hover:bg-brand-dark">Search</button>
            </form>

            <nav class="mt-6 flex flex-wrap gap-2" aria-label="Filter posts">
                @foreach ($chips as $key => $text)
                    <a href="{{ $typeUrl($key) }}" @if ($type === $key) aria-current="page" @endif
                        @class([
                            'rounded-md border px-4 py-2 text-xs font-bold uppercase tracking-wider',
                            'border-brand bg-brand text-white' => $type === $key,
                            'border-slate-300 bg-white hover:border-brand' => $type !== $key,
                        ])>{{ $text }}</a>
                @endforeach
            </nav>
        </div>
    </section>

    @if ($q !== '')
        <div class="border-b border-slate-300 bg-brand-light/40">
            <p class="mx-auto max-w-6xl px-6 py-4 text-sm text-slate-600">
                Results for <span class="font-semibold text-slate-900">&ldquo;{{ $q }}&rdquo;</span>
                <a href="{{ $type === 'all' ? route('posts.index') : route('posts.index', ['type' => $type]) }}" class="ml-3 font-semibold underline underline-offset-4 hover:text-brand">Clear search</a>
            </p>
        </div>
    @endif

    {{-- ============ EVENTS (All and Community events) ============ --}}
    @if ($type !== 'advisories')
        <section class="border-b border-slate-300">
            <div class="mx-auto max-w-6xl px-6 py-14">
                <h2 class="text-brand-dark text-2xl font-extrabold tracking-tight">Upcoming events</h2>

                <div class="mt-6 space-y-4">
                    @forelse ($upcoming as $event)
                        @include('user.partials.event-card', ['event' => $event, 'past' => false])
                    @empty
                        <div class="border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                            <p class="font-bold">{{ $q !== '' ? 'No upcoming events match your search' : 'No upcoming events right now' }}</p>
                            <p class="mt-1 text-sm text-slate-500">
                                {{ $q !== '' ? 'Try different words, or clear the search to see everything.' : 'Check back soon, or call the clinic to ask what is planned.' }}
                            </p>
                        </div>
                    @endforelse
                </div>

                @if ($type === 'events' && $past->isNotEmpty())
                    <h2 class="text-brand-dark mt-16 text-2xl font-extrabold tracking-tight">Past events</h2>

                    <div class="mt-6 space-y-4">
                        @foreach ($past as $event)
                            @include('user.partials.event-card', ['event' => $event, 'past' => true])
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- ============ DISEASE UPDATES (All and Disease updates) ============ --}}
    @if ($type !== 'events')
        <section class="bg-brand-light/40">
            <div class="mx-auto max-w-6xl px-6 py-14">
                @if ($type === 'all')
                    <h2 class="text-brand-dark mb-6 text-2xl font-extrabold tracking-tight">Disease updates</h2>
                @endif

                @if ($posts->isEmpty())
                    <div class="border border-slate-300 bg-white px-6 py-16 text-center">
                        <p class="font-bold">{{ $q !== '' ? 'No advisories match your search' : 'No advisories have been posted yet' }}</p>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ $q !== '' ? 'Try different words, or clear the search to see everything.' : 'Please check back soon.' }}
                        </p>
                    </div>
                @else
                    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($posts as $p)
                            <a href="{{ route('posts.show', $p) }}" class="group flex flex-col border border-slate-300 bg-white hover:border-brand">
                                @if ($p->thumbnail_url)
                                    <img src="{{ $p->thumbnail_url }}" alt="" loading="lazy" class="aspect-[16/10] w-full border-b border-slate-200 object-cover">
                                @else
                                    <div class="flex aspect-[16/10] w-full items-center justify-center border-b border-slate-200 bg-brand-light/70 text-slate-400" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" class="size-10 fill-none stroke-current stroke-[1.5]"><path d="M20 13c0 5-3.5 7.5-7.7 8.9a1 1 0 0 1-.6 0C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.2-2.7a1.2 1.2 0 0 1 1.6 0C14.5 3.8 17 5 19 5a1 1 0 0 1 1 1Z"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
                                    </div>
                                @endif

                                <div class="flex flex-1 flex-col p-5">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ $p->date_posted->format('M j, Y') }}</p>
                                    <h3 class="mt-2 text-lg font-bold leading-snug group-hover:underline group-hover:underline-offset-4">{{ $p->title }}</h3>
                                    @if (filled($p->body_text))
                                        <p class="mt-2 flex-1 text-sm leading-relaxed text-slate-500">{{ $p->excerpt }}</p>
                                    @else
                                        <span class="flex-1"></span>
                                    @endif
                                    <p class="mt-4 text-xs font-bold uppercase tracking-wider">Read advisory <span aria-hidden="true">→</span></p>
                                </div>
                            </a>
                        @endforeach
                    </div>

                    @if ($posts->hasPages())
                        <div class="mt-10">
                            {{ $pager($posts) }}
                        </div>
                    @endif
                @endif
            </div>
        </section>
    @endif

</x-layouts.app>
