@php
    $inputClass = 'mt-1.5 w-full rounded-sm border border-slate-300 bg-white px-3 py-2.5 text-sm placeholder:text-slate-400 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 disabled:bg-slate-100 disabled:text-slate-400';
    $labelClass = 'block text-[11px] font-bold uppercase tracking-wider text-slate-500';
    $icon = 'size-5 fill-none stroke-current stroke-[1.75]';
    $weekdays = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
    $shortDays = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];

    $t12 = fn (string $t) => \Illuminate\Support\Carbon::createFromFormat('H:i', substr($t, 0, 5))->format('g:i A');
    $calUrl = fn (array $extra = []) => route('staff.appointments', array_merge(['view' => $view, 'date' => $date->toDateString()], $extra));
    $detailUrl = fn ($a) => $calUrl(['appointment' => $a->appointment_id]);

    // Staff see "Scheduled"; the database value is "Confirmed".
    $apptStyle = [
        'Confirmed' => 'border-slate-200 border-l-slate-400 bg-white',
        'Completed' => 'border-slate-200 border-l-slate-900 bg-slate-100',
        'Cancelled' => 'border-dashed border-slate-300 border-l-slate-300 bg-white text-slate-400',
    ];
    $badgeStyle = [
        'Confirmed' => 'bg-slate-500 text-white',
        'Completed' => 'bg-slate-900 text-white',
        'Cancelled' => 'border border-slate-300 bg-white text-slate-500',
    ];

    $apptPath = parse_url(route('staff.appointments'), PHP_URL_PATH);

    $bagErrors = fn (string $bag) => $errors->getBag($bag)->all();

    $openSettings = request()->filled('edit_block') || session('open_panel') === 'settings'
        || $errors->hasBag('hours') || $errors->hasBag('block');
    $openNew = $errors->hasBag('new');
    $openReschedule = $errors->hasBag('reschedule');

    // Slot settings forms: after a failed save, show what was typed instead of the saved values.
    $hoursSubmitted = old('slot_minutes') !== null;
    $blockSubmitted = old('reason') !== null;
    $blockAllDay = $blockSubmitted ? (bool) old('all_day') : ($editBlock && $editBlock->is_all_day);
    $blockRepeat = $blockSubmitted ? (array) old('repeat_days', []) : ($editBlock?->repeat_days ?? []);

    $icons = [
        'calendar' => '<path d="M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
        'chevron-left' => '<path d="m15 18-6-6 6-6"/>',
        'chevron-right' => '<path d="m9 18 6-6-6-6"/>',
        'paw' => '<circle cx="5" cy="11" r="1.6"/><circle cx="9" cy="6.5" r="1.6"/><circle cx="15" cy="6.5" r="1.6"/><circle cx="19" cy="11" r="1.6"/><path d="M12 12c-3 0-5 3-5 5 0 1.8 1.4 2.5 3 2.2 1-.2 1.4-.4 2-.4s1 .2 2 .4c1.6.3 3-.4 3-2.2 0-2-2-5-5-5z"/>',
    ];
@endphp

