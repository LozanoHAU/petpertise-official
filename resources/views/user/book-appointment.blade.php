@php
    $label = 'text-[10px] font-bold uppercase tracking-wider text-slate-500';
    $phone = config('clinic.phone');
    $hours = config('clinic.cancellation_hours');

    // Which step to open on: back to step 1 if the slot/date was the problem, step 2 for other errors.
    $startStep = $errors->hasAny(['slot', 'date', 'time']) || ! $errors->any() ? 1 : 2;
@endphp

<x-layouts.app :title="'Book: ' . $service['title']">

    {{-- ============ SERVICE DETAILS ============ --}}
    <section class="border-b border-slate-300 bg-gradient-to-b from-brand-light via-white to-white">
        <div class="mx-auto grid max-w-6xl gap-12 px-6 py-14 lg:grid-cols-2">
            <div>
                <x-image-placeholder class="aspect-[4/3]" />
            </div>

            <div>
                <p class="flex items-center gap-2 {{ $label }}">
                    <span class="size-3 border border-slate-500"></span>{{ $service['category'] }}
                </p>
                <h1 class="text-brand-dark mt-5 text-4xl font-extrabold tracking-tight">{{ $service['title'] }}</h1>
                <p class="mt-3 inline-block border border-slate-300 bg-brand-light/70 px-2.5 py-1 text-xs font-semibold">{{ $service['duration'] }}</p>

                <p class="mt-6 text-sm leading-relaxed text-slate-600">{{ $service['description'] }}</p>

                <div class="mt-7 border border-slate-300 p-6">
                    <h2 class="text-brand-dark text-xs font-bold uppercase tracking-wide">What's included</h2>
                    <ul class="mt-4 space-y-2.5">
                        @foreach ($service['includes'] as $item)
                            <li class="flex items-start gap-3 text-sm text-slate-600">
                                <span class="font-bold text-slate-900">✓</span>{{ $item }}
                            </li>
                        @endforeach
                    </ul>
                </div>

                <p class="mt-5 text-xs leading-relaxed text-slate-500">* Note: {{ $service['note'] }}</p>
            </div>
        </div>
    </section>

    {{-- ============ BOOKING ============ --}}
    <section id="booking" class="bg-brand-light/40">
        <div class="mx-auto max-w-6xl px-6 py-14">
            <h2 class="text-brand-dark text-3xl font-extrabold tracking-tight">Book an appointment for: {{ $service['title'] }}</h2>
            <p class="mt-2 text-sm text-slate-600">Select an available time slot at our {{ config('clinic.name') }} to schedule.</p>

            @if ($errors->any())
                <div class="mt-6 border border-red-300 bg-red-50 px-5 py-4 text-sm text-red-700" role="alert">
                    <ul class="space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($pets->isEmpty())
                {{-- Owner must have a saved pet before booking (step 2 of the process) --}}
                <div class="mt-8 border border-slate-300 bg-white px-6 py-16 text-center">
                    <p class="{{ $label }}">One more step first</p>
                    <h3 class="mt-2 text-2xl font-extrabold tracking-tight">Add a pet profile to book</h3>
                    <p class="mx-auto mt-3 max-w-md text-sm leading-relaxed text-slate-500">Each appointment is for one of your saved pets. Add your pet's details first, then come back to pick a date and time.</p>
                    <a href="{{ route('pets.create') }}" class="mt-8 inline-block rounded-md bg-brand px-8 py-4 text-xs font-bold uppercase tracking-wider text-white hover:bg-brand-dark">Add your pet</a>
                </div>
            @else
                <form id="booking-form" method="POST" action="{{ route('book.store', $slug) }}" novalidate>
                    @csrf
                    <input type="hidden" name="date" id="f-date" value="{{ old('date') }}">
                    <input type="hidden" name="time" id="f-time" value="{{ old('time') }}">

                    {{-- Step tabs --}}
                    <div class="mt-8 grid border border-slate-300 bg-white md:grid-cols-3" role="tablist">
                        @foreach (['Select Date & Time', 'Pet Details', 'Your Information'] as $i => $name)
                            <button type="button" data-step-tab="{{ $i + 1 }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}"
                                    class="group flex items-center gap-3 px-5 py-4 text-left text-sm text-slate-500 md:border-r md:border-slate-300 md:last:border-r-0 aria-selected:bg-brand-light/70 aria-selected:font-semibold aria-selected:text-slate-900">
                                <span class="flex size-7 items-center justify-center rounded-full border border-slate-400 text-xs font-bold group-aria-selected:border-brand group-aria-selected:bg-brand group-aria-selected:text-white">{{ $i + 1 }}</span>
                                {{ $name }}
                            </button>
                        @endforeach
                    </div>

                    <div class="mt-8 grid items-start gap-8 lg:grid-cols-[1fr_24rem]">

                        {{-- ---------- LEFT: step panels ---------- --}}
                        <div>

                            {{-- STEP 1: date & time --}}
                            <div data-step="1" class="space-y-6">
                                <div class="border-2 border-brand bg-white p-6">
                                    <p class="{{ $label }}">Selected location</p>
                                    <div class="flex items-start justify-between gap-4">
                                        <h3 class="text-xl font-extrabold">{{ config('clinic.name') }}</h3>
                                    </div>
                                    <hr class="my-4 border-slate-200">
                                    <ul class="space-y-3 text-sm">
                                        <li class="flex gap-3"><span aria-hidden="true">📍</span>{{ config('clinic.address') }}</li>
                                        <li class="flex gap-3"><span aria-hidden="true">🕐</span>{{ \App\Support\Clinic::hoursSummary() }}</li>
                                        <li class="flex gap-3"><span aria-hidden="true">📞</span><a href="tel:{{ config('clinic.phone_link') }}">{{ $phone }}</a></li>
                                    </ul>
                                </div>

                                <div class="border border-slate-300 bg-white p-6">
                                    <div class="flex flex-wrap items-start justify-between gap-4">
                                        <div>
                                            <h3 class="text-lg font-extrabold">Select Date &amp; Time</h3>
                                            <p class="mt-1 text-xs text-slate-500">Choose any open slot. Greyed-out slots are full, closed, or in the past.</p>
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <span id="week-label" class="text-sm font-semibold"></span>
                                            <button type="button" id="week-prev" class="size-8 border border-slate-300 text-sm hover:border-brand disabled:cursor-not-allowed disabled:text-slate-300 disabled:hover:border-slate-300" aria-label="Previous week">‹</button>
                                            <button type="button" id="week-next" class="size-8 border border-slate-300 text-sm hover:border-brand disabled:cursor-not-allowed disabled:text-slate-300 disabled:hover:border-slate-300" aria-label="Next week">›</button>
                                        </div>
                                    </div>

                                    <p id="days-status" class="mt-6 text-sm text-slate-500">Loading available times…</p>
                                    <div id="days" class="mt-6 space-y-3"></div>
                                </div>
                            </div>

                            {{-- STEP 2: pet + symptoms --}}
                            <div data-step="2" class="hidden space-y-6">
                                <div class="border border-slate-300 bg-white p-6">
                                    <h3 class="text-lg font-extrabold">Which pet is this for?</h3>
                                    <p class="mt-1 text-xs text-slate-500">One pet per booking. Booking for another pet? Make a separate appointment.</p>

                                    <div class="mt-5 flex flex-wrap gap-3">
                                        @foreach ($pets as $pet)
                                            <label class="flex cursor-pointer items-center gap-3 border border-slate-300 bg-white px-3 py-2 pr-6 has-[:checked]:border-brand has-[:checked]:bg-brand-light/70">
                                                <input type="radio" name="pet_id" value="{{ $pet->pet_id }}" class="sr-only"
                                                    @checked((string) old('pet_id', $pets->count() === 1 ? $pet->pet_id : '') === (string) $pet->pet_id)>
                                                <span class="flex size-9 items-center justify-center rounded-md bg-brand text-sm font-bold text-white">{{ $pet->initial }}</span>
                                                <span class="text-sm font-semibold">{{ $pet->pet_name }}</span>
                                            </label>
                                        @endforeach
                                        <a href="{{ route('pets.create') }}" class="flex items-center border border-dashed border-slate-400 px-5 py-3 text-sm text-slate-600 hover:border-brand hover:text-brand">+ Add pet</a>
                                    </div>

                                    <p id="pet-empty" class="mt-5 text-sm text-slate-500">Select a pet to see their details.</p>
                                    <dl id="pet-details" class="mt-6 hidden grid-cols-2 gap-x-8 gap-y-4 border-t border-slate-200 pt-5 sm:grid-cols-3">
                                        @foreach (['name' => 'Name', 'species' => 'Species', 'breed' => 'Breed', 'age' => 'Age', 'gender' => 'Gender', 'size' => 'Size', 'weight' => 'Weight'] as $key => $text)
                                            <div>
                                                <dt class="{{ $label }}">{{ $text }}</dt>
                                                <dd class="mt-1 text-sm font-semibold" data-pet="{{ $key }}"></dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                </div>

                                <div class="border border-slate-300 bg-white p-6">
                                    <h3 class="text-lg font-extrabold">Symptom checklist <span class="text-xs font-normal text-slate-500">(optional)</span></h3>
                                    <p class="mt-1 text-xs text-slate-500">Tick anything you've noticed. This helps the veterinarian prepare before the visit.</p>

                                    <div class="mt-5 grid gap-3 sm:grid-cols-2">
                                        @foreach ($symptoms as $symptom)
                                            <label class="flex cursor-pointer items-center gap-3 text-sm">
                                                <input type="checkbox" name="symptoms[]" value="{{ $symptom }}" class="size-4 accent-brand"
                                                    @checked(in_array($symptom, old('symptoms', [])))>
                                                {{ $symptom }}
                                            </label>
                                        @endforeach
                                    </div>

                                    <label for="symptom_notes" class="{{ $label }} mt-6 block">Anything else we should know?</label>
                                    <textarea id="symptom_notes" name="symptom_notes" rows="3" maxlength="500"
                                              class="mt-2 w-full border border-slate-300 p-3 text-sm focus:border-brand focus:outline-none"
                                              placeholder="e.g. started two days ago, only happens after meals">{{ old('symptom_notes') }}</textarea>
                                </div>

                                <button type="button" data-back class="text-xs font-bold uppercase tracking-wider text-slate-600 hover:text-brand">← Back to date &amp; time</button>
                            </div>

                            {{-- STEP 3: review --}}
                            <div data-step="3" class="hidden space-y-6">
                                <div class="border border-slate-300 bg-white p-6">
                                    <h3 class="text-lg font-extrabold">Review your booking</h3>
                                    <p class="mt-1 text-xs text-slate-500">Check everything below, then confirm. Your appointment is confirmed immediately.</p>

                                    <dl class="mt-6 grid gap-x-8 gap-y-5 sm:grid-cols-2">
                                        <div class="sm:col-span-2"><dt class="{{ $label }}">Service</dt><dd class="mt-1 text-sm font-semibold">{{ $service['title'] }}</dd></div>
                                        <div class="sm:col-span-2"><dt class="{{ $label }}">Date &amp; time</dt><dd class="mt-1 text-sm font-semibold" data-review="when"></dd></div>
                                    </dl>

                                    <h4 class="mt-7 border-t border-slate-200 pt-5 text-xs font-bold uppercase tracking-wide">Your details</h4>
                                    <dl class="mt-4 grid gap-x-8 gap-y-5 sm:grid-cols-2">
                                        <div><dt class="{{ $label }}">Full name</dt><dd class="mt-1 text-sm font-semibold">{{ $owner->full_name }}</dd></div>
                                        <div><dt class="{{ $label }}">Email</dt><dd class="mt-1 text-sm font-semibold">{{ $owner->email }}</dd></div>
                                        <div><dt class="{{ $label }}">Contact number</dt><dd class="mt-1 text-sm font-semibold">{{ $owner->contact_number }}</dd></div>
                                        <div><dt class="{{ $label }}">Address</dt><dd class="mt-1 text-sm font-semibold">{{ $owner->address }}</dd></div>
                                    </dl>

                                    <h4 class="mt-7 border-t border-slate-200 pt-5 text-xs font-bold uppercase tracking-wide">Pet details</h4>
                                    <dl class="mt-4 grid gap-x-8 gap-y-5 sm:grid-cols-3">
                                        @foreach (['name' => 'Name', 'species' => 'Species', 'breed' => 'Breed', 'age' => 'Age', 'gender' => 'Gender', 'size' => 'Size', 'weight' => 'Weight'] as $key => $text)
                                            <div><dt class="{{ $label }}">{{ $text }}</dt><dd class="mt-1 text-sm font-semibold" data-review="pet-{{ $key }}"></dd></div>
                                        @endforeach
                                    </dl>

                                    <h4 class="mt-7 border-t border-slate-200 pt-5 text-xs font-bold uppercase tracking-wide">Symptoms</h4>
                                    <p class="mt-3 text-sm" data-review="symptoms"></p>
                                    <p class="mt-2 text-sm text-slate-600" data-review="notes"></p>
                                </div>

                                <div class="border border-slate-300 bg-white p-5 text-sm leading-relaxed text-slate-600">
                                    <strong class="text-slate-900">Changes &amp; cancellations.</strong>
                                    Please call the clinic at least {{ $hours }} hours before your appointment on
                                    <a href="tel:{{ config('clinic.phone_link') }}" class="font-semibold text-slate-900">{{ $phone }}</a>.
                                    Our staff will update your booking for you.
                                </div>

                                <button type="button" data-back class="text-xs font-bold uppercase tracking-wider text-slate-600 hover:text-brand">← Back to pet details</button>
                            </div>
                        </div>

                        {{-- ---------- RIGHT: summary ---------- --}}
                        <aside class="space-y-6 lg:sticky lg:top-6">
                            <div class="border border-slate-300 bg-white p-6">
                                <h3 class="text-base font-extrabold">Appointment Summary</h3>
                                <hr class="my-4 border-slate-200">

                                <dl class="space-y-4">
                                    <div><dt class="{{ $label }}">Service</dt><dd class="mt-1 text-sm font-semibold">{{ $service['title'] }}</dd></div>
                                    <div><dt class="{{ $label }}">Duration</dt><dd class="mt-1 text-sm">{{ $service['duration'] }}</dd></div>
                                    <div><dt class="{{ $label }}">Clinic location</dt><dd class="mt-1 text-sm">{{ config('clinic.name') }}</dd></div>
                                    <div><dt class="{{ $label }}">Selected date &amp; time</dt><dd id="sum-when" class="mt-1 text-sm font-semibold">Not selected yet</dd></div>
                                </dl>

                                <hr class="my-5 border-slate-200">

                                <button type="button" id="next-btn" disabled
                                        class="w-full rounded-md bg-brand px-6 py-3.5 text-xs font-bold uppercase tracking-wider text-white hover:bg-brand-dark disabled:cursor-not-allowed disabled:bg-slate-300 disabled:hover:bg-slate-300">
                                    Continue to pet details
                                </button>

                                <p class="mt-4 border border-slate-300 bg-brand-light/40 p-3 text-xs leading-relaxed text-slate-600">
                                    Need urgent medical care? Please do not book online. <strong class="text-slate-900">Call the clinic directly</strong> at
                                    <a href="tel:{{ config('clinic.phone_link') }}" class="font-semibold text-slate-900">{{ $phone }}</a> for immediate emergency triage.
                                </p>
                                <p class="mt-3 text-xs leading-relaxed text-slate-500">Changes or cancellations must be made at least {{ $hours }} hours before your appointment. Call {{ $phone }}.</p>
                            </div>

                            <div class="border border-slate-300 bg-white p-6">
                                <h3 class="text-base font-extrabold">About This Appointment</h3>
                                <hr class="my-4 border-slate-200">
                                <p class="text-sm leading-relaxed text-slate-600">{{ $service['about'] }}</p>

                                <h3 class="mt-8 text-base font-extrabold">How to Prepare Your Pet</h3>
                                <hr class="my-4 border-slate-200">
                                <ul class="list-disc space-y-2 pl-5 text-sm text-slate-600">
                                    @foreach ($service['prepare'] as $tip)
                                        <li>{{ $tip }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </aside>
                    </div>
                </form>
            @endif
        </div>
    </section>

    @unless ($pets->isEmpty())
    <script>
        (function () {
            const form = document.getElementById('booking-form');
            const availabilityUrl = @json(route('book.availability', $slug));
            const pets = @json($petData);

            const state = {
                step: @json($startStep),
                date: @json(old('date', '')),
                time: @json(old('time', '')),
            };
            state.label = state.time ? timeLabel(state.time) : '';

            const panels = form.querySelectorAll('[data-step]');
            const tabs = form.querySelectorAll('[data-step-tab]');
            const nextBtn = document.getElementById('next-btn');
            const sumWhen = document.getElementById('sum-when');
            const daysEl = document.getElementById('days');
            const statusEl = document.getElementById('days-status');
            const prevBtn = document.getElementById('week-prev');
            const nextWeekBtn = document.getElementById('week-next');
            const weekLabel = document.getElementById('week-label');

            let week = null;          // last availability response
            const openDays = new Set(); // dates currently expanded

            function timeLabel(t) {
                const [h, m] = t.split(':').map(Number);
                return ((h + 11) % 12 + 1) + ':' + String(m).padStart(2, '0') + ' ' + (h < 12 ? 'AM' : 'PM');
            }

            function longDate(d) {
                return new Date(d + 'T00:00:00').toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
            }

            function petId() {
                const picked = form.querySelector('input[name="pet_id"]:checked');
                return picked ? picked.value : '';
            }

            // ---------- week / slots ----------
            async function loadWeek(start) {
                statusEl.textContent = 'Loading available times…';
                statusEl.classList.remove('hidden');
                daysEl.innerHTML = '';
                prevBtn.disabled = nextWeekBtn.disabled = true;

                try {
                    const res = await fetch(availabilityUrl + (start ? '?start=' + encodeURIComponent(start) : ''), {
                        headers: { Accept: 'application/json' },
                    });
                    if (!res.ok) throw new Error('bad response');
                    week = await res.json();
                } catch (e) {
                    statusEl.textContent = 'Could not load available times. Please refresh the page and try again.';
                    return;
                }

                statusEl.classList.add('hidden');
                weekLabel.textContent = week.label;
                prevBtn.dataset.target = week.prev || '';
                nextWeekBtn.dataset.target = week.next || '';
                prevBtn.disabled = !week.prev;
                nextWeekBtn.disabled = !week.next;

                // Open the selected day, or else the first day that still has room.
                openDays.clear();
                const selectedDay = week.days.find(d => d.date === state.date);
                const firstFree = week.days.find(d => d.slots.some(s => s.available));
                if (selectedDay) openDays.add(selectedDay.date);
                else if (firstFree) openDays.add(firstFree.date);

                renderDays();
            }

            function renderDays() {
                daysEl.innerHTML = '';

                week.days.forEach(day => {
                    const free = day.slots.some(s => s.available);
                    const expanded = free && openDays.has(day.date);

                    const wrap = document.createElement('div');
                    wrap.className = 'border border-slate-300';

                    const head = document.createElement('button');
                    head.type = 'button';
                    head.disabled = !free;
                    head.className = free
                        ? 'flex w-full items-center justify-between bg-brand-light/70 px-5 py-4 text-left text-sm hover:bg-slate-200'
                        : 'flex w-full cursor-not-allowed items-center justify-between bg-brand-light/40 px-5 py-4 text-left text-sm text-slate-400';

                    const title = document.createElement('span');
                    const strong = document.createElement('span');
                    strong.className = 'font-bold uppercase';
                    strong.textContent = day.weekday;
                    const dateText = document.createElement('span');
                    dateText.className = 'ml-3';
                    dateText.textContent = day.display;
                    title.append(strong, dateText);

                    const tag = document.createElement('span');
                    tag.className = 'text-xs font-semibold uppercase tracking-wide';
                    tag.textContent = free ? (expanded ? '−' : '+') : (day.note || 'Unavailable');
                    head.append(title, tag);

                    head.addEventListener('click', () => {
                        if (openDays.has(day.date)) openDays.delete(day.date); else openDays.add(day.date);
                        renderDays();
                    });
                    wrap.append(head);

                    if (expanded) {
                        const body = document.createElement('div');
                        body.className = 'space-y-5 bg-white px-5 py-5';

                        [['morning', 'Morning slots'], ['afternoon', 'Afternoon slots']].forEach(([period, heading]) => {
                            const slots = day.slots.filter(s => s.period === period);
                            if (!slots.length) return;

                            const h = document.createElement('p');
                            h.className = 'text-[10px] font-bold uppercase tracking-wider text-slate-500';
                            h.textContent = heading;

                            const grid = document.createElement('div');
                            grid.className = 'mt-3 grid grid-cols-3 gap-3 sm:grid-cols-4';

                            slots.forEach(slot => {
                                const b = document.createElement('button');
                                b.type = 'button';
                                b.textContent = slot.label;
                                b.disabled = !slot.available;

                                const picked = state.date === day.date && state.time === slot.time;
                                b.className = 'border px-3 py-2.5 text-sm font-semibold ' + (
                                    !slot.available ? 'cursor-not-allowed border-slate-200 bg-brand-light/70 text-slate-400 line-through'
                                    : picked ? 'border-brand bg-brand text-white'
                                    : 'border-slate-300 bg-white hover:border-brand'
                                );

                                b.addEventListener('click', () => {
                                    state.date = day.date;
                                    state.time = slot.time;
                                    state.label = slot.label;
                                    document.getElementById('f-date').value = state.date;
                                    document.getElementById('f-time').value = state.time;
                                    renderDays();
                                    update();
                                });
                                grid.append(b);
                            });

                            const group = document.createElement('div');
                            group.append(h, grid);
                            body.append(group);
                        });

                        wrap.append(body);
                    }

                    daysEl.append(wrap);
                });
            }

            [prevBtn, nextWeekBtn].forEach(btn => btn.addEventListener('click', () => {
                if (btn.dataset.target) loadWeek(btn.dataset.target);
            }));

            // ---------- pet details ----------
            function showPet() {
                const pet = pets[petId()];
                document.getElementById('pet-empty').classList.toggle('hidden', !!pet);
                const dl = document.getElementById('pet-details');
                dl.classList.toggle('hidden', !pet);
                dl.classList.toggle('grid', !!pet);
                if (!pet) return;
                form.querySelectorAll('[data-pet]').forEach(el => { el.textContent = pet[el.dataset.pet]; });
            }

            form.addEventListener('change', e => {
                if (e.target.name === 'pet_id') { showPet(); update(); }
            });

            // ---------- review (step 3) ----------
            function fillReview() {
                const pet = pets[petId()] || {};
                const set = (key, text) => { const el = form.querySelector('[data-review="' + key + '"]'); if (el) el.textContent = text; };

                set('when', state.date ? longDate(state.date) + ' @ ' + state.label : '—');
                Object.keys(pet).forEach(k => set('pet-' + k, pet[k]));

                const ticked = Array.from(form.querySelectorAll('input[name="symptoms[]"]:checked')).map(i => i.value);
                set('symptoms', ticked.length ? ticked.join(', ') : 'None reported');

                const notes = document.getElementById('symptom_notes').value.trim();
                set('notes', notes ? 'Notes: ' + notes : '');
            }

            // ---------- steps ----------
            function ready() {
                if (state.step === 1) return !!(state.date && state.time);
                if (state.step === 2) return !!petId();
                return true;
            }

            function update() {
                panels.forEach(p => p.classList.toggle('hidden', Number(p.dataset.step) !== state.step));
                tabs.forEach(t => t.setAttribute('aria-selected', Number(t.dataset.stepTab) === state.step ? 'true' : 'false'));

                sumWhen.textContent = state.date ? longDate(state.date) + ' @ ' + state.label : 'Not selected yet';
                nextBtn.disabled = !ready();
                nextBtn.textContent = ['Continue to pet details', 'Continue to your information', 'Confirm booking'][state.step - 1];

                if (state.step === 3) fillReview();
            }

            function goTo(step) {
                state.step = step;
                update();
                document.getElementById('booking').scrollIntoView({ behavior: 'smooth', block: 'start' });
            }

            nextBtn.addEventListener('click', () => {
                if (!ready()) return;
                if (state.step < 3) { goTo(state.step + 1); return; }

                nextBtn.disabled = true;      // stop double submits
                nextBtn.textContent = 'Booking…';
                form.submit();
            });

            form.querySelectorAll('[data-back]').forEach(b => b.addEventListener('click', () => goTo(state.step - 1)));

            tabs.forEach(t => t.addEventListener('click', () => {
                const target = Number(t.dataset.stepTab);
                const reachable = target === 1
                    || (target === 2 && state.date && state.time)
                    || (target === 3 && state.date && state.time && petId());
                if (reachable) goTo(target);
            }));

            showPet();
            update();
            loadWeek(state.date);
        })();
    </script>
    @endunless
</x-layouts.app>
