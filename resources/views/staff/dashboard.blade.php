@php
    $icon = 'size-5 fill-none stroke-current stroke-[1.75]';

    $quickActions = [
        ['label' => 'Book Walk-In / New Appointment', 'hint' => "Add to today's schedule", 'icon' => 'calendar', 'dark' => true, 'href' => route('staff.appointments')],
        ['label' => 'Log Vaccination', 'hint' => "Update a pet's shot record", 'icon' => 'syringe', 'dark' => false, 'href' => route('staff.patients', ['view' => 'log', 'tab' => 'vaccine'])],
        ['label' => 'Create Patient Record', 'hint' => 'Register a new pet and owner', 'icon' => 'file-plus', 'dark' => false, 'href' => route('staff.patients', ['create' => 1])],
        ['label' => 'Post Advisory', 'hint' => 'Publish to the public site', 'icon' => 'megaphone', 'dark' => false, 'note' => 'Veterinarian only', 'href' => \App\Models\Post::canManage(auth('staff')->user()) ? route('staff.posts', ['view' => 'builder']) : null],
    ];

    $icons = [
        'calendar' => '<path d="M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/>',
        'syringe' => '<path d="m18 2 4 4M17 7l3-3M19 9l-8.7 8.7a2 2 0 0 1-2.8 0L6.3 16.5a2 2 0 0 1 0-2.8L15 5M7 17l-4 4M9 11l4 4M11 9l4 4"/>',
        'file-plus' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M12 18v-6M9 15h6"/>',
        'megaphone' => '<path d="M3 11v2a1 1 0 0 0 1 1h2l5 4V6L6 10H4a1 1 0 0 0-1 1zM15.5 8.5a5 5 0 0 1 0 7M18.5 6a9 9 0 0 1 0 12"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M12 8v4M12 16h.01"/>',
    ];

    $statusStyle = [
        'Confirmed' => 'bg-brand-light/70 text-slate-700',
        'Completed' => 'bg-brand text-white',
        'Cancelled' => 'bg-white text-slate-500 border border-slate-300',
    ];
@endphp