<x-layouts.staff title="Appointments">

    {{-- ============ Header, panels, stats ============ --}}
    <section class="mx-auto max-w-6xl px-6 pb-12 pt-14">
        <div class="flex flex-wrap items-end justify-between gap-6">
            <div>
                <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <span class="inline-block size-2 border border-slate-500"></span>Appointment &amp; schedule management
                </p>
                <h1 class="mt-5 text-5xl font-extrabold tracking-tight">Appointments</h1>
                <p class="mt-2 text-slate-500">Appointments are scheduled automatically. View the schedule and set clinic availability.</p>
            </div>

            <div class="flex flex-wrap gap-3">
                <button type="button" data-toggle="settings-panel" aria-expanded="{{ $openSettings ? 'true' : 'false' }}"
                    class="flex items-center gap-2 rounded-sm border border-slate-900 px-5 py-3 text-xs font-bold uppercase tracking-wider hover:bg-slate-50">
                    Slot settings
                    <svg viewBox="0 0 24 24" class="{{ $icon }} size-4" aria-hidden="true">{!! $icons['chevron-down'] !!}</svg>
                </button>
                <button type="button" data-toggle="new-panel" aria-expanded="{{ $openNew ? 'true' : 'false' }}"
                    class="flex items-center gap-2 rounded-sm bg-slate-900 px-5 py-3 text-xs font-bold uppercase tracking-wider text-white hover:bg-slate-800">
                    <svg viewBox="0 0 24 24" class="{{ $icon }} size-4" aria-hidden="true">{!! $icons['plus'] !!}</svg>
                    New appointment
                </button>
            </div>
        </div>

        <div id="appt-flash">
            @if (session('status'))
                <div class="mt-6 border border-slate-300 bg-slate-50 px-4 py-3 text-sm" role="status">{{ session('status') }}</div>
            @endif
            @if (session('warning'))
                <div class="mt-4 border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">{{ session('warning') }}</div>
            @endif
        </div>

        {{-- ---------- New appointment (walk-in / phone) ---------- --}}
        <div id="new-panel" data-owners="{{ json_encode($owners) }}" data-old-pet="{{ old('pet_id') }}" @class(['mt-8 border border-slate-300 p-6 sm:p-8', 'hidden' => ! $openNew])>
            <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                <span class="inline-block size-2 border border-slate-500"></span>New appointment
            </p>
            <p class="mt-2 text-sm text-slate-500">Choose the owner first, then one of their pets. The owner gets a confirmation by email and SMS.</p>

            @if ($errors->hasBag('new'))
                <ul class="mt-4 space-y-1 border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    @foreach ($bagErrors('new') as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif

            <form method="POST" action="{{ route('staff.appointments.store') }}" class="mt-6 grid gap-5 md:grid-cols-2" data-slot-form data-ignore="" data-selected="{{ old('time') }}">
                @csrf

                <div>
                    <label for="na-owner" class="{{ $labelClass }}">Owner</label>
                    <select id="na-owner" name="owner_id" class="{{ $inputClass }}">
                        <option value="">Select an owner</option>
                        @foreach ($owners as $owner)
                            <option value="{{ $owner['id'] }}" @selected((string) old('owner_id') === (string) $owner['id'])>{{ $owner['name'] }}</option>
                        @endforeach
                    </select>
                    @if ($owners->isEmpty())
                        <p class="mt-1.5 text-xs text-slate-500">No pet owners have signed up yet.</p>
                    @endif
                </div>

                <div>
                    <label for="na-pet" class="{{ $labelClass }}">Pet</label>
                    <select id="na-pet" name="pet_id" class="{{ $inputClass }}" disabled>
                        <option value="">Choose an owner first</option>
                    </select>
                </div>

                <div>
                    <label for="na-service" class="{{ $labelClass }}">Service</label>
                    <select id="na-service" name="service" class="{{ $inputClass }}">
                        <option value="">Select a service</option>
                        @foreach ($services as $slug => $title)
                            <option value="{{ $slug }}" @selected(old('service') === $slug)>{{ $title }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="na-date" class="{{ $labelClass }}">Date</label>
                        <input id="na-date" type="date" name="date" min="{{ today()->toDateString() }}" value="{{ old('date', today()->toDateString()) }}" class="{{ $inputClass }}" data-slot-date>
                    </div>
                    <div>
                        <label for="na-time" class="{{ $labelClass }}">Time</label>
                        <select id="na-time" name="time" class="{{ $inputClass }}" data-slot-time disabled>
                            <option value="">Pick a date first</option>
                        </select>
                    </div>
                </div>
                <p class="-mt-3 text-xs text-slate-500 md:col-span-2" data-slot-hint></p>

                <div class="md:col-span-2">
                    <label for="na-notes" class="{{ $labelClass }}">Notes (optional)</label>
                    <textarea id="na-notes" name="symptom_notes" rows="2" maxlength="500" placeholder="Reason for the visit, symptoms, anything the vet should know" class="{{ $inputClass }}">{{ old('symptom_notes') }}</textarea>
                </div>

                <div class="md:col-span-2">
                    <button type="submit" class="rounded-sm bg-slate-900 px-6 py-3.5 text-xs font-bold uppercase tracking-wider text-white hover:bg-slate-800">
                        Create appointment
                    </button>
                </div>
            </form>
        </div>

        {{-- ---------- Slot availability settings ---------- --}}
        <div id="settings-panel" @class(['mt-8 border border-slate-300 p-6 sm:p-8', 'hidden' => ! $openSettings])>
            <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                <span class="inline-block size-2 border border-slate-500"></span>Slot availability settings
            </p>

            <div class="mt-6 grid gap-8 lg:grid-cols-2">

                {{-- Weekly hours + slot length --}}
                <form method="POST" action="{{ route('staff.schedule.hours') }}">
                    @csrf
                    @method('PUT')

                    @if ($errors->hasBag('hours'))
                        <ul class="mb-4 space-y-1 border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                            @foreach ($bagErrors('hours') as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    @endif

                    <div class="border border-slate-200">
                        <div class="flex items-center gap-3 bg-slate-50 px-4 py-2.5 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <span class="w-24">Day</span><span>Hours</span><span class="ml-auto">Open</span>
                        </div>

                        @foreach ($weekdays as $d => $name)
                            @php $isOpen = $hoursSubmitted ? (bool) old('hours.'.$d.'.open') : $hours[$d]['open']; @endphp
                            <div class="flex items-center gap-3 border-t border-slate-200 px-4 py-3" data-hours-row>
                                <span class="w-24 text-sm font-semibold">{{ $name }}</span>
                                <input type="time" name="hours[{{ $d }}][opens]" value="{{ old('hours.'.$d.'.opens', $hours[$d]['opens']) }}" aria-label="{{ $name }} opens" class="w-28 rounded-sm border border-slate-300 px-2 py-1.5 text-sm">
                                <span class="text-xs text-slate-500">to</span>
                                <input type="time" name="hours[{{ $d }}][closes]" value="{{ old('hours.'.$d.'.closes', $hours[$d]['closes']) }}" aria-label="{{ $name }} closes" class="w-28 rounded-sm border border-slate-300 px-2 py-1.5 text-sm">

                                <label class="relative ml-auto inline-flex cursor-pointer items-center" title="{{ $name }} open">
                                    <input type="checkbox" name="hours[{{ $d }}][open]" value="1" class="peer sr-only" @checked($isOpen)>
                                    <span class="h-6 w-11 rounded-full bg-slate-300 transition-colors peer-checked:bg-slate-900 peer-focus-visible:ring-2 peer-focus-visible:ring-slate-900 peer-focus-visible:ring-offset-2"></span>
                                    <span class="absolute left-0.5 top-0.5 size-5 rounded-full bg-white transition-transform peer-checked:translate-x-5"></span>
                                </label>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4 flex items-center justify-between bg-slate-100 px-4 py-3 text-sm">
                        <label for="slot-minutes" class="font-semibold">Default slot length</label>
                        <select id="slot-minutes" name="slot_minutes" class="rounded-sm border border-slate-300 bg-white px-3 py-1.5 text-sm">
                            @foreach ([10, 15, 20, 30, 45, 60] as $minutes)
                                <option value="{{ $minutes }}" @selected((int) old('slot_minutes', $slotMinutes) === $minutes)>{{ $minutes }} minutes</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center justify-between gap-4 border-t border-slate-200 pt-5">
                        <p class="text-xs text-slate-500">Changes apply to what pet owners see when booking. Existing appointments are not moved.</p>
                        <button type="submit" class="rounded-sm bg-slate-900 px-6 py-3 text-xs font-bold uppercase tracking-wider text-white hover:bg-slate-800">
                            Save availability
                        </button>
                    </div>
                </form>

                {{-- Blocked times --}}
                <div>
                    <form method="POST"
                        action="{{ $editBlock ? route('staff.schedule.blocks.update', $editBlock) : route('staff.schedule.blocks.store') }}"
                        class="space-y-4">
                        @csrf
                        @if ($editBlock)
                            @method('PUT')
                        @endif

                        <p class="font-semibold">{{ $editBlock ? 'Edit blocked time' : 'Block a time slot' }}</p>

                        @if ($errors->hasBag('block'))
                            <ul class="space-y-1 border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                                @foreach ($bagErrors('block') as $message)
                                    <li>{{ $message }}</li>
                                @endforeach
                            </ul>
                        @endif

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="block-date" class="{{ $labelClass }}">Date</label>
                                <input id="block-date" type="date" name="block_date" value="{{ old('block_date', $editBlock?->block_date?->format('Y-m-d')) }}" class="{{ $inputClass }}">
                            </div>
                            <div>
                                <label for="block-reason" class="{{ $labelClass }}">Reason</label>
                                <input id="block-reason" type="text" name="reason" maxlength="80" value="{{ old('reason', $editBlock?->reason) }}" placeholder="Vet away / leave" class="{{ $inputClass }}">
                            </div>
                            <div>
                                <label for="block-from" class="{{ $labelClass }}">From</label>
                                <input id="block-from" type="time" name="start_time" value="{{ old('start_time', $editBlock?->start_time ? substr($editBlock->start_time, 0, 5) : '') }}" class="{{ $inputClass }}" data-block-time>
                            </div>
                            <div>
                                <label for="block-to" class="{{ $labelClass }}">To</label>
                                <input id="block-to" type="time" name="end_time" value="{{ old('end_time', $editBlock?->end_time ? substr($editBlock->end_time, 0, 5) : '') }}" class="{{ $inputClass }}" data-block-time>
                            </div>
                        </div>

                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input type="checkbox" id="block-all-day" name="all_day" value="1" class="size-4 rounded-sm border-slate-300 accent-slate-900" @checked($blockAllDay)>
                            All day
                        </label>

                        <fieldset>
                            <legend class="{{ $labelClass }}">Or repeat every week on (leave the date empty)</legend>
                            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-2 text-sm text-slate-600">
                                @foreach ($shortDays as $d => $short)
                                    <label class="flex items-center gap-1.5">
                                        <input type="checkbox" name="repeat_days[]" value="{{ $d }}" class="size-4 rounded-sm border-slate-300 accent-slate-900" @checked(in_array($d, array_map('intval', $blockRepeat), true))>
                                        {{ $short }}
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <div class="flex items-center gap-4">
                            <button type="submit" class="flex-1 rounded-sm border border-slate-900 px-6 py-3.5 text-xs font-bold uppercase tracking-wider hover:bg-slate-50">
                                {{ $editBlock ? 'Save changes' : 'Block this time' }}
                            </button>
                            @if ($editBlock)
                                <a href="{{ $calUrl() }}" class="text-sm font-semibold underline underline-offset-4">Cancel</a>
                            @endif
                        </div>
                    </form>

                    <ul class="mt-6 divide-y divide-slate-200 border border-slate-200">
                        @forelse ($blocks as $block)
                            <li class="flex items-center justify-between gap-4 px-4 py-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold">{{ $block->reason }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $block->when_label }}</p>
                                </div>
                                <div class="flex shrink-0 items-center gap-3 text-xs">
                                    <a href="{{ $calUrl(['edit_block' => $block->id]) }}" class="font-semibold underline underline-offset-4 hover:text-slate-600">Edit</a>
                                    <form method="POST" action="{{ route('staff.schedule.blocks.destroy', $block) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="font-semibold text-red-700 underline underline-offset-4 hover:text-red-900"
                                            onclick="return confirm('Remove this block? Those times become bookable again.')">Remove</button>
                                    </form>
                                </div>
                            </li>
                        @empty
                            <li class="px-4 py-6 text-center text-sm text-slate-500">No blocked times. Lunch breaks, leave and holidays you add will show here.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>

        {{-- ---------- Stats ---------- --}}
        <dl id="appt-stats" class="mt-8 grid divide-y divide-slate-200 border border-slate-300 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
            <div class="px-6 py-5">
                <dt class="flex items-center gap-2 text-sm text-slate-500"><span class="inline-block size-2.5 bg-slate-500"></span>Scheduled</dt>
                <dd class="mt-2 text-3xl font-bold">{{ $stats['scheduled'] }}</dd>
            </div>
            <div class="px-6 py-5">
                <dt class="flex items-center gap-2 text-sm text-slate-500"><span class="inline-block size-2.5 bg-slate-900"></span>Completed</dt>
                <dd class="mt-2 text-3xl font-bold">{{ $stats['completed'] }}</dd>
            </div>
            <div class="px-6 py-5">
                <dt class="flex items-center gap-2 text-sm text-slate-500"><span class="inline-block size-2.5 border border-dashed border-slate-500"></span>Cancelled</dt>
                <dd class="mt-2 text-3xl font-bold">{{ $stats['cancelled'] }}</dd>
            </div>
        </dl>
    </section>

    {{-- ============ Calendar / details + recent ============ --}}
    <section class="border-t border-slate-200 bg-slate-50">
        <div class="mx-auto max-w-6xl px-6 py-14">
            <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                <span class="inline-block size-2 border border-slate-500"></span>Schedule
            </p>
            <h2 class="mt-4 text-3xl font-extrabold tracking-tight">Calendar &amp; recent appointments</h2>

            <div id="appt-calendar" class="mt-8 border border-slate-200 bg-white p-6 transition-opacity sm:p-8">

                @if ($selected)
                    {{-- ---------- Appointment details ---------- --}}
                    @php
                        $pet = $selected->pet;
                        $owner = $pet->owner;
                        $petLine = collect([
                            $pet->breed ?: $pet->species,
                            $pet->gender,
                            $pet->date_of_birth ? $pet->age : null,
                            $pet->weight !== null ? $pet->weight . ' kg' : null,
                        ])->filter()->implode(' · ');
                    @endphp

                    <div class="flex items-center gap-4">
                        <a href="{{ $calUrl() }}" class="flex size-10 items-center justify-center border border-slate-300 hover:border-slate-900" aria-label="Back to calendar">
                            <svg viewBox="0 0 24 24" class="{{ $icon }} size-4" aria-hidden="true">{!! $icons['chevron-left'] !!}</svg>
                        </a>
                        <h3 class="text-xl font-bold">Appointment details</h3>
                    </div>

                    <div class="mt-8 flex flex-wrap items-center gap-5 border-b border-slate-200 pb-6">
                        @if ($pet->photo_url)
                            <img src="{{ $pet->photo_url }}" alt="{{ $pet->pet_name }}" class="size-16 rounded-full border border-slate-200 object-cover">
                        @else
                            <span class="flex size-16 items-center justify-center rounded-full border border-slate-200 bg-slate-50 text-slate-500">
                                <svg viewBox="0 0 24 24" class="{{ $icon }} size-7" aria-hidden="true">{!! $icons['paw'] !!}</svg>
                            </span>
                        @endif
                        <div>
                            <p class="text-2xl font-bold">{{ $pet->pet_name }}</p>
                            <p class="mt-0.5 text-sm text-slate-500">{{ $petLine }}</p>
                        </div>
                        <span class="ml-auto rounded-sm px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider {{ $badgeStyle[$selected->status] ?? $badgeStyle['Confirmed'] }}">{{ $selected->status_label }}</span>
                    </div>

                    <dl class="mt-6 grid gap-x-8 gap-y-6 sm:grid-cols-3">
                        <div>
                            <dt class="{{ $labelClass }}">Date &amp; time</dt>
                            <dd class="mt-1.5 text-sm font-medium">{{ $selected->starts_at->format('D, M j, Y') }} · {{ $selected->time_label }}</dd>
                        </div>
                        <div>
                            <dt class="{{ $labelClass }}">Attending</dt>
                            <dd class="mt-1.5 text-sm font-medium">{{ $selected->staff?->full_name ?? 'Unassigned' }}</dd>
                        </div>
                        <div>
                            <dt class="{{ $labelClass }}">Purpose of visit</dt>
                            <dd class="mt-1.5 text-sm font-medium">{{ $selected->purpose }}</dd>
                        </div>
                        <div>
                            <dt class="{{ $labelClass }}">Duration</dt>
                            <dd class="mt-1.5 text-sm font-medium">{{ $duration }}</dd>
                        </div>
                        <div>
                            <dt class="{{ $labelClass }}">Owner</dt>
                            <dd class="mt-1.5 text-sm font-medium">{{ $owner->full_name }}</dd>
                        </div>
                        <div>
                            <dt class="{{ $labelClass }}">Contact</dt>
                            <dd class="mt-1.5 text-sm font-medium">{{ $owner->contact_number }}</dd>
                            <dd class="text-sm text-slate-500">{{ $owner->email }}</dd>
                        </div>
                    </dl>

                    <div class="mt-6">
                        <p class="{{ $labelClass }}">Owner notes</p>
                        @if (! empty($selected->symptoms))
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach ($selected->symptoms as $symptom)
                                    <span class="rounded-sm border border-slate-300 px-2.5 py-1 text-xs">{{ $symptom }}</span>
                                @endforeach
                            </div>
                        @endif
                        @if ($selected->symptom_notes)
                            <p class="mt-2 bg-slate-100 px-4 py-3 text-sm text-slate-700">{{ $selected->symptom_notes }}</p>
                        @elseif (empty($selected->symptoms))
                            <p class="mt-2 bg-slate-100 px-4 py-3 text-sm text-slate-500">No notes from the owner.</p>
                        @endif
                    </div>

                    <div class="mt-8 border-t border-slate-200 pt-6">
                        <p class="{{ $labelClass }}">Change status</p>
                        <div class="mt-3 grid grid-cols-1 border border-slate-300 sm:grid-cols-3 sm:divide-x sm:divide-slate-300">
                            @foreach (['Confirmed' => 'Scheduled', 'Completed' => 'Completed', 'Cancelled' => 'Cancelled'] as $value => $text)
                                <form method="POST" action="{{ route('staff.appointments.status', $selected) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $text }}">
                                    <button type="submit"
                                        @disabled($selected->status === $value)
                                        @if ($value === 'Cancelled' && $selected->status !== 'Cancelled')
                                            data-confirm="Cancel this appointment? The slot opens up again and the owner is told by email and SMS."
                                        @endif
                                        @class([
                                            'w-full px-4 py-3.5 text-xs font-bold uppercase tracking-wider',
                                            'bg-slate-900 text-white' => $selected->status === $value,
                                            'hover:bg-slate-50' => $selected->status !== $value,
                                        ])>{{ $text }}</button>
                                </form>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-3">
                        <button type="button" data-toggle="reschedule-panel" aria-expanded="{{ $openReschedule ? 'true' : 'false' }}"
                            @disabled($selected->status !== 'Confirmed')
                            class="rounded-sm border border-slate-900 px-4 py-2.5 text-xs font-bold uppercase tracking-wider hover:bg-slate-50 disabled:cursor-not-allowed disabled:border-slate-300 disabled:text-slate-400 disabled:hover:bg-white">
                            Reschedule
                        </button>
                        <a href="{{ route('staff.patients', ['patient' => $pet->pet_id]) }}"
                            class="rounded-sm border border-slate-900 px-4 py-2.5 text-xs font-bold uppercase tracking-wider hover:bg-slate-50">
                            Open patient record
                        </a>
                    </div>
                    @if ($selected->status !== 'Confirmed')
                        <p class="mt-2 text-xs text-slate-500">Only scheduled appointments can be rescheduled.</p>
                    @endif

                    <div id="reschedule-panel" @class(['mt-5 border border-slate-200 bg-slate-50 p-5', 'hidden' => ! $openReschedule])>
                        <p class="text-sm font-semibold">Move to another time</p>
                        <p class="mt-1 text-xs text-slate-500">The old slot opens up again and the owner is notified by email and SMS.</p>

                        @if ($errors->hasBag('reschedule'))
                            <ul class="mt-3 space-y-1 border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                                @foreach ($bagErrors('reschedule') as $message)
                                    <li>{{ $message }}</li>
                                @endforeach
                            </ul>
                        @endif

                        <form method="POST" action="{{ route('staff.appointments.reschedule', $selected) }}"
                            class="mt-4 grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end"
                            data-slot-form data-ignore="{{ $selected->appointment_id }}" data-selected="{{ old('time') }}">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label for="rs-date" class="{{ $labelClass }}">New date</label>
                                <input id="rs-date" type="date" name="date" min="{{ today()->toDateString() }}" value="{{ old('date', $selected->appointment_date->toDateString()) }}" class="{{ $inputClass }}" data-slot-date>
                            </div>
                            <div>
                                <label for="rs-time" class="{{ $labelClass }}">New time</label>
                                <select id="rs-time" name="time" class="{{ $inputClass }}" data-slot-time disabled>
                                    <option value="">Pick a date first</option>
                                </select>
                            </div>
                            <button type="submit" class="rounded-sm bg-slate-900 px-5 py-3 text-xs font-bold uppercase tracking-wider text-white hover:bg-slate-800">Move appointment</button>
                            <p class="text-xs text-slate-500 sm:col-span-3" data-slot-hint></p>
                        </form>
                    </div>
                @else
                    {{-- ---------- Calendar toolbar ---------- --}}
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div class="flex items-center gap-2">
                            <a href="{{ route('staff.appointments', ['view' => $view, 'date' => $prev->toDateString()]) }}" class="flex size-10 items-center justify-center border border-slate-300 hover:border-slate-900" aria-label="Previous">
                                <svg viewBox="0 0 24 24" class="{{ $icon }} size-4" aria-hidden="true">{!! $icons['chevron-left'] !!}</svg>
                            </a>
                            <span class="min-w-44 px-3 text-center font-semibold">{{ $label }}</span>
                            <a href="{{ route('staff.appointments', ['view' => $view, 'date' => $next->toDateString()]) }}" class="flex size-10 items-center justify-center border border-slate-300 hover:border-slate-900" aria-label="Next">
                                <svg viewBox="0 0 24 24" class="{{ $icon }} size-4" aria-hidden="true">{!! $icons['chevron-right'] !!}</svg>
                            </a>
                            <a href="{{ route('staff.appointments', ['view' => $view]) }}" class="border border-slate-300 px-3 py-2.5 text-xs font-bold uppercase tracking-wider text-slate-500 hover:border-slate-900 hover:text-slate-900">Today</a>
                        </div>

                        <div class="flex gap-2 text-sm">
                            @foreach (['day' => 'Day', 'week' => 'Week', 'month' => 'Month'] as $key => $text)
                                <a href="{{ route('staff.appointments', ['view' => $key, 'date' => $date->toDateString()]) }}"
                                    @class([
                                        'rounded-sm border px-4 py-2',
                                        'border-slate-900 bg-slate-900 text-white' => $view === $key,
                                        'border-slate-200 text-slate-500 hover:text-slate-900' => $view !== $key,
                                    ])>{{ $text }}</a>
                            @endforeach
                        </div>
                    </div>

                    @if ($view === 'day')
                        {{-- ---------- Day timeline ---------- --}}
                        <div class="mt-6 border border-slate-200">
                            @foreach ($rows as $row)
                                <div class="grid grid-cols-[5.5rem_1fr] border-t border-slate-200 first:border-t-0">
                                    <div class="border-r border-slate-200 bg-slate-50 px-3 py-3 text-xs font-semibold text-slate-500">
                                        {{ $row['time'] ? $t12($row['time']) : '' }}
                                    </div>
                                    <div class="min-w-0 p-2">
                                        @if ($row['type'] === 'appointment')
                                            @php $a = $row['appointment']; @endphp
                                            <a href="{{ $detailUrl($a) }}" class="block border border-l-4 px-3 py-2.5 hover:border-slate-900 {{ $apptStyle[$a->status] ?? $apptStyle['Confirmed'] }}">
                                                <span class="flex items-center justify-between gap-3">
                                                    <span @class(['text-sm font-semibold', 'line-through' => $a->status === 'Cancelled'])>{{ $a->pet->pet_name }} · {{ $a->purpose }}</span>
                                                    @if ($a->status !== 'Confirmed')
                                                        <span class="text-[10px] font-bold uppercase tracking-wider">{{ $a->status_label }}</span>
                                                    @endif
                                                </span>
                                                <span class="mt-0.5 block text-xs text-slate-500">{{ $a->pet->owner->full_name }} · {{ $a->pet->breed ?: $a->pet->species }}</span>
                                            </a>
                                        @elseif ($row['type'] === 'open')
                                            <p class="px-2 py-2 text-sm text-slate-400">Open slot</p>
                                        @elseif ($row['type'] === 'blocked')
                                            <p class="bg-slate-100 px-3 py-2.5 text-sm text-slate-500">
                                                Blocked · {{ $row['block']->reason }} ({{ $row['block']->time_label }})
                                            </p>
                                        @else
                                            <p class="bg-slate-100 px-3 py-2.5 text-sm italic text-slate-500">Clinic closed</p>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @elseif ($view === 'week')
                        {{-- ---------- Week ---------- --}}
                        <div class="mt-6 grid gap-3 md:grid-cols-7">
                            @foreach ($weekDays as $day)
                                <div class="min-h-36 border border-slate-200">
                                    <a href="{{ route('staff.appointments', ['view' => 'day', 'date' => $day['date']->toDateString()]) }}"
                                        @class([
                                            'block border-b border-slate-200 px-3 py-2 text-xs font-bold uppercase tracking-wider hover:text-slate-900',
                                            'bg-slate-900 text-white hover:text-white' => $day['date']->isToday(),
                                            'bg-slate-50 text-slate-500' => ! $day['date']->isToday(),
                                        ])>{{ $day['date']->format('D j') }}</a>
                                    <div class="space-y-2 p-2">
                                        @forelse ($day['appointments'] as $a)
                                            <a href="{{ $detailUrl($a) }}" class="block border border-l-4 px-2 py-1.5 text-xs hover:border-slate-900 {{ $apptStyle[$a->status] ?? $apptStyle['Confirmed'] }}">
                                                <span class="font-semibold">{{ $a->time_label }}</span>
                                                <span class="block truncate">{{ $a->pet->pet_name }} · {{ $a->purpose }}</span>
                                            </a>
                                        @empty
                                            <p class="px-1 py-2 text-xs italic text-slate-400">{{ $day['closed'] ? 'Closed' : 'No appointments' }}</p>
                                        @endforelse
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        {{-- ---------- Month ---------- --}}
                        <div class="mt-6 overflow-x-auto">
                            <div class="min-w-[44rem]">
                                <div class="grid grid-cols-7 border border-b-0 border-slate-200 bg-slate-50 text-center text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                    @foreach ($shortDays as $short)
                                        <div class="py-2">{{ $short }}</div>
                                    @endforeach
                                </div>
                                <div class="border-l border-slate-200">
                                    @foreach ($weeks as $week)
                                        <div class="grid grid-cols-7">
                                            @foreach ($week as $day)
                                                <div @class(['min-h-28 border-b border-r border-slate-200 p-1.5', 'bg-slate-50' => ! $day['inMonth'] || $day['closed']])>
                                                    <a href="{{ route('staff.appointments', ['view' => 'day', 'date' => $day['date']->toDateString()]) }}"
                                                        @class([
                                                            'inline-flex size-6 items-center justify-center text-xs font-semibold hover:underline',
                                                            'rounded-full bg-slate-900 text-white' => $day['date']->isToday(),
                                                            'text-slate-400' => ! $day['inMonth'] && ! $day['date']->isToday(),
                                                        ])>{{ $day['date']->day }}</a>
                                                    <div class="mt-1 space-y-1">
                                                        @foreach ($day['appointments']->take(3) as $a)
                                                            <a href="{{ $detailUrl($a) }}" class="block truncate border-l-4 px-1.5 py-0.5 text-[11px] hover:bg-slate-100 {{ ['Confirmed' => 'border-slate-400', 'Completed' => 'border-slate-900 bg-slate-100', 'Cancelled' => 'border-slate-300 text-slate-400 line-through'][$a->status] ?? 'border-slate-400' }}">
                                                                {{ $a->time_label }} {{ $a->pet->pet_name }}
                                                            </a>
                                                        @endforeach
                                                        @if ($day['appointments']->count() > 3)
                                                            <a href="{{ route('staff.appointments', ['view' => 'day', 'date' => $day['date']->toDateString()]) }}" class="block px-1.5 text-[11px] font-semibold text-slate-500 hover:text-slate-900">+{{ $day['appointments']->count() - 3 }} more</a>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif

                    <ul class="mt-5 flex flex-wrap gap-x-6 gap-y-2 text-xs text-slate-500">
                        <li class="flex items-center gap-2"><span class="inline-block size-2.5 bg-slate-400"></span>Scheduled</li>
                        <li class="flex items-center gap-2"><span class="inline-block size-2.5 bg-slate-900"></span>Completed</li>
                        <li class="flex items-center gap-2"><span class="inline-block size-2.5 border border-dashed border-slate-500"></span>Cancelled</li>
                        <li class="flex items-center gap-2"><span class="inline-block size-2.5 bg-slate-200"></span>Blocked / closed</li>
                    </ul>
                @endif
            </div>

            {{-- ---------- Recent appointments ---------- --}}
            <div id="appt-recent" class="mt-8 border border-slate-200 bg-white p-6 sm:p-8">
                <div class="flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <span class="inline-block size-2 border border-slate-500"></span>Latest bookings
                        </p>
                        <h3 class="mt-3 text-2xl font-bold tracking-tight">Recent appointments</h3>
                    </div>
                    <p class="text-xs text-slate-500">Booked and scheduled automatically</p>
                </div>

                <ul class="mt-5 divide-y divide-slate-200 border-t border-slate-200">
                    @forelse ($recent as $a)
                        <li>
                            <a href="{{ route('staff.appointments', ['view' => 'day', 'date' => $a->appointment_date->toDateString(), 'appointment' => $a->appointment_id]) }}"
                                class="grid items-center gap-2 py-4 hover:bg-slate-50 sm:grid-cols-[1.2fr_1fr_auto] sm:gap-6">
                                <span class="min-w-0">
                                    <span class="block font-semibold">{{ $a->pet->owner->full_name }}</span>
                                    <span class="block truncate text-sm text-slate-500">{{ $a->pet->pet_name }} · {{ $a->pet->breed ?: $a->pet->species }} · {{ $a->purpose }}</span>
                                </span>
                                <span class="flex items-center gap-2 text-sm font-medium">
                                    <svg viewBox="0 0 24 24" class="{{ $icon }} size-4 text-slate-500" aria-hidden="true">{!! $icons['calendar'] !!}</svg>
                                    {{ $a->starts_at->format('D, M j') }} · {{ $a->time_label }}
                                    @if ($a->status === 'Cancelled')
                                        <span class="rounded-sm border border-slate-300 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-slate-500">Cancelled</span>
                                    @endif
                                </span>
                                <span class="text-sm text-slate-500 sm:w-28 sm:text-right">{{ $a->created_at->diffForHumans() }}</span>
                            </a>
                        </li>
                    @empty
                        <li class="py-12 text-center">
                            <p class="font-bold">No appointments yet</p>
                            <p class="mt-1 text-sm text-slate-500">Bookings made by pet owners, or created here, will show up in this list.</p>
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>
    </section>

    {{-- Messages after an action show here while the page updates in place --}}
    <div id="appt-toast" class="pointer-events-none fixed bottom-6 right-6 z-50 w-80 max-w-[calc(100vw-3rem)] space-y-2" aria-live="polite"></div>

    <script>
        (function () {
            var PATH = @json($apptPath);
            var SLOTS_URL = @json(route('staff.appointments.slots'));
            // Parts of the page that are replaced after a click. Slot Settings is not one of them.
            var REGIONS = ['appt-stats', 'appt-calendar', 'appt-recent'];
            var pending = 0;
            var busy = false;
            var controller = null;

            // ---------- Show / hide panels (slot settings, new appointment, reschedule) ----------
            function syncToggles() {
                document.querySelectorAll('[data-toggle]').forEach(function (btn) {
                    var panel = document.getElementById(btn.dataset.toggle);
                    if (panel) btn.setAttribute('aria-expanded', String(!panel.classList.contains('hidden')));
                });
            }

            document.addEventListener('click', function (e) {
                var btn = e.target.closest('[data-toggle]');
                if (!btn) return;
                var panel = document.getElementById(btn.dataset.toggle);
                if (!panel) return;
                panel.classList.toggle('hidden');
                syncToggles();
            });

            // ---------- Messages ----------
            function toast(text, kind) {
                var box = document.getElementById('appt-toast');
                var el = document.createElement('div');
                el.className = 'pointer-events-auto cursor-pointer border px-4 py-3 text-sm shadow-lg '
                    + (kind === 'alert' ? 'border-amber-300 bg-amber-50 text-amber-900' : 'border-slate-300 bg-white');
                el.setAttribute('role', kind === 'alert' ? 'alert' : 'status');
                el.textContent = text;
                el.addEventListener('click', function () { el.remove(); });
                box.appendChild(el);
                setTimeout(function () { el.remove(); }, 6000);
            }

            // ---------- Update the page in place ----------
            function setLoading() {
                var cal = document.getElementById('appt-calendar');
                if (!cal) return;
                cal.classList.toggle('opacity-60', pending > 0);
                cal.classList.toggle('pointer-events-none', pending > 0);
                cal.setAttribute('aria-busy', pending > 0 ? 'true' : 'false');
            }

            function swap(doc, ids) {
                ids.forEach(function (id) {
                    var fresh = doc.getElementById(id);
                    var old = document.getElementById(id);
                    if (fresh && old) old.replaceWith(document.importNode(fresh, true));
                });
            }

            // Asks the server for the page, then swaps only the parts that changed.
            // Forms still post normally to Laravel and redirect, so validation, flash messages and notifications are unchanged.
            function go(url, options, ids, push) {
                var isGet = !options;

                if (isGet) {
                    if (controller) controller.abort();
                    controller = new AbortController();
                } else {
                    if (busy) return;
                    busy = true;
                }

                var opts = Object.assign({ headers: { Accept: 'text/html' }, credentials: 'same-origin' }, options || {});
                if (isGet) opts.signal = controller.signal;

                pending++;
                setLoading();

                fetch(url, opts)
                    .then(function (res) {
                        // Sent somewhere else (for example the sign-in page after the session expired): follow it normally.
                        if (res.redirected && new URL(res.url).pathname !== PATH) {
                            window.location.href = res.url;
                            return null;
                        }
                        if (!res.ok) throw new Error('HTTP ' + res.status);
                        return res.text().then(function (html) { return { html: html, url: res.url }; });
                    })
                    .then(function (result) {
                        if (!result) return;

                        var doc = new DOMParser().parseFromString(result.html, 'text/html');
                        if (!doc.getElementById('appt-calendar')) throw new Error('Unexpected response');

                        // Flash messages become a toast, so they are seen wherever you are on the page.
                        document.getElementById('appt-flash').innerHTML = '';
                        doc.querySelectorAll('#appt-flash [role]').forEach(function (n) {
                            toast(n.textContent.trim(), n.getAttribute('role'));
                        });

                        swap(doc, ids);
                        initAll();
                        syncToggles();

                        if (push) {
                            if (result.url !== window.location.href) history.pushState(null, '', result.url);

                            var cal = document.getElementById('appt-calendar');
                            if (cal && cal.getBoundingClientRect().top < 0) cal.scrollIntoView({ block: 'start', behavior: 'smooth' });
                        }
                    })
                    .catch(function (err) {
                        if (err.name === 'AbortError') return;
                        if (isGet) { window.location.href = url; return; } // fall back to a normal page load
                        toast('Something went wrong. Reload the page and try again.', 'alert');
                    })
                    .finally(function () {
                        pending--;
                        if (!isGet) busy = false;
                        setLoading();
                    });
            }

            // Links inside the calendar and the recent list (views, arrows, Today, open an appointment, back)
            document.addEventListener('click', function (e) {
                if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

                var link = e.target.closest('a[href]');
                if (!link || !link.closest('#appt-calendar, #appt-recent')) return;
                if (link.target && link.target !== '_self') return;

                var target = new URL(link.href, window.location.href);
                if (target.origin !== window.location.origin || target.pathname !== PATH) return;

                e.preventDefault();
                go(target.href, null, REGIONS, true);
            });

            // Forms: status buttons, reschedule, new appointment
            document.addEventListener('submit', function (e) {
                var form = e.target;
                if (!(form instanceof HTMLFormElement)) return;

                var message = e.submitter && e.submitter.dataset.confirm;
                if (message && !window.confirm(message)) {
                    e.preventDefault();
                    return;
                }

                var inNew = form.closest('#new-panel');
                if (!inNew && !form.closest('#appt-calendar')) return; // Slot Settings forms reload the page as before

                e.preventDefault();
                go(form.action, { method: 'POST', body: new FormData(form) }, inNew ? REGIONS.concat(['new-panel']) : REGIONS, true);
            });

            // Browser back / forward
            window.addEventListener('popstate', function () {
                go(window.location.href, null, REGIONS, false);
            });

            // ---------- Things that need wiring up again after a swap ----------
            // Date -> open time slots (New appointment and Reschedule)
            function initSlotForms() {
                document.querySelectorAll('[data-slot-form]').forEach(function (form) {
                    if (form.dataset.bound) return;
                    form.dataset.bound = '1';

                    var dateInput = form.querySelector('[data-slot-date]');
                    var select = form.querySelector('[data-slot-time]');
                    var hint = form.querySelector('[data-slot-hint]');
                    var ignore = form.dataset.ignore;
                    var selected = form.dataset.selected;

                    function load() {
                        select.innerHTML = '';
                        hint.textContent = '';

                        if (!dateInput.value) {
                            select.append(new Option('Pick a date first', ''));
                            select.disabled = true;
                            return;
                        }

                        select.append(new Option('Loading…', ''));
                        select.disabled = true;

                        var qs = new URLSearchParams({ date: dateInput.value });
                        if (ignore) qs.set('ignore', ignore);

                        fetch(SLOTS_URL + '?' + qs.toString(), { headers: { Accept: 'application/json' } })
                            .then(function (res) { if (!res.ok) throw new Error('bad response'); return res.json(); })
                            .then(function (data) {
                                select.innerHTML = '';
                                select.append(new Option(data.slots.length ? 'Select a time' : 'No times available', ''));
                                data.slots.forEach(function (s) {
                                    var option = new Option(s.available ? s.label : s.label + ' (booked)', s.time);
                                    option.disabled = !s.available;
                                    if (s.time === selected) option.selected = true;
                                    select.append(option);
                                });
                                select.disabled = data.slots.length === 0;
                                hint.textContent = data.message || '';
                            })
                            .catch(function () {
                                select.innerHTML = '';
                                select.append(new Option('Could not load times', ''));
                                hint.textContent = 'Could not load the available times. Reload the page and try again.';
                            });
                    }

                    dateInput.addEventListener('change', function () { selected = ''; load(); });
                    load();
                });
            }

            // New appointment: owner -> that owner's pets
            function initNewPanel() {
                var panel = document.getElementById('new-panel');
                if (!panel || panel.dataset.bound) return;
                panel.dataset.bound = '1';

                var owners = JSON.parse(panel.dataset.owners || '[]');
                var ownerSelect = panel.querySelector('#na-owner');
                var petSelect = panel.querySelector('#na-pet');

                function fillPets(selected) {
                    var owner = owners.find(function (o) { return String(o.id) === ownerSelect.value; });
                    petSelect.innerHTML = '';

                    if (!owner) {
                        petSelect.append(new Option('Choose an owner first', ''));
                        petSelect.disabled = true;
                        return;
                    }
                    if (!owner.pets.length) {
                        petSelect.append(new Option('This owner has no pets yet', ''));
                        petSelect.disabled = true;
                        return;
                    }

                    petSelect.disabled = false;
                    petSelect.append(new Option('Select a pet', ''));
                    owner.pets.forEach(function (p) {
                        var option = new Option(p.name, p.id);
                        if (String(p.id) === String(selected)) option.selected = true;
                        petSelect.append(option);
                    });
                }

                ownerSelect.addEventListener('change', function () { fillPets(null); });
                fillPets(panel.dataset.oldPet);
            }

            function initAll() {
                initSlotForms();
                initNewPanel();
            }

            // ---------- Slot Settings (static, never swapped) ----------
            // Dim the time boxes of a day that is switched off
            document.querySelectorAll('[data-hours-row]').forEach(function (row) {
                var box = row.querySelector('input[type=checkbox]');
                var sync = function () {
                    row.querySelectorAll('input[type=time]').forEach(function (i) { i.classList.toggle('opacity-40', !box.checked); });
                };
                box.addEventListener('change', sync);
                sync();
            });

            // "All day" turns off the from/to boxes
            var allDay = document.getElementById('block-all-day');
            if (allDay) {
                var syncAllDay = function () {
                    document.querySelectorAll('[data-block-time]').forEach(function (i) { i.disabled = allDay.checked; });
                };
                allDay.addEventListener('change', syncAllDay);
                syncAllDay();
            }

            initAll();
        })();
    </script>
</x-layouts.staff>
