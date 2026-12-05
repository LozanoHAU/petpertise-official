@php
    /*
     * One post: a disease advisory OR a community event (PostController::show).
     * Always:         $post, $more (more advisories; empty for an event).
     * Event only:     $state (Open|Full|Closed|Completed|Cancelled), $slotsLeft (null = unlimited), $limit, $pickMax, $canCancel, $ticket.
     * Signed-in owner only (event): $owner, $pets (their pets), $signed (their pets signed up), $available (their pets not signed up),
     *                 $ticket (their check-in ID for this event, once something is signed up).
     * An event page never shows who else signed up.
     */
    $isEvent = $post->isEvent();

    if ($isEvent) {
        $label = 'text-[10px] font-bold uppercase tracking-wider text-slate-500';
        $primary = 'rounded-md bg-brand px-8 py-3 text-[11px] font-bold uppercase tracking-wider text-white hover:bg-brand-dark';
        $outline = 'rounded-md border border-brand px-6 py-3 text-[11px] font-bold uppercase tracking-wider hover:bg-brand-light/40';
        $pill = match ($state) {
            'Open' => 'border-green-600 bg-green-50 text-green-800',
            'Full' => 'border-yellow-500 bg-yellow-50 text-yellow-800',
            'Cancelled' => 'border-red-600 bg-red-50 text-red-800',
            default => 'border-slate-400 bg-brand-light/70 text-slate-600',
        };
        $places = $slotsLeft === null ? 'Unlimited' : $slotsLeft . ' ' . \Illuminate\Support\Str::plural('place', $slotsLeft) . ' left';
        $oldPets = array_map('intval', (array) old('pets', []));
    }
@endphp

<x-layouts.app :title="$post->title">

