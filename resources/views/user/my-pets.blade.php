@php
    /*
     * Appointments, consultations and vaccines all come from the database now (consultations and vaccinations
     * are logged by staff on the Patients page). Row shapes (keys) are what the markup below reads:
     *   $upcoming:         month, day, title, time, staff, status, note
     *   $pastAppointments: [date, purpose, staff, status]
     *   $consultations:    month, year, vet, diagnosis, treatment, notes
     *   $vaccines:         name, tags[], given, wt, maker, product, lot, exp, vet, lic, due, status
     */
    $upcoming = [];
    $pastAppointments = [];

    // Real appointments for the selected pet (sorted soonest first / most recent first)
    if ($selected) {
        $today = now()->toDateString();

        $upcoming = $selected->appointments()
            ->where('status', 'Confirmed')
            ->whereDate('appointment_date', '>=', $today)
            ->orderBy('appointment_date')->orderBy('appointment_time')
            ->get()
            ->filter(fn ($a) => $a->starts_at->isFuture())
            ->map(fn ($a) => [
                'month' => $a->starts_at->format('M'),
                'day' => $a->starts_at->format('j'),
                'title' => $a->purpose,
                'time' => $a->time_label,
                'staff' => 'Vet assigned at visit',
                'status' => $a->status,
                'note' => 'Please arrive 10 minutes early',
            ])->all();

        $pastAppointments = $selected->appointments()
            ->orderByDesc('appointment_date')->orderByDesc('appointment_time')
            ->get()
            ->reject(fn ($a) => $a->status === 'Confirmed' && $a->starts_at->isFuture())
            ->map(fn ($a) => [$a->starts_at->format('M j, Y'), $a->purpose, '—', $a->status])
            ->all();
    }
    $consultations = [];
    $vaccines = [];
    $consultationPages = $vaccinePages = null;

    // 4 entries per page for the two lists below. Page links keep the selected pet and jump back to the right section.
    $paged = function ($query, string $pageName, string $anchor) {
        $page = $query->paginate(4, ['*'], $pageName)->withQueryString()->fragment($anchor);

        if ($page->isEmpty() && $page->currentPage() > 1) {
            $page = $query->paginate(4, ['*'], $pageName, $page->lastPage())->withQueryString()->fragment($anchor);
        }

        return $page;
    };

    // Previous 1 2 3 … Next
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

    if ($selected) {
        // Visit history written by staff, newest first
        $consultationPages = $paged($selected->consultations()->with('staff'), 'consultations_page', 'consultations');
        $consultations = $consultationPages->getCollection()->map(fn ($c) => [
            'month' => $c->visit_date->format('M j'),
            'year' => $c->visit_date->format('Y'),
            'vet' => $c->staff?->full_name ?? 'Veterinarian',
            'diagnosis' => $c->diagnosis,
            'treatment' => $c->treatment ?: '—',
            'notes' => $c->notes ?: '—',
        ])->all();

        // Vaccine card. Status comes from the next due date; only the newest dose of each vaccine is "live".
        $selected->load('vaccinations.staff');
        $liveDoses = $selected->currentVaccinations()->pluck('vaccination_id')->all();

        $vaccinePages = $paged($selected->vaccinations()->with('staff'), 'vaccines_page', 'vaccines');
        $vaccines = $vaccinePages->getCollection()->map(fn ($v) => [
            'name' => $v->vaccine_name,
            'tags' => [],
            'given' => $v->date_administered->format('M j, Y'),
            'wt' => $v->weight ?? '—',
            'maker' => $v->manufacturer ?: '—',
            'product' => $v->brand ?: '',
            'lot' => $v->lot_number ?: '—',
            'exp' => $v->lot_expiry ? 'Exp. ' . $v->lot_expiry->format('M Y') : '',
            'vet' => $v->staff?->full_name ?? '—',
            'lic' => '',
            'due' => $v->next_due_date?->format('M j, Y') ?? '—',
            'status' => in_array($v->vaccination_id, $liveDoses) ? $v->status_label : 'Earlier dose',
        ])->all();
    }

    // Colours follow the legend under the vaccine table: green up to date, yellow due soon, red overdue.
    $pill = fn (string $status) => match (true) {
        $status === 'Confirmed' => 'bg-brand text-white border-brand',
        $status === 'Up to date' => 'bg-green-50 text-green-800 border-green-600',
        str_starts_with($status, 'Due') => 'bg-yellow-50 text-yellow-800 border-yellow-500',
        str_starts_with($status, 'Overdue') => 'bg-red-50 text-red-800 border-red-600',
        $status === 'Earlier dose' => 'bg-white text-slate-400 border-slate-300',
        default => 'bg-white text-slate-900 border-brand',
    };

    $label = 'text-[10px] font-bold uppercase tracking-wider text-slate-500';
