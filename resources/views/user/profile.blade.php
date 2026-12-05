@php
    /*
     * Owner profile. One page, five sections picked by ?tab= (see ProfileController):
     *   overview | transactions | events | details | security
     * Overview gets:      $upcoming, $visitsDone, $spent, $recent, $attention
     * Transactions gets:  $transactions (paginator), $total, $filters, $isFiltered, $hasAny
     * Events:             $upcomingEvents, $pastEvents (each item: ['event' => Post, 'pets' => pets signed up, 'code' => check-in ID])
     * Always:             $owner, $tab, $pets
     */
    $label = 'text-[10px] font-bold uppercase tracking-wider text-slate-500';
    $input = 'mt-1.5 w-full border border-slate-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-brand focus-visible:ring-2 focus-visible:ring-brand/20';
    $primary = 'rounded-md bg-brand px-8 py-3 text-[11px] font-bold uppercase tracking-wider text-white hover:bg-brand-dark';
    $outline = 'rounded-md border border-brand px-6 py-3 text-[11px] font-bold uppercase tracking-wider hover:bg-brand-light/40';
    $money = fn ($amount) => '₱' . number_format((float) $amount, 2);
    $tabUrl = fn (string $key) => route('profile.show', ['tab' => $key]);

    $tabs = [
        'overview' => 'Overview',
        'transactions' => 'Transactions',
        'events' => 'My events',
        'details' => 'Edit details',
        'security' => 'Password',
    ];

    // Same colours as My Pets: green up to date, yellow due soon, red overdue
    $pill = fn (string $status) => match (true) {
        $status === 'Confirmed' => 'bg-brand text-white border-brand',
        str_starts_with($status, 'Due') => 'bg-yellow-50 text-yellow-800 border-yellow-500',
        str_starts_with($status, 'Overdue') => 'bg-red-50 text-red-800 border-red-600',
        default => 'bg-white text-slate-900 border-brand',
    };

    // Previous 1 2 3 … Next (same look as My Pets)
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
@endphp