@if ($isEvent)
    {{-- ============ THE EVENT ============ --}}
    <section class="border-b border-slate-300 bg-brand-light/70 bg-gradient-to-b from-brand-light via-white to-white">
        <div class="mx-auto max-w-6xl px-6 py-12">
            <a href="{{ route('posts.index', ['type' => 'events']) }}" class="text-xs font-bold uppercase tracking-wider text-slate-500 hover:text-brand">&larr; All events</a>

            <div class="mt-6 flex flex-wrap items-center gap-3">
                <span class="inline-block whitespace-nowrap border px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider {{ $pill }}">{{ $state }}</span>
                <span class="{{ $label }}">Community event</span>
            </div>

            <h1 class="text-brand-dark mt-4 max-w-3xl text-4xl font-extrabold tracking-tight">{{ $post->title }}</h1>

            <dl class="mt-8 grid gap-px border border-slate-300 bg-slate-300 sm:grid-cols-2 lg:grid-cols-4">
                <div class="bg-white p-5">
                    <dt class="{{ $label }}">Date</dt>
                    <dd class="mt-2 font-bold">{{ $post->date_label }}</dd>
                </div>
                <div class="bg-white p-5">
                    <dt class="{{ $label }}">Time</dt>
                    <dd class="mt-2 font-bold">{{ $post->time_label }}</dd>
                </div>
                <div class="bg-white p-5">
                    <dt class="{{ $label }}">Location</dt>
                    <dd class="mt-2 font-bold">{{ $post->location }}</dd>
                </div>
                <div class="bg-white p-5">
                    <dt class="{{ $label }}">Places</dt>
                    <dd class="mt-2 font-bold">{{ $places }}</dd>
                </div>
            </dl>
        </div>
    </section>

    @if (session('signed_up'))
        <div class="border-b border-green-600 bg-green-50" role="status">
            <div class="mx-auto max-w-6xl px-6 py-5">
                <p class="font-bold text-green-800">You are signed up.</p>
                <p class="mt-1 text-sm text-green-800">
                    {{ implode(', ', (array) session('signed_up')) }} {{ count((array) session('signed_up')) === 1 ? 'is' : 'are' }} confirmed for this event.
                    We also sent a confirmation by text message and email.
                </p>
                @if (! empty($ticket))
                    <p class="mt-2 text-sm text-green-800">
                        Your ID is <span class="font-mono text-base font-extrabold tracking-widest">{{ $ticket }}</span>. Show it at the event so the clinic can check you in.
                    </p>
                @endif
            </div>
        </div>
    @elseif (session('status'))
        <div class="border-b border-green-600 bg-green-50" role="status">
            <p class="mx-auto max-w-6xl px-6 py-3 text-sm font-medium text-green-800">{{ session('status') }}</p>
        </div>
    @endif

    <section class="border-b border-slate-300">
        <div class="mx-auto grid max-w-6xl gap-12 px-6 py-14 lg:grid-cols-[1.4fr_1fr]">

            {{-- Details written by the clinic --}}
            <div>
                <x-post-blocks :blocks="$post->content ?? []">
                    <p class="border border-dashed border-slate-300 px-5 py-10 text-center text-sm text-slate-500">No further details have been added for this event.</p>
                </x-post-blocks>
            </div>

            {{-- Sign-up panel --}}
            <aside class="order-first lg:order-last">
                <div class="border border-slate-300 bg-white p-6">
                    <h2 class="text-brand-dark text-sm font-bold">Sign up</h2>

                    @if ($errors->any())
                        <ul class="mt-4 space-y-1 border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                            @foreach ($errors->all() as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    @endif

                    {{-- The owner's check-in ID: one per owner per event, shared by all of their signed-up pets --}}
                    @if ($signed->isNotEmpty() && ! empty($ticket) && ! in_array($state, ['Cancelled', 'Completed'], true))
                        <div class="mt-4 border-2 border-brand bg-brand-light/40 p-4">
                            <p class="{{ $label }}">Your ID</p>
                            <p class="mt-1 font-mono text-xl font-extrabold tracking-widest">{{ $ticket }}</p>
                            <p class="mt-2 text-xs leading-relaxed text-slate-500">Show this ID at the event so the clinic can check you in. It covers all of your signed-up pets.</p>
                        </div>
                    @endif

                    {{-- This owner's pets that are already signed up --}}
                    @if ($signed->isNotEmpty())
                        <div class="mt-4">
                            <p class="{{ $label }}">Signed up</p>
                            <ul class="mt-2 divide-y divide-slate-200 border border-slate-200">
                                @foreach ($signed as $pet)
                                    <li class="flex items-center justify-between gap-3 px-3 py-2.5 text-sm">
                                        <span><span class="font-semibold">{{ $pet->pet_name }}</span> <span class="text-slate-500">{{ $pet->species }}</span></span>

                                        @if ($canCancel)
                                            <form method="POST" action="{{ route('posts.cancel', $post) }}" data-confirm="Cancel this sign-up? The place will be released." data-confirm-ok="Cancel sign-up">
                                                @csrf
                                                <input type="hidden" name="pets[]" value="{{ $pet->pet_id }}">
                                                <button type="submit" class="text-xs font-semibold text-red-700 underline underline-offset-4 hover:text-red-900">Cancel</button>
                                            </form>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($state === 'Cancelled')
                        <p class="mt-4 text-sm text-slate-600">The clinic cancelled this event. Sign-ups are closed.</p>
                    @elseif ($state === 'Completed')
                        <p class="mt-4 text-sm text-slate-600">This event has finished. Sign-ups are closed.</p>
                    @elseif ($state === 'Closed')
                        <p class="mt-4 text-sm text-slate-600">Sign-ups closed when the event started.</p>
                    @elseif ($state === 'Full')
                        <p class="mt-4 text-sm text-slate-600">This event is full. Sign-ups are closed unless a place is freed.</p>
                    @elseif (! $owner)
                        <p class="mt-4 text-sm text-slate-600">Sign in to sign your pets up. You will come straight back to this page.</p>
                        <a href="{{ route('posts.signup.start', $post) }}" class="{{ $primary }} mt-5 inline-block">Sign in to sign up</a>
                    @elseif ($pets->isEmpty())
                        <p class="mt-4 text-sm text-slate-600">You have no pets yet. Add a pet first, then come back to sign up.</p>
                        <a href="{{ route('pets.create') }}" class="{{ $outline }} mt-5 inline-block">Add Pet</a>
                    @elseif ($available->isEmpty())
                        <p class="mt-4 text-sm text-slate-600">All of your pets are signed up.</p>
                    @elseif ($pickMax < 1)
                        <p class="mt-4 text-sm text-slate-600">You already have {{ $limit }} pets signed up, which is the most one owner can sign up to an event.</p>
                    @else
                        <form id="signup-form" method="POST" action="{{ route('posts.signup', $post) }}" data-max="{{ $pickMax }}" class="mt-4">
                            @csrf
                            <p class="text-xs leading-relaxed text-slate-500">
                                Tick the pets you are bringing (up to {{ $pickMax }} more; {{ $limit }} per owner). Your place is confirmed straight away
                                and you get an ID to show at the event. You can cancel before the event starts.
                            </p>

                            <div class="mt-3 space-y-2">
                                @foreach ($available as $pet)
                                    <label class="flex cursor-pointer items-center gap-3 border border-slate-300 px-3 py-2.5 text-sm hover:border-brand">
                                        <input type="checkbox" name="pets[]" value="{{ $pet->pet_id }}" class="size-4 accent-brand" @checked(in_array($pet->pet_id, $oldPets, true))>
                                        <span>
                                            <span class="font-semibold">{{ $pet->pet_name }}</span>
                                            <span class="text-slate-500">{{ $pet->species }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>

                            <button type="submit" class="{{ $primary }} mt-5 w-full">Confirm sign-up</button>
                        </form>

                        <script>
                            (() => {
                                const form = document.getElementById('signup-form');
                                if (!form) return;
                                const max = Number(form.dataset.max);
                                const boxes = Array.from(form.querySelectorAll('input[type=checkbox]'));
                                const sync = () => {
                                    const n = boxes.filter((b) => b.checked).length;
                                    boxes.forEach((b) => { b.disabled = !b.checked && n >= max; });
                                };
                                boxes.forEach((b) => b.addEventListener('change', sync));
                                sync();
                            })();
                        </script>
                    @endif
                </div>
            </aside>
        </div>
    </section>

@else
        {{-- ============ THE ADVISORY ============ --}}
        <section class="border-b border-slate-300">
            <div class="mx-auto max-w-6xl px-6 py-14">
                <a href="{{ route('posts.index', ['type' => 'advisories']) }}" class="inline-flex items-center gap-1 text-xs font-bold uppercase tracking-wider text-slate-500 hover:text-brand">
                    <svg viewBox="0 0 24 24" class="size-4 fill-none stroke-current stroke-2" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>All disease updates
                </a>

                <article class="mx-auto mt-10 max-w-3xl">
                    <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-accent">
                        <span class="inline-block size-2.5 border border-slate-400"></span>{{ $post->type_label }}
                    </p>
                    <h1 class="text-brand-dark mt-4 text-4xl font-extrabold leading-tight tracking-tight md:text-5xl">{{ $post->title }}</h1>
                    <p class="mt-4 text-sm text-slate-500">
                        {{ $post->date_posted->format('F j, Y') }}@if ($post->staff) · {{ $post->staff->full_name }}@endif
                    </p>

                    <x-post-blocks :blocks="$post->content ?? []" class="mt-10 border-t border-slate-200 pt-10" />

                    <aside class="mt-14 border-2 border-brand bg-brand-light/40 p-6">
                        <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z"/></svg>
                            Worried about your pet?
                        </p>
                        <p class="mt-3 text-sm leading-relaxed text-slate-600">
                            If your pet shows any of the signs described above, contact the clinic or book a visit.
                        </p>
                        <div class="mt-5 flex flex-wrap gap-3">
                            <a href="tel:{{ config('clinic.phone_link') }}" class="rounded-md bg-brand px-5 py-3 text-xs font-bold uppercase tracking-wider text-white hover:bg-brand-dark">Call {{ config('clinic.phone') }}</a>
                            <a href="{{ route('services') }}" class="rounded-md border border-brand bg-white px-5 py-3 text-xs font-bold uppercase tracking-wider hover:bg-brand-light/40">Book a visit</a>
                        </div>
                    </aside>
                </article>
            </div>
        </section>

@endif

    {{-- ============ MORE ADVISORIES ============ --}}
    @if ($more->isNotEmpty())
        <section class="bg-brand-light/40">
            <div class="mx-auto max-w-6xl px-6 py-14">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <h2 class="text-brand-dark text-2xl font-extrabold tracking-tight">More disease updates</h2>
                    <a href="{{ route('posts.index', ['type' => 'advisories']) }}" class="text-xs font-bold uppercase tracking-wider underline underline-offset-4 hover:text-slate-600">View all</a>
                </div>

                <div class="mt-6 grid gap-6 md:grid-cols-3">
                    @foreach ($more as $m)
                        <a href="{{ route('posts.show', $m) }}" class="group flex flex-col border border-slate-300 bg-white hover:border-brand">
                            @if ($m->thumbnail_url)
                                <img src="{{ $m->thumbnail_url }}" alt="" loading="lazy" class="aspect-[16/10] w-full border-b border-slate-200 object-cover">
                            @else
                                <div class="flex aspect-[16/10] w-full items-center justify-center border-b border-slate-200 bg-brand-light/70 text-slate-400" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" class="size-10 fill-none stroke-current stroke-[1.5]"><path d="M20 13c0 5-3.5 7.5-7.7 8.9a1 1 0 0 1-.6 0C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.2-2.7a1.2 1.2 0 0 1 1.6 0C14.5 3.8 17 5 19 5a1 1 0 0 1 1 1Z"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
                                </div>
                            @endif
                            <div class="p-5">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ $m->date_posted->format('M j, Y') }}</p>
                                <h3 class="mt-2 font-bold leading-snug group-hover:underline group-hover:underline-offset-4">{{ $m->title }}</h3>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

</x-layouts.app>