@endphp

<x-layouts.app title="My Pets">

    {{-- ============ PET SWITCHER ============ --}}
    <section class="border-b border-slate-300 bg-brand-light/70 bg-gradient-to-b from-brand-light via-white to-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-4 px-6 py-4">
            <span class="{{ $label }} mr-2">Your pets</span>

            @foreach ($pets as $pet)
                <a href="{{ route('pets.index', ['pet' => $pet->pet_id]) }}"
                   @class([
                       'flex items-center gap-3 bg-white px-3 py-2 pr-6',
                       'border-2 border-brand' => $selected && $selected->pet_id === $pet->pet_id,
                       'border border-slate-300 hover:border-brand' => ! $selected || $selected->pet_id !== $pet->pet_id,
                   ])>
                    <span class="flex size-9 items-center justify-center rounded-md bg-brand text-sm font-bold text-white">{{ $pet->initial }}</span>
                    <span class="text-sm font-semibold">{{ $pet->pet_name }}</span>
                </a>
            @endforeach

            <a href="{{ route('pets.create') }}" class="flex items-center gap-2 border border-dashed border-slate-400 px-6 py-3 text-sm text-slate-600 hover:border-brand hover:text-brand">
                + Add pet
            </a>
        </div>
    </section>

    @if (! $selected)
        {{-- ============ EMPTY STATE ============ --}}
        <section class="border-b border-slate-300">
            <div class="mx-auto max-w-2xl px-6 py-24 text-center">
                <p class="{{ $label }}">No pets yet</p>
                <h1 class="text-brand-dark mt-2 text-3xl font-extrabold tracking-tight">Welcome, {{ auth()->user()->full_name }}!</h1>
                <p class="mt-4 text-sm leading-relaxed text-slate-500">You haven't registered a pet yet. Add your first one to see their appointments, consultations and vaccine records here.</p>
                <a href="{{ route('pets.create') }}" class="mt-8 inline-block rounded-md bg-brand px-8 py-4 text-xs font-bold uppercase tracking-wider text-white hover:bg-brand-dark">Add your first pet</a>
            </div>
        </section>
    @else

        {{-- ============ PET HEADER ============ --}}
        <section class="border-b border-slate-300">
            <div class="mx-auto grid max-w-6xl items-center gap-10 px-6 py-14 lg:grid-cols-[auto_1fr_auto]">
                <div class="w-full lg:w-60">
                    @if ($selected->photo_url)
                        <img src="{{ $selected->photo_url }}" alt="Photo of {{ $selected->pet_name }}" class="aspect-square w-full border border-slate-300 object-cover">
                    @else
                        <x-image-placeholder class="aspect-square" />
                    @endif

                    {{-- Picking a file submits the form right away --}}
                    <form method="POST" action="{{ route('pets.photo', $selected->pet_id) }}" enctype="multipart/form-data">
                        @csrf
                        <label class="mt-3 block w-full cursor-pointer border border-slate-300 bg-white py-1.5 text-center text-[11px] font-semibold hover:bg-brand-light/40">
                            {{ $selected->photo_url ? 'Change photo' : '+ Add photo' }}
                            <input type="file" name="photo" accept="image/png,image/jpeg,image/webp" class="hidden" onchange="this.form.submit()">
                        </label>
                    </form>
                    @error('photo')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <h1 class="text-brand-dark text-5xl font-extrabold tracking-tight">{{ $selected->pet_name }}</h1>
                    <p class="mt-3 border-b border-slate-200 pb-4 text-sm text-slate-500">
                        {{ $selected->breed ? $selected->breed . ' · ' : '' }}{{ $selected->species }} · Registered at {{ config('clinic.name') }}
                    </p>

                    <dl class="mt-5 flex flex-wrap gap-x-12 gap-y-4">
                        <div>
                            <dt class="{{ $label }}">Age</dt>
                            <dd class="mt-1 text-sm font-semibold">{{ $selected->age }}</dd>
                        </div>
                        <div>
                            <dt class="{{ $label }}">Gender</dt>
                            <dd class="mt-1 text-sm font-semibold">{{ $selected->gender }}</dd>
                        </div>
                        <div>
                            <dt class="{{ $label }}">Weight</dt>
                            <dd class="mt-1 text-sm font-semibold">{{ $selected->weight !== null ? $selected->weight . ' kg' : '—' }}</dd>
                        </div>
                        <div>
                            <dt class="{{ $label }}">Size</dt>
                            <dd class="mt-1 text-sm font-semibold">{{ $selected->size ?? '—' }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="flex w-full flex-col gap-3 lg:w-64">
                    <a href="{{ route('services') }}" class="flex items-center justify-center rounded-md bg-accent px-6 py-3 text-[11px] font-bold uppercase tracking-wider text-white hover:bg-accent-dark">Book new appointment</a>
                    <a href="#" class="flex items-center justify-center rounded-md border border-brand px-6 py-3 text-[11px] font-bold uppercase tracking-wider hover:bg-brand-light/40">Edit profile</a>
                    <a href="#" class="flex items-center justify-center rounded-md border border-brand px-6 py-3 text-[11px] font-bold uppercase tracking-wider hover:bg-brand-light/40">View digital health card</a>
                </div>
            </div>
        </section>

        {{-- ============ APPOINTMENTS + SUGGESTIONS ============ --}}
        <section class="border-b border-slate-300">
            <div class="mx-auto grid max-w-6xl gap-10 px-6 py-14 lg:grid-cols-2">

                <div>
                    <h2 class="text-brand-dark text-sm font-bold">Upcoming</h2>
                    <div class="mt-4 space-y-4">
                        @forelse ($upcoming as $a)
                            <div class="flex items-center gap-5 border border-slate-300 bg-white p-4">
                                <div class="w-16 shrink-0 border border-slate-300 text-center">
                                    <div class="bg-brand py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">{{ $a['month'] }}</div>
                                    <div class="py-1 text-2xl font-extrabold">{{ $a['day'] }}</div>
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm font-semibold">{{ $a['title'] }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $a['time'] }} &middot; {{ $a['staff'] }}</p>
                                    @if ($a['note'])
                                        <p class="mt-1 text-xs text-slate-500">✓ {{ $a['note'] }}</p>
                                    @endif
                                </div>
                                <span class="rounded-full border px-4 py-1 text-[11px] font-bold {{ $pill($a['status']) }}">{{ $a['status'] }}</span>
                            </div>
                        @empty
                            <p class="border border-dashed border-slate-300 bg-white px-5 py-8 text-center text-sm text-slate-500">No upcoming appointments.</p>
                        @endforelse
                    </div>

                    <h2 class="text-brand-dark mt-10 text-sm font-bold">Past appointments</h2>
                    <div class="mt-4 overflow-x-auto border border-slate-300 bg-white">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="{{ $label }} border-b border-slate-300">
                                    <th class="px-4 py-3 font-bold">Date</th>
                                    <th class="px-4 py-3 font-bold">Purpose</th>
                                    <th class="px-4 py-3 font-bold">Staff</th>
                                    <th class="px-4 py-3 font-bold">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($pastAppointments as [$date, $purpose, $staff, $status])
                                    <tr class="border-b border-slate-200 last:border-0">
                                        <td class="px-4 py-4">{{ $date }}</td>
                                        <td class="px-4 py-4">{{ $purpose }}</td>
                                        <td class="px-4 py-4">{{ $staff }}</td>
                                        <td class="px-4 py-4"><span class="rounded-full border border-brand px-3 py-0.5 text-[11px] font-semibold">{{ $status }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-slate-500">No past appointments yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>
                    <h2 class="text-brand-dark text-sm font-bold">Suggestions for {{ $selected->pet_name }}</h2>
                    <p class="mt-4 border border-dashed border-slate-300 bg-white px-5 py-8 text-center text-sm text-slate-500">No suggestions yet. They'll appear here once {{ $selected->pet_name }} has appointments or vaccine records.</p>
                </div>
            </div>
        </section>

        {{-- ============ MEDICAL VISIT HISTORY ============ --}}
        <section id="consultations" class="border-b border-slate-300 bg-brand-light/40">
            <div class="mx-auto max-w-6xl px-6 py-16">
                <p class="{{ $label }}">Medical visit history</p>
                <h2 class="text-brand-dark mt-2 text-3xl font-extrabold tracking-tight">Past consultations</h2>
                <p class="mt-3 max-w-md text-xs leading-relaxed text-slate-500">Records written by your veterinarian after each visit. You can read them but not edit them.</p>

                <div class="mt-8 space-y-4">
                    @forelse ($consultations as $c)
                        <div class="grid border border-slate-300 bg-white md:grid-cols-[10rem_1fr]">
                            <div class="border-b border-slate-300 p-5 md:border-r md:border-b-0">
                                <p class="text-xl font-extrabold">{{ $c['month'] }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $c['year'] }}</p>
                                <p class="mt-3 text-xs text-slate-500">{{ $c['vet'] }}</p>
                            </div>
                            <div class="p-5">
                                <div class="grid gap-5 sm:grid-cols-2">
                                    <div>
                                        <p class="{{ $label }}">Diagnosis</p>
                                        <p class="mt-1.5 text-sm">{{ $c['diagnosis'] }}</p>
                                    </div>
                                    <div>
                                        <p class="{{ $label }}">Treatment administered</p>
                                        <p class="mt-1.5 text-sm">{{ $c['treatment'] }}</p>
                                    </div>
                                </div>
                                <p class="{{ $label }} mt-5">Veterinarian notes</p>
                                <p class="mt-1.5 border-l-2 border-brand bg-brand-light/40 px-4 py-3 text-xs leading-relaxed text-slate-600">{{ $c['notes'] }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="border border-dashed border-slate-300 bg-white px-5 py-10 text-center text-sm text-slate-500">No consultation records yet. They'll appear here after {{ $selected->pet_name }}'s first visit.</p>
                    @endforelse
                </div>

                @if ($consultationPages && $consultationPages->hasPages())
                    <div class="mt-6">{{ $pager($consultationPages) }}</div>
                @endif
            </div>
        </section>

        {{-- ============ VACCINE STATUS TRACKER ============ --}}
        <section id="vaccines" class="border-b border-slate-300">
            <div class="mx-auto max-w-6xl px-6 py-16">
                <p class="{{ $label }}">Vaccination record</p>
                <div class="mt-2 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h2 class="text-brand-dark text-3xl font-extrabold tracking-tight">Vaccine Status Tracker</h2>
                        <p class="mt-3 text-xs text-slate-500">Status updates automatically from each vaccine's next due date.</p>
                    </div>
                    <button type="button" class="rounded-md border border-brand px-6 py-2.5 text-[11px] font-bold uppercase tracking-wider hover:bg-brand-light/40">Print card</button>
                </div>

                <div class="mt-8 overflow-x-auto border border-slate-300 bg-white">
                    <table class="w-full min-w-[56rem] text-left text-xs">
                        <thead class="border-b border-slate-300 bg-brand-light/40">
                            <tr class="{{ $label }}">
                                <th class="px-4 py-4 font-bold">Against</th>
                                <th class="px-4 py-4 font-bold">Date given</th>
                                <th class="px-4 py-4 font-bold">Wt. (kg)</th>
                                <th class="px-4 py-4 font-bold">Manufacturer / product</th>
                                <th class="px-4 py-4 font-bold">Lot no. / exp.</th>
                                <th class="px-4 py-4 font-bold">Veterinarian (Lic. / PTR)</th>
                                <th class="px-4 py-4 font-bold">Next due</th>
                                <th class="px-4 py-4 font-bold">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($vaccines as $v)
                                <tr class="border-b border-slate-200 align-top last:border-0">
                                    <td class="px-4 py-5">
                                        <p class="font-bold">{{ $v['name'] }}</p>
                                        <div class="mt-3 flex flex-wrap gap-1.5">
                                            @foreach ($v['tags'] as $tag)
                                                <span class="border border-slate-300 bg-brand-light/40 px-2 py-0.5 text-[10px]">{{ $tag }}</span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-4 py-5">{{ $v['given'] }}</td>
                                    <td class="px-4 py-5">{{ $v['wt'] }}</td>
                                    <td class="px-4 py-5"><p class="font-bold">{{ $v['maker'] }}</p><p class="mt-1 text-slate-500">{{ $v['product'] }}</p></td>
                                    <td class="px-4 py-5"><p class="font-bold">{{ $v['lot'] }}</p><p class="mt-1 text-slate-500">{{ $v['exp'] }}</p></td>
                                    <td class="px-4 py-5"><p class="font-bold">{{ $v['vet'] }}</p><p class="mt-1 text-slate-500">{{ $v['lic'] }}</p></td>
                                    <td class="px-4 py-5">{{ $v['due'] }}</td>
                                    <td class="px-4 py-5"><span class="inline-block whitespace-nowrap rounded-full border px-3 py-1 text-[11px] font-bold {{ $pill($v['status']) }}">{{ $v['status'] }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="px-4 py-10 text-center text-sm text-slate-500">No vaccination records yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>

                    @if ($vaccinePages && $vaccinePages->hasPages())
                        <div class="border-t border-slate-300 bg-white px-4 py-4">{{ $pager($vaccinePages) }}</div>
                    @endif

                    <div class="border-t border-slate-300 bg-brand-light/40 px-4 py-4 text-[11px] text-slate-500">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="flex flex-wrap items-center gap-x-5">
                                <span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-green-600"></span>Up to date</span>
                                <span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-yellow-500"></span>Due within 14 days</span>
                                <span class="flex items-center gap-1.5"><span class="size-2 rounded-full bg-red-600"></span>Overdue after the next due date passes</span>
                            </p>
                        </div>
                        <p class="mt-3">CDV Distemper · CAV-2 Hepatitis (adenovirus) · CPiV Parainfluenza · CPV Parvovirus · L Leptospirosis · CCoV Canine coronavirus · KC Kennel cough. Entries are signed by the vet and cannot be edited by owners.</p>
                    </div>
                </div>
            </div>
        </section>
    @endif

</x-layouts.app>