<x-layouts.app title="Profile">

    {{-- ============ HEADER + SECTION TABS ============ --}}
    <section class="border-b border-slate-300 bg-brand-light/70 bg-gradient-to-b from-brand-light via-white to-white">
        <div class="mx-auto max-w-6xl px-6 pt-12">
            <div class="flex flex-wrap items-center gap-6">
                @if ($owner->photo_url)
                    <img src="{{ $owner->photo_url }}" alt="Your profile photo" class="size-20 border border-slate-300 object-cover">
                @else
                    <span class="flex size-20 items-center justify-center bg-brand text-3xl font-bold text-white" aria-hidden="true">{{ $owner->initial }}</span>
                @endif

                <div>
                    <h1 class="text-brand-dark text-4xl font-extrabold tracking-tight">{{ $owner->full_name }}</h1>
                    <p class="mt-2 text-sm text-slate-500">Member since {{ $owner->created_at?->format('F Y') }} &middot; {{ $owner->email }}</p>
                </div>
            </div>

            <nav class="mt-10 flex flex-wrap gap-x-8" aria-label="Profile sections">
                @foreach ($tabs as $key => $text)
                    <a href="{{ $tabUrl($key) }}"
                       @if ($tab === $key) aria-current="page" @endif
                       @class([
                           'border-b-2 pb-3 text-sm transition-colors',
                           'border-brand font-semibold text-slate-900' => $tab === $key,
                           'border-transparent text-slate-500 hover:text-brand' => $tab !== $key,
                       ])>{{ $text }}</a>
                @endforeach
            </nav>
        </div>
    </section>

    @if (session('status'))
        <div class="border-b border-green-600 bg-green-50" role="status">
            <p class="mx-auto max-w-6xl px-6 py-3 text-sm font-medium text-green-800">{{ session('status') }}</p>
        </div>
    @endif

    {{-- ====================================================================== --}}
    {{-- OVERVIEW                                                               --}}
    {{-- ====================================================================== --}}
    @if ($tab === 'overview')
        <section class="border-b border-slate-300">
            <div class="mx-auto max-w-6xl px-6 py-14">

                <dl class="grid gap-px border border-slate-300 bg-slate-300 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="bg-white p-5">
                        <dt class="{{ $label }}">Pets registered</dt>
                        <dd class="mt-2 text-3xl font-extrabold tabular-nums">{{ $pets->count() }}</dd>
                    </div>
                    <div class="bg-white p-5">
                        <dt class="{{ $label }}">Visits completed</dt>
                        <dd class="mt-2 text-3xl font-extrabold tabular-nums">{{ $visitsDone }}</dd>
                    </div>
                    <div class="bg-white p-5">
                        <dt class="{{ $label }}">Upcoming visits</dt>
                        <dd class="mt-2 text-3xl font-extrabold tabular-nums">{{ $upcoming->count() }}</dd>
                    </div>
                    <div class="bg-white p-5">
                        <dt class="{{ $label }}">Recorded at the clinic</dt>
                        <dd class="mt-2 text-3xl font-extrabold tabular-nums">{{ $money($spent) }}</dd>
                    </div>
                </dl>

                <div class="mt-12 grid gap-12 lg:grid-cols-[1.4fr_1fr]">

                    {{-- left: upcoming + latest transactions --}}
                    <div>
                        <h2 class="text-brand-dark text-sm font-bold">Upcoming visits</h2>
                        <div class="mt-4 space-y-4">
                            @forelse ($upcoming->take(3) as $a)
                                <div class="flex items-center gap-5 border border-slate-300 bg-white p-4">
                                    <div class="w-16 shrink-0 border border-slate-300 text-center">
                                        <div class="bg-brand py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">{{ $a->starts_at->format('M') }}</div>
                                        <div class="py-1 text-2xl font-extrabold">{{ $a->starts_at->format('j') }}</div>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-semibold">{{ $a->purpose }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $a->pet?->pet_name }} &middot; {{ $a->time_label }}</p>
                                    </div>
                                    <a href="{{ route('book.confirmation', $a->appointment_id) }}" class="shrink-0 text-xs font-semibold underline underline-offset-4 hover:text-slate-600">Details</a>
                                </div>
                            @empty
                                <p class="border border-dashed border-slate-300 bg-white px-5 py-8 text-center text-sm text-slate-500">
                                    Nothing booked. <a href="{{ route('services') }}" class="font-semibold text-slate-900 underline underline-offset-4">Book a visit</a>
                                </p>
                            @endforelse

                            @if ($upcoming->count() > 3)
                                <p class="text-xs text-slate-500">+ {{ $upcoming->count() - 3 }} more. See each pet's visits on <a href="{{ route('pets.index') }}" class="font-semibold underline underline-offset-4">My Pets</a>.</p>
                            @endif
                        </div>

                        <div class="mt-12 flex items-end justify-between gap-4">
                            <h2 class="text-brand-dark text-sm font-bold">Latest transactions</h2>
                            @if ($recent->isNotEmpty())
                                <a href="{{ $tabUrl('transactions') }}" class="text-xs font-semibold underline underline-offset-4 hover:text-slate-600">See all</a>
                            @endif
                        </div>
                        <div class="mt-4 divide-y divide-slate-200 border border-slate-300 bg-white">
                            @forelse ($recent as $t)
                                <div class="flex items-center justify-between gap-4 p-4">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold">{{ $t->services_label ?: 'Services' }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $t->transaction_date->format('M j, Y') }} &middot; {{ $t->appointment?->pet?->pet_name }}</p>
                                    </div>
                                    <p class="shrink-0 text-sm font-extrabold tabular-nums">{{ $money($t->total_amount) }}</p>
                                </div>
                            @empty
                                <p class="px-5 py-8 text-center text-sm text-slate-500">No transactions yet. After a completed visit, the clinic records the services and total here.</p>
                            @endforelse
                        </div>
                    </div>

                    {{-- right: vaccines needing attention + pets + contact --}}
                    <div class="space-y-12">
                        <div>
                            <h2 class="text-brand-dark text-sm font-bold">Needs your attention</h2>
                            <div class="mt-4 divide-y divide-slate-200 border border-slate-300 bg-white">
                                @forelse ($attention as $p)
                                    <a href="{{ route('pets.index', ['pet' => $p->pet_id]) }}#vaccines" class="flex items-center justify-between gap-4 p-4 hover:bg-brand-light/40">
                                        <span class="text-sm font-semibold">{{ $p->pet_name }}</span>
                                        <span class="rounded-full border px-3 py-0.5 text-[11px] font-bold {{ $pill($p->vaccination_status === 'overdue' ? 'Overdue' : 'Due soon') }}">{{ $p->vaccination_status === 'overdue' ? 'Vaccine overdue' : 'Vaccine due soon' }}</span>
                                    </a>
                                @empty
                                    <p class="px-5 py-8 text-center text-sm text-slate-500">
                                        {{ $pets->isEmpty() ? 'Add a pet to start tracking vaccines.' : 'Nothing needs your attention right now.' }}
                                    </p>
                                @endforelse
                            </div>
                        </div>

                        <div>
                            <h2 class="text-brand-dark text-sm font-bold">Your pets</h2>
                            <div class="mt-4 flex flex-wrap gap-3">
                                @foreach ($pets as $p)
                                    <a href="{{ route('pets.index', ['pet' => $p->pet_id]) }}" class="flex items-center gap-3 border border-slate-300 bg-white py-2 pl-2 pr-5 hover:border-brand">
                                        @if ($p->photo_url)
                                            <img src="{{ $p->photo_url }}" alt="" class="size-9 rounded-md object-cover">
                                        @else
                                            <span class="flex size-9 items-center justify-center rounded-md bg-brand text-sm font-bold text-white" aria-hidden="true">{{ $p->initial }}</span>
                                        @endif
                                        <span class="text-sm font-semibold">{{ $p->pet_name }}</span>
                                    </a>
                                @endforeach
                                <a href="{{ route('pets.create') }}" class="flex items-center border border-dashed border-slate-400 px-5 py-4 text-sm text-slate-600 hover:border-brand hover:text-brand">+ Add pet</a>
                            </div>
                        </div>

                        <div>
                            <div class="flex items-end justify-between gap-4">
                                <h2 class="text-brand-dark text-sm font-bold">Contact on file</h2>
                                <a href="{{ $tabUrl('details') }}" class="text-xs font-semibold underline underline-offset-4 hover:text-slate-600">Edit</a>
                            </div>
                            <dl class="mt-4 space-y-4 border border-slate-300 bg-white p-5 text-sm">
                                <div><dt class="{{ $label }}">Email</dt><dd class="mt-1 break-all">{{ $owner->email }}</dd></div>
                                <div><dt class="{{ $label }}">Contact number</dt><dd class="mt-1">{{ $owner->contact_number }}</dd></div>
                                <div><dt class="{{ $label }}">Address</dt><dd class="mt-1">{{ $owner->address }}</dd></div>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- ====================================================================== --}}
    {{-- TRANSACTIONS                                                           --}}
    {{-- ====================================================================== --}}
    @if ($tab === 'transactions')
        <section class="border-b border-slate-300">
            <div class="mx-auto max-w-6xl px-6 py-14">
                <h2 class="text-brand-dark text-3xl font-extrabold tracking-tight">Transaction history</h2>
                <p class="mt-3 max-w-lg text-xs leading-relaxed text-slate-500">The services the clinic recorded for each completed visit, and the total. Payments are made in person at the clinic, so this is a record of your visits, not a receipt.</p>

                @if ($hasAny)
                    <form method="GET" action="{{ route('profile.show') }}" class="mt-8 grid gap-4 border border-slate-300 bg-brand-light/40 p-5 sm:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_1fr_auto] lg:items-end">
                        <input type="hidden" name="tab" value="transactions">

                        <div>
                            <label for="q" class="{{ $label }}">Search</label>
                            <input id="q" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Service or pet name" class="{{ $input }}">
                        </div>
                        <div>
                            <label for="pet" class="{{ $label }}">Pet</label>
                            <select id="pet" name="pet" class="{{ $input }}">
                                <option value="">All pets</option>
                                @foreach ($pets as $p)
                                    <option value="{{ $p->pet_id }}" @selected((string) $filters['pet'] === (string) $p->pet_id)>{{ $p->pet_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="from" class="{{ $label }}">From</label>
                            <input id="from" type="date" name="from" value="{{ $filters['from'] }}" class="{{ $input }}">
                        </div>
                        <div>
                            <label for="to" class="{{ $label }}">To</label>
                            <input id="to" type="date" name="to" value="{{ $filters['to'] }}" class="{{ $input }}">
                        </div>
                        <div class="flex items-center gap-3">
                            <button type="submit" class="{{ $primary }} px-6">Apply</button>
                            @if ($isFiltered)
                                <a href="{{ $tabUrl('transactions') }}" class="text-xs font-semibold underline underline-offset-4 hover:text-slate-600">Clear</a>
                            @endif
                        </div>
                    </form>

                    <div class="mt-6 flex flex-wrap items-baseline justify-between gap-2">
                        <p class="text-sm text-slate-500">
                            {{ $transactions->total() }} {{ \Illuminate\Support\Str::plural('visit', $transactions->total()) }}{{ $isFiltered ? ' match your filters' : '' }}
                        </p>
                        <p class="text-sm">{{ $isFiltered ? 'Total for these visits' : 'Total recorded' }}: <span class="font-extrabold tabular-nums">{{ $money($total) }}</span></p>
                    </div>

                    <div class="mt-4 space-y-3">
                        @forelse ($transactions as $t)
                            <details class="group border border-slate-300 bg-white open:border-brand">
                                <summary class="grid cursor-pointer list-none items-center gap-x-6 gap-y-1 p-5 marker:hidden hover:bg-brand-light/40 sm:grid-cols-[7.5rem_1fr_auto_auto] [&::-webkit-details-marker]:hidden">
                                    <span class="text-sm font-bold">{{ $t->transaction_date->format('M j, Y') }}</span>
                                    <span class="min-w-0">
                                        <span class="block truncate text-sm font-semibold">{{ $t->services_label ?: 'Services' }}</span>
                                        <span class="mt-0.5 block text-xs text-slate-500">{{ $t->appointment?->pet?->pet_name }}{{ $t->appointment?->purpose ? ' · ' . $t->appointment->purpose : '' }}</span>
                                    </span>
                                    <span class="text-sm font-extrabold tabular-nums sm:text-right">{{ $money($t->total_amount) }}</span>
                                    <span class="hidden size-3 rotate-45 border-b-2 border-r-2 border-brand transition-transform duration-200 group-open:-rotate-[135deg] motion-reduce:transition-none sm:block" aria-hidden="true"></span>
                                </summary>

                                <div class="border-t border-slate-200 p-5">
                                    <table class="w-full text-left text-xs">
                                        <thead>
                                            <tr class="{{ $label }} border-b border-slate-200">
                                                <th class="py-2 pr-4 font-bold">Service</th>
                                                <th class="py-2 text-right font-bold">Price</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($t->items as $item)
                                                <tr class="border-b border-slate-100">
                                                    <td class="py-2.5 pr-4 text-sm">{{ $item->service_name }}</td>
                                                    <td class="py-2.5 text-right text-sm tabular-nums">{{ $money($item->service_price) }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <th class="pt-3 pr-4 text-sm font-bold">Total</th>
                                                <td class="pt-3 text-right text-sm font-extrabold tabular-nums">{{ $money($t->total_amount) }}</td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                    <p class="mt-4 text-[11px] text-slate-500">
                                        {{ $t->code }}{{ $t->staff ? ' · Recorded by ' . $t->staff->full_name : '' }}
                                    </p>
                                </div>
                            </details>
                        @empty
                            <p class="border border-dashed border-slate-300 bg-white px-5 py-10 text-center text-sm text-slate-500">
                                No transactions match these filters. <a href="{{ $tabUrl('transactions') }}" class="font-semibold text-slate-900 underline underline-offset-4">Clear filters</a>
                            </p>
                        @endforelse
                    </div>

                    @if ($transactions->hasPages())
                        <div class="mt-6">{{ $pager($transactions) }}</div>
                    @endif
                @else
                    <p class="mt-8 border border-dashed border-slate-300 bg-white px-5 py-14 text-center text-sm text-slate-500">
                        No transactions yet. After a completed visit, the clinic records the services and the total, and they will appear here.
                    </p>
                @endif
            </div>
        </section>
    @endif

    {{-- ====================================================================== --}}
    {{-- MY EVENTS                                                              --}}
    {{-- ====================================================================== --}}
    @if ($tab === 'events')
        <section class="border-b border-slate-300">
            <div class="mx-auto max-w-6xl px-6 py-14">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h2 class="text-brand-dark text-3xl font-extrabold tracking-tight">My events</h2>
                        <p class="mt-3 max-w-xl text-xs leading-relaxed text-slate-500">Community events your pets are signed up to. You can cancel a sign-up on the event page until the event starts.</p>
                    </div>
                    <a href="{{ route('posts.index', ['type' => 'events']) }}" class="{{ $outline }}">Browse events</a>
                </div>

                @foreach ([['Upcoming', $upcomingEvents, false], ['Past', $pastEvents, true]] as [$heading, $items, $isPast])
                    <h3 class="mt-12 text-sm font-bold">{{ $heading }}</h3>

                    <div class="mt-4 space-y-4">
                        @forelse ($items as $item)
                            @php
                                $e = $item['event'];
                                $cancelled = $e->isCancelled();
                            @endphp
                            <div @class(['flex flex-wrap items-center gap-5 border border-slate-300 bg-white p-4', 'opacity-75' => $isPast])>
                                <div class="w-16 shrink-0 border border-slate-300 text-center">
                                    <div class="bg-brand py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">{{ $e->starts_at->format('M') }}</div>
                                    <div class="py-1 text-2xl font-extrabold">{{ $e->starts_at->format('j') }}</div>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <p class="font-bold">{{ $e->title }}</p>
                                    <p class="mt-1 text-sm text-slate-500">{{ $e->starts_at->format('l, F j, Y') }} &middot; {{ $e->time_label }}</p>
                                    <p class="text-sm text-slate-500">{{ $e->location }}</p>
                                    <p class="mt-2 text-xs"><span class="{{ $label }}">{{ \Illuminate\Support\Str::plural('Pet', $item['pets']->count()) }}</span> {{ $item['pets']->pluck('pet_name')->implode(', ') }}</p>
                                    @if (! empty($item['code']) && ! $cancelled && ! $isPast)
                                        <p class="mt-2 text-xs"><span class="{{ $label }}">Your ID</span> <span class="font-mono text-sm font-extrabold tracking-widest">{{ $item['code'] }}</span> <span class="text-slate-500">Show it at the event.</span></p>
                                    @endif
                                </div>

                                <div class="flex flex-col items-end gap-3">
                                    <span @class([
                                        'inline-block whitespace-nowrap border px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider',
                                        'border-red-600 bg-red-50 text-red-800' => $cancelled,
                                        'border-brand bg-brand text-white' => ! $cancelled && ! $isPast,
                                        'border-slate-400 bg-brand-light/70 text-slate-600' => ! $cancelled && $isPast,
                                    ])>{{ $cancelled ? 'Cancelled' : ($isPast ? 'Completed' : 'Registered') }}</span>

                                    @if ($e->status === 'Live')
                                        <a href="{{ route('posts.show', $e) }}" class="text-xs font-semibold underline underline-offset-4 hover:text-slate-600">{{ $isPast || $cancelled ? 'View event' : 'View or cancel' }}</a>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="border border-dashed border-slate-300 bg-white px-6 py-10 text-center">
                                <p class="font-bold">{{ $isPast ? 'No past events yet' : 'No upcoming events' }}</p>
                                @unless ($isPast)
                                    <p class="mt-1 text-sm text-slate-500">Find an event on the <a href="{{ route('posts.index', ['type' => 'events']) }}" class="font-semibold underline underline-offset-4">Posts page</a> and sign your pet up.</p>
                                @endunless
                            </div>
                        @endforelse
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ====================================================================== --}}
    {{-- EDIT DETAILS                                                           --}}
    {{-- ====================================================================== --}}
    @if ($tab === 'details')
        <section class="border-b border-slate-300">
            <div class="mx-auto grid max-w-6xl gap-12 px-6 py-14 lg:grid-cols-[16rem_1fr]">

                {{-- photo --}}
                <div>
                    <h2 class="text-brand-dark text-sm font-bold">Profile photo</h2>

                    @if ($owner->photo_url)
                        <img src="{{ $owner->photo_url }}" alt="Your profile photo" class="mt-4 aspect-square w-full border border-slate-300 object-cover">
                    @else
                        <x-image-placeholder class="mt-4 aspect-square" />
                    @endif

                    {{-- Picking a file submits the form right away --}}
                    <form method="POST" action="{{ route('profile.photo') }}" enctype="multipart/form-data">
                        @csrf
                        <label class="mt-3 block w-full cursor-pointer border border-slate-300 bg-white py-1.5 text-center text-[11px] font-semibold hover:bg-brand-light/40">
                            {{ $owner->photo_url ? 'Change photo' : '+ Add photo' }}
                            <input type="file" name="photo" accept="image/png,image/jpeg,image/webp" class="hidden" onchange="this.form.submit()">
                        </label>
                    </form>
                    @error('photo', 'photo')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                    <p class="mt-2 text-[11px] text-slate-500">JPG, PNG or WebP, up to 2 MB.</p>

                    @if ($owner->photo_url)
                        <form method="POST" action="{{ route('profile.photo.destroy') }}" class="mt-3">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-semibold text-slate-600 underline underline-offset-4 hover:text-red-700">Remove photo</button>
                        </form>
                    @endif
                </div>

                {{-- details form --}}
                <div>
                    <h2 class="text-brand-dark text-3xl font-extrabold tracking-tight">Edit details</h2>
                    <p class="mt-3 max-w-md text-xs leading-relaxed text-slate-500">The clinic uses these to contact you about appointments and vaccine reminders.</p>

                    <form method="POST" action="{{ route('profile.update') }}" class="mt-8 max-w-2xl" novalidate>
                        @csrf
                        @method('PUT')

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="full_name" class="{{ $label }}">Full name</label>
                                <input id="full_name" name="full_name" type="text" value="{{ old('full_name', $owner->full_name) }}" autocomplete="name" required class="{{ $input }}">
                                @error('full_name', 'details')<p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label for="email" class="{{ $label }}">Email</label>
                                <input id="email" name="email" type="email" value="{{ old('email', $owner->email) }}" data-original="{{ $owner->email }}" autocomplete="email" required class="{{ $input }}">
                                @error('email', 'details')<p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label for="contact_number" class="{{ $label }}">Contact number</label>
                                <input id="contact_number" name="contact_number" type="tel" value="{{ old('contact_number', $owner->contact_number) }}" autocomplete="tel" required class="{{ $input }}">
                                @error('contact_number', 'details')<p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label for="address" class="{{ $label }}">Address</label>
                                <input id="address" name="address" type="text" value="{{ old('address', $owner->address) }}" autocomplete="street-address" required class="{{ $input }}">
                                @error('address', 'details')<p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        {{-- Only shown when the email is being changed --}}
                        <div id="confirm-box" @class(['mt-5 border border-slate-300 bg-brand-light/40 p-4', 'hidden' => ! $errors->details->has('current_password')])>
                            <label for="current_password" class="{{ $label }}">Confirm with your password</label>
                            <p class="mt-1 text-xs text-slate-500">You are changing the email you sign in with, so we need your password to be sure it's you.</p>
                            <input id="current_password" name="current_password" type="password" autocomplete="current-password" class="{{ $input }} max-w-sm">
                            @error('current_password', 'details')<p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div class="mt-8 flex flex-wrap items-center gap-4">
                            <button type="submit" class="{{ $primary }}">Save changes</button>
                            <a href="{{ $tabUrl('overview') }}" class="text-xs font-semibold underline underline-offset-4 hover:text-slate-600">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </section>

        <script>
            (() => {
                const email = document.getElementById('email');
                const box = document.getElementById('confirm-box');
                email.addEventListener('input', () => {
                    box.classList.toggle('hidden', email.value.trim().toLowerCase() === email.dataset.original.toLowerCase());
                });
            })();
        </script>
    @endif

    {{-- ====================================================================== --}}
    {{-- PASSWORD                                                               --}}
    {{-- ====================================================================== --}}
    @if ($tab === 'security')
        <section class="border-b border-slate-300">
            <div class="mx-auto max-w-6xl px-6 py-14">
                <h2 class="text-brand-dark text-3xl font-extrabold tracking-tight">Change password</h2>
                <p class="mt-3 max-w-md text-xs leading-relaxed text-slate-500">Use at least 8 characters. You stay signed in on this device after changing it.</p>

                <form method="POST" action="{{ route('profile.password') }}" class="mt-8 max-w-md space-y-5" novalidate>
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="current_password" class="{{ $label }}">Current password</label>
                        <input id="current_password" name="current_password" type="password" autocomplete="current-password" required class="{{ $input }}">
                        @error('current_password', 'password')<p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="password" class="{{ $label }}">New password</label>
                        <input id="password" name="password" type="password" autocomplete="new-password" required class="{{ $input }}">
                        @error('password', 'password')<p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="{{ $label }}">Confirm new password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required class="{{ $input }}">
                    </div>

                    <div class="flex flex-wrap items-center gap-4 pt-3">
                        <button type="submit" class="{{ $primary }}">Change password</button>
                        <a href="{{ $tabUrl('overview') }}" class="text-xs font-semibold underline underline-offset-4 hover:text-slate-600">Cancel</a>
                    </div>
                </form>
            </div>
        </section>
    @endif

</x-layouts.app>