<x-layouts.staff title="Dashboard">

    {{-- ============ Greeting + today + vaccination alert ============ --}}
    <section class="mx-auto max-w-6xl px-6 pb-16 pt-14">
        <div class="flex flex-wrap items-end justify-between gap-6">
            <div>
                <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-accent">
                    <span class="inline-block size-2 border border-slate-500"></span>Staff dashboard
                </p>
                <h1 class="text-brand-dark mt-5 text-5xl font-extrabold tracking-tight">{{ $greeting }}, {{ $staff->full_name }}</h1>
                <p class="mt-2 text-slate-500">{{ $dateLabel }}</p>
            </div>

            <div class="flex items-center gap-3 border border-slate-200 px-4 py-3 text-sm">
                <svg viewBox="0 0 24 24" class="{{ $icon }} text-slate-500" aria-hidden="true">{!! $icons['clock'] !!}</svg>
                <span class="font-semibold">{{ $clinicOpen ? 'Clinic open' : 'Clinic closed' }}</span>
                <span class="text-slate-500">{{ $clinicHours }}</span>
            </div>
        </div>

        <div class="mt-10 grid gap-6 lg:grid-cols-[1.55fr_1fr]">

            {{-- Today's appointments --}}
            <div class="border border-slate-300 p-6 sm:p-8">
                <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-accent">
                    <span class="inline-block size-2 border border-slate-500"></span>Today
                </p>
                <h2 class="text-brand-dark mt-3 text-2xl font-bold tracking-tight">Today's appointments</h2>

                <p class="mt-6 flex items-end gap-3">
                    <span class="text-7xl font-extrabold leading-none tracking-tight">{{ $total }}</span>
                    <span class="pb-1 text-slate-500">{{ $total === 1 ? 'appointment' : 'appointments' }} scheduled</span>
                </p>

                <div class="mt-6 flex h-3 w-full gap-0.5 overflow-hidden bg-brand-light/70" role="img"
                    aria-label="{{ $confirmed }} confirmed, {{ $completed }} completed">
                    @if ($confirmed > 0)
                        <div class="bg-slate-400" style="flex-grow: {{ $confirmed }}"></div>
                    @endif
                    @if ($completed > 0)
                        <div class="bg-brand" style="flex-grow: {{ $completed }}"></div>
                    @endif
                </div>

                <dl class="mt-6 grid grid-cols-2 divide-x divide-slate-200 border-t border-slate-200 pt-5">
                    <div class="pr-4">
                        <dt class="flex items-center gap-2 text-sm text-slate-500">
                            <span class="inline-block size-2.5 bg-slate-400"></span>Confirmed
                        </dt>
                        <dd class="mt-2 text-3xl font-bold">{{ $confirmed }}</dd>
                    </div>
                    <div class="pl-6">
                        <dt class="flex items-center gap-2 text-sm text-slate-500">
                            <span class="inline-block size-2.5 bg-brand"></span>Completed
                        </dt>
                        <dd class="mt-2 text-3xl font-bold">{{ $completed }}</dd>
                    </div>
                </dl>

                <div class="mt-6 flex items-center gap-3 bg-brand-light/70 px-4 py-3 text-sm text-slate-600">
                    <svg viewBox="0 0 24 24" class="{{ $icon }} shrink-0 text-slate-500" aria-hidden="true">{!! $icons['clock'] !!}</svg>
                    @if ($next)
                        <p>
                            Next up at <strong class="text-slate-900">{{ $next->time_label }}</strong>:
                            {{ $next->pet_name }} ({{ $next->breed ?: $next->species }}), {{ $next->purpose }}
                        </p>
                    @elseif ($total === 0)
                        <p>No appointments scheduled today.</p>
                    @else
                        <p>No more upcoming appointments today.</p>
                    @endif
                </div>
            </div>

            {{-- Vaccination alert --}}
            <div class="flex flex-col border-2 border-brand p-6 sm:p-8">
                <p class="flex items-center gap-3 text-sm font-bold uppercase tracking-wide">
                    <svg viewBox="0 0 24 24" class="{{ $icon }}" aria-hidden="true">{!! $icons['shield'] !!}</svg>
                    Vaccination alert
                </p>

                @if (! $vaccination['hasData'])
                    <div class="mt-6 flex flex-1 flex-col justify-center border border-dashed border-slate-300 bg-brand-light/40 p-6">
                        <p class="font-bold">No vaccination data yet</p>
                        <p class="mt-2 text-sm leading-relaxed text-slate-500">
                            Log a vaccination for a patient. Pets with due or overdue boosters will be flagged here.
                        </p>
                    </div>
                @elseif ($vaccination['overdue'] + $vaccination['due'] === 0)
                    <div class="mt-6 flex flex-1 flex-col justify-center border border-dashed border-slate-300 bg-brand-light/40 p-6">
                        <p class="font-bold">All vaccinations are up to date</p>
                        <p class="mt-2 text-sm leading-relaxed text-slate-500">No pet is overdue or due within {{ \App\Models\Vaccination::DUE_WINDOW_DAYS }} days.</p>
                    </div>
                @else
                    <dl class="mt-6 grid grid-cols-2 divide-x divide-slate-200 border border-slate-200">
                        <div class="p-4">
                            <dt class="text-xs text-slate-500">Overdue</dt>
                            <dd class="mt-1 text-4xl font-extrabold">{{ $vaccination['overdue'] }}</dd>
                        </div>
                        <div class="p-4">
                            <dt class="text-xs text-slate-500">Due within {{ \App\Models\Vaccination::DUE_WINDOW_DAYS }} days</dt>
                            <dd class="mt-1 text-4xl font-extrabold">{{ $vaccination['due'] }}</dd>
                        </div>
                    </dl>

                    <ul class="mt-4 divide-y divide-slate-200 text-sm">
                        @foreach ($vaccination['pets'] as $row)
                            <li class="flex items-center justify-between gap-3 py-3">
                                <a href="{{ route('staff.patients', ['patient' => $row['id']]) }}" class="min-w-0 hover:underline">
                                    <span class="block truncate font-semibold">{{ $row['pet'] }}</span>
                                    <span class="block truncate text-xs text-slate-500">{{ $row['vaccine'] }} · {{ $row['owner'] }}</span>
                                </a>
                                <span @class([
                                    'shrink-0 rounded-md px-2 py-1 text-[10px] font-bold uppercase tracking-wider',
                                    'bg-brand text-white' => $row['status'] === 'overdue',
                                    'border border-brand' => $row['status'] !== 'overdue',
                                ])>{{ $row['label'] }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <a href="{{ route('staff.patients', ['view' => 'flags']) }}"
                        class="mt-auto pt-5 text-sm font-semibold underline underline-offset-4 hover:text-slate-600">Review flagged pets</a>
                @endif
            </div>
        </div>
    </section>

    {{-- ============ Quick actions ============ --}}
    <section class="border-y border-slate-200 bg-brand-light/40">
        <div class="mx-auto max-w-6xl px-6 py-14">
            <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-accent">
                <span class="inline-block size-2 border border-slate-500"></span>Shortcuts
            </p>
            <h2 class="text-brand-dark mt-4 text-3xl font-extrabold tracking-tight">Quick actions</h2>

            <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($quickActions as $action)
                    @php $tag = $action['href'] ? 'a' : 'div'; @endphp
                    <{{ $tag }} @if ($action['href']) href="{{ $action['href'] }}" @else aria-disabled="true" @endif
                        @class([
                            'flex flex-col items-center px-6 py-10 text-center',
                            'cursor-not-allowed' => ! $action['href'],
                            'bg-brand text-white' => $action['dark'],
                            'hover:bg-brand-dark' => $action['dark'] && $action['href'],
                            'border border-slate-300 bg-white' => ! $action['dark'],
                            'hover:border-brand' => ! $action['dark'] && $action['href'],
                        ])>
                        <span @class([
                            'flex size-14 items-center justify-center rounded-full',
                            'bg-brand-dark' => $action['dark'],
                            'bg-brand-light/70' => ! $action['dark'],
                        ])>
                            <svg viewBox="0 0 24 24" class="{{ $icon }}" aria-hidden="true">{!! $icons[$action['icon']] !!}</svg>
                        </span>
                        <p class="mt-5 font-semibold">{{ $action['label'] }}</p>
                        <p @class(['mt-2 text-sm', 'text-slate-300' => $action['dark'], 'text-slate-500' => ! $action['dark']])>{{ $action['hint'] }}</p>
                        @unless ($action['href'])
                            <p class="mt-4 text-[10px] font-bold uppercase tracking-wider opacity-60">{{ $action['note'] ?? 'Coming soon' }}</p>
                        @endunless
                    </{{ $tag }}>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============ Recent activity (bookings + visits and vaccinations logged by staff) ============ --}}
    <section class="mx-auto max-w-6xl px-6 py-14" id="activity">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-accent">
                    <span class="inline-block size-2 border border-slate-500"></span>Latest updates
                </p>
                <h2 class="text-brand-dark mt-4 text-3xl font-extrabold tracking-tight">Recent activity</h2>
            </div>

            <div class="flex gap-2 text-sm" role="tablist">
                @foreach (['all' => 'All', 'booking' => 'Bookings', 'record' => 'Record updates'] as $key => $label)
                    <button type="button" role="tab" data-filter="{{ $key }}"
                        @class([
                            'rounded-md border px-4 py-2',
                            'border-brand bg-brand text-white' => $key === 'all',
                            'border-slate-200 text-slate-500 hover:text-brand' => $key !== 'all',
                        ])>{{ $label }}</button>
                @endforeach
            </div>
        </div>

        <div class="mt-8 border border-slate-200">
            <ul class="divide-y divide-slate-200">
                @foreach ($recent as $item)
                    <li data-type="{{ $item['type'] }}" class="flex flex-wrap items-center gap-4 px-6 py-5">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-light/70">
                            <svg viewBox="0 0 24 24" class="{{ $icon }}" aria-hidden="true">{!! $icons[$item['icon']] !!}</svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">{{ $item['title'] }}</p>
                            <p class="mt-0.5 text-sm text-slate-500">{{ $item['subtitle'] }}</p>
                        </div>
                        <span class="rounded-md px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider {{ $statusStyle[$item['badge']] ?? 'border border-slate-300 bg-white text-slate-600' }}">{{ $item['badge'] }}</span>
                        <span class="w-28 text-right text-sm text-slate-500">{{ $item['at']->diffForHumans() }}</span>
                    </li>
                @endforeach
            </ul>

            <div id="activity-empty" @class(['px-6 py-14 text-center', 'hidden' => $recent->isNotEmpty()])>
                <p class="font-bold" data-empty-title>No recent activity yet</p>
                <p class="mt-1 text-sm text-slate-500">Bookings, visits and vaccinations will show up here.</p>
            </div>

            <div class="flex items-center justify-between border-t border-slate-200 bg-brand-light/40 px-6 py-4 text-sm text-slate-500">
                <p>Showing {{ $recent->count() }} of {{ $recentTotal }} {{ $recentTotal === 1 ? 'update' : 'updates' }}</p>
            </div>
        </div>
    </section>

    {{-- Recent activity filter tabs --}}
    <script>
        (function () {
            const root = document.getElementById('activity');
            const tabs = root.querySelectorAll('[data-filter]');
            const rows = root.querySelectorAll('li[data-type]');
            const empty = document.getElementById('activity-empty');
            const emptyTitle = empty.querySelector('[data-empty-title]');
            const titles = {
                all: 'No recent activity yet',
                booking: 'No bookings yet',
                record: 'No record updates yet',
            };
            const active = ['border-brand', 'bg-brand', 'text-white'];
            const idle = ['border-slate-200', 'text-slate-500', 'hover:text-brand'];

            tabs.forEach(tab => tab.addEventListener('click', () => {
                const filter = tab.dataset.filter;
                let visible = 0;

                tabs.forEach(t => {
                    const on = t === tab;
                    t.classList.remove(...active, ...idle);
                    t.classList.add(...(on ? active : idle));
                    t.setAttribute('aria-selected', on);
                });

                rows.forEach(row => {
                    const show = filter === 'all' || row.dataset.type === filter;
                    row.classList.toggle('hidden', !show);
                    if (show) visible++;
                });

                empty.classList.toggle('hidden', visible > 0);
                emptyTitle.textContent = titles[filter];
            }));
        })();
    </script>
</x-layouts.staff>
