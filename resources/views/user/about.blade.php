@php
    /*
     * About Us. Hours, services, team and counts are live (AboutController, config/clinic.php, the staff table).
     * The wording in $steps and $faqs below is PLACEHOLDER copy: replace it with the clinic's real story.
     */
    $label = 'text-[10px] font-bold uppercase tracking-wider text-slate-500';

    $phone = config('clinic.phone');
    $cancelHours = config('clinic.cancellation_hours');
    $windowWeeks = config('clinic.booking_window_weeks');

    $steps = [
        [
            'title' => 'Book online',
            'body' => 'Choose a service, pick a day and time that suits you, then tell us which pet is coming and what symptoms you have noticed. Your slot is confirmed right away.',
            'tip' => "You can book up to {$windowWeeks} weeks ahead. All you need is a free account.",
        ],
        [
            'title' => 'Arrive early',
            'body' => 'Come about 10 minutes before your slot. We weigh your pet and let them settle in, so the exam itself starts on time.',
            'tip' => "Bring your pet's vaccination card and a list of any medicines and food brands.",
        ],
        [
            'title' => 'Exam & treatment',
            'body' => 'The veterinarian examines your pet, explains what they find and starts treatment where it is needed.',
            'tip' => 'Fees depend on your pet and any tests. You get a quote before any diagnostics begin.',
        ],
        [
            'title' => 'Pay at the clinic',
            'body' => 'You pay in person at the counter. We record the services done and the total, and the record shows up under Transactions on your profile.',
            'tip' => 'The list on your profile is a record of your visits, not a receipt.',
        ],
        [
            'title' => 'Records & reminders',
            'body' => "The vet's notes and every vaccine go into your pet's record under My Pets. When a vaccine is coming due, we remind you.",
            'tip' => 'Only clinic staff can edit records, so they stay reliable. You can read them any time.',
        ],
    ];

    $faqs = [
        [
            'q' => 'How do I book an appointment?',
            'a' => 'Create a free account, open Services and choose what your pet needs. You will see the free slots for each day and can book in a couple of minutes.',
        ],
        [
            'q' => 'Can I cancel or reschedule online?',
            'a' => "Not yet. Please call us on {$phone} at least {$cancelHours} hours before your visit and we will free the slot or move you to another time.",
        ],
        [
            'q' => 'How far ahead can I book?',
            'a' => "Up to {$windowWeeks} weeks ahead. A slot closes for online booking once its start time has passed.",
        ],
        [
            'q' => 'What should I bring?',
            'a' => "Your pet's vaccination card or booklet, a list of current medicines and food brands, and a note of any recent changes in appetite, energy or sleep.",
        ],
        [
            'q' => "Can I edit my pet's medical records?",
            'a' => "No. Consultations and vaccines are written by the veterinarian so they stay accurate. You can read all of them under My Pets, and you can update your own details and your pet's photo.",
        ],
        [
            'q' => 'How much will a visit cost?',
            'a' => "It depends on your pet's breed, age and size and on any tests needed. We give you a quote at the visit, before diagnostics start. Afterwards the services and total are listed under Transactions on your profile.",
        ],
    ];

    $mapsUrl = \App\Support\Clinic::directionsUrl();
@endphp

<x-layouts.app title="About Us">

    {{-- ============ HERO ============ --}}
    <section class="border-b border-slate-300 bg-gradient-to-b from-brand-light via-white to-white">
        <div class="mx-auto grid max-w-6xl gap-12 px-6 py-20 lg:grid-cols-[1.5fr_1fr] lg:items-end">
            <div>
                <h1 class="text-brand-dark max-w-2xl text-4xl font-extrabold leading-[1.1] tracking-tight sm:text-5xl lg:text-6xl">Care for every pet in {{ config('clinic.city') }}, from the first vaccine to the senior check-up.</h1>
                <p class="mt-6 max-w-xl text-base leading-relaxed text-slate-600">
                    {{ config('clinic.name') }} is a neighborhood veterinary clinic. This website is how you book visits, keep your pet's records and see what each visit involved, all in one place.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('services') }}" class="rounded-md bg-accent px-8 py-4 text-xs font-bold uppercase tracking-wider text-white hover:bg-accent-dark">Book a visit</a>
                    @if ($team->isNotEmpty())
                        <a href="#team" class="rounded-md border border-brand px-8 py-4 text-xs font-bold uppercase tracking-wider hover:bg-brand-light/40">Meet the team</a>
                    @endif
                </div>
            </div>

            <div class="border-2 border-brand bg-white p-6">
                <p class="flex items-center gap-2.5 text-sm font-bold" aria-live="polite">
                    <span id="open-dot" class="size-2.5 shrink-0 rounded-full bg-slate-400"></span>
                    <span id="open-text">{{ $todayRow && $todayRow['open'] ? 'Open today ' . $todayRow['label'] : 'Closed today' }}</span>
                </p>
                <dl class="mt-6 space-y-5 text-sm">
                    <div>
                        <dt class="{{ $label }}">Find us</dt>
                        <dd class="mt-1.5 leading-relaxed">{{ config('clinic.address') }}</dd>
                    </div>
                    <div>
                        <dt class="{{ $label }}">Call</dt>
                        <dd class="mt-1.5"><a href="tel:{{ config('clinic.phone_link') }}" class="font-semibold underline underline-offset-4 hover:text-slate-600">{{ $phone }}</a></dd>
                    </div>
                </dl>
            </div>
        </div>
    </section>

    {{-- ============ NUMBERS (only real ones, hidden while the clinic has none) ============ --}}
    @if ($stats->isNotEmpty())
        <section class="border-b border-slate-300 bg-brand-light/40">
            <dl class="mx-auto max-w-6xl divide-y divide-slate-300 px-6 sm:flex sm:divide-x sm:divide-y-0">
                @foreach ($stats as $stat)
                    <div class="flex flex-col-reverse py-8 sm:flex-1 sm:px-8 sm:first:pl-0">
                        <dt class="mt-1 text-xs text-slate-500">{{ $stat['label'] }}</dt>
                        <dd class="text-4xl font-extrabold tabular-nums" data-count="{{ $stat['value'] }}">{{ number_format($stat['value']) }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif

    {{-- ============ HOW A VISIT WORKS (the interactive trail) ============ --}}
    <section id="visit" class="border-b border-slate-300">
        <div class="mx-auto max-w-6xl px-6 py-16">
            <h2 class="text-brand-dark text-3xl font-extrabold tracking-tight">How a visit works</h2>
            <p class="mt-3 max-w-lg text-sm leading-relaxed text-slate-500">Five steps from booking to records. Pick a step, or use the arrow keys, to follow your pet along the trail.</p>

            <div class="relative mt-10 pt-9" data-trail>
                {{-- the line and how far along it we are --}}
                <div class="absolute left-[10%] right-[10%] top-[calc(3.5rem-1px)] h-0.5 bg-slate-300" aria-hidden="true"></div>
                <div class="absolute left-[10%] top-[calc(3.5rem-1px)] h-0.5 bg-brand transition-[width] duration-500 motion-reduce:transition-none" style="width: 0%" data-fill aria-hidden="true"></div>

                {{-- the paw that walks the trail --}}
                <svg viewBox="0 0 24 24" class="pointer-events-none absolute top-0 size-6 -translate-x-1/2 fill-brand transition-[left] duration-500 motion-reduce:transition-none" style="left: 10%" data-paw aria-hidden="true">
                    <ellipse cx="12" cy="16.5" rx="5.2" ry="4.3"/>
                    <circle cx="4.8" cy="10.5" r="2.3"/>
                    <circle cx="9.6" cy="5.8" r="2.3"/>
                    <circle cx="14.4" cy="5.8" r="2.3"/>
                    <circle cx="19.2" cy="10.5" r="2.3"/>
                </svg>

                <div role="tablist" aria-label="Steps of a visit" class="relative grid grid-cols-5">
                    @foreach ($steps as $step)
                        <button type="button" role="tab" id="step-tab-{{ $loop->index }}" aria-controls="step-panel-{{ $loop->index }}"
                                aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? '0' : '-1' }}"
                                data-state="{{ $loop->first ? 'current' : 'todo' }}"
                                class="group flex flex-col items-center gap-2.5 px-1 text-center focus-visible:outline-none">
                            <span class="relative z-10 flex size-10 items-center justify-center rounded-full border-2 border-slate-300 bg-white text-sm font-bold text-slate-400 transition-colors group-hover:border-brand group-focus-visible:ring-2 group-focus-visible:ring-brand group-focus-visible:ring-offset-2 group-data-[state=current]:border-brand group-data-[state=current]:text-slate-900 group-data-[state=done]:border-brand group-data-[state=done]:bg-brand group-data-[state=done]:text-white">{{ $loop->iteration }}</span>
                            <span class="hidden text-xs font-semibold text-slate-400 group-data-[state=current]:text-slate-900 group-data-[state=done]:text-slate-900 sm:block">{{ $step['title'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="mt-8 border border-slate-300 bg-white">
                @foreach ($steps as $step)
                    <div id="step-panel-{{ $loop->index }}" role="tabpanel" aria-labelledby="step-tab-{{ $loop->index }}" data-step-panel class="grid gap-6 p-6 md:grid-cols-[1.3fr_1fr] md:p-8">
                        <div>
                            <h3 class="text-xl font-extrabold tracking-tight">{{ $loop->iteration }}. {{ $step['title'] }}</h3>
                            <p class="mt-3 max-w-lg text-sm leading-relaxed text-slate-600">{{ $step['body'] }}</p>
                        </div>
                        <p class="self-start border-l-2 border-brand bg-brand-light/40 px-4 py-3 text-xs leading-relaxed text-slate-600">{{ $step['tip'] }}</p>
                    </div>
                @endforeach

                <div class="flex items-center justify-between border-t border-slate-300 px-6 py-4 md:px-8">
                    <button type="button" data-step-prev class="rounded-md border border-brand px-5 py-2 text-[11px] font-bold uppercase tracking-wider hover:bg-brand-light/40 disabled:cursor-not-allowed disabled:border-slate-200 disabled:text-slate-300 disabled:hover:bg-white">Back</button>
                    <button type="button" data-step-next class="rounded-md bg-brand px-5 py-2 text-[11px] font-bold uppercase tracking-wider text-white hover:bg-brand-dark disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-400 disabled:hover:bg-slate-200">Next step</button>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ WHAT WE DO (real services, grouped by category) ============ --}}
    @if ($categories->isNotEmpty())
        <section class="border-b border-slate-300 bg-brand-light/40">
            <div class="mx-auto max-w-6xl px-6 py-16">
                <h2 class="text-brand-dark text-3xl font-extrabold tracking-tight">What we do</h2>
                <p class="mt-3 max-w-lg text-sm leading-relaxed text-slate-500">Every service below can be booked online. Open one to see what it includes.</p>

                <div role="tablist" aria-label="Service categories" class="mt-8 flex flex-wrap gap-2">
                    @foreach ($categories as $name => $items)
                        <button type="button" role="tab" id="cat-tab-{{ $loop->index }}" aria-controls="cat-panel-{{ $loop->index }}"
                                aria-selected="{{ $loop->first ? 'true' : 'false' }}" data-cat-tab
                                class="border border-slate-300 bg-white px-4 py-2 text-xs font-semibold hover:border-brand aria-selected:border-brand aria-selected:bg-brand aria-selected:text-white">{{ $name }}</button>
                    @endforeach
                </div>

                @foreach ($categories as $name => $items)
                    <div id="cat-panel-{{ $loop->index }}" role="tabpanel" aria-labelledby="cat-tab-{{ $loop->index }}" data-cat-panel class="mt-4 divide-y divide-slate-200 border border-slate-300 bg-white">
                        @foreach ($items as $service)
                            <div class="grid items-center gap-4 p-5 md:grid-cols-[1fr_auto]">
                                <div>
                                    <p class="text-sm font-bold">{{ $service['title'] }}</p>
                                    <p class="mt-1.5 max-w-xl text-xs leading-relaxed text-slate-500">{{ $service['blurb'] }}</p>
                                </div>
                                <div class="flex items-center gap-4 md:justify-end">
                                    <span class="text-xs text-slate-500">{{ $service['duration'] }}</span>
                                    <a href="{{ route('book.create', $service['slug']) }}" class="rounded-md border border-brand px-5 py-2 text-[11px] font-bold uppercase tracking-wider hover:bg-brand hover:text-white">Book</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ============ GOOD TO KNOW (FAQ) ============ --}}
    <section class="border-b border-slate-300">
        <div class="mx-auto grid max-w-6xl gap-10 px-6 py-16 lg:grid-cols-[1fr_1.6fr]">
            <div>
                <h2 class="text-brand-dark text-3xl font-extrabold tracking-tight">Good to know</h2>
                <p class="mt-3 max-w-xs text-sm leading-relaxed text-slate-500">Quick answers before your first visit. Still stuck? Call us on <a href="tel:{{ config('clinic.phone_link') }}" class="font-semibold underline underline-offset-4">{{ $phone }}</a>.</p>
            </div>

            <div class="divide-y divide-slate-300 border-y border-slate-300">
                @foreach ($faqs as $faq)
                    <div>
                        <h3>
                            <button type="button" id="faq-q-{{ $loop->index }}" aria-expanded="false" aria-controls="faq-a-{{ $loop->index }}" data-faq
                                    class="flex w-full items-center justify-between gap-6 py-5 text-left text-sm font-semibold hover:text-slate-600">
                                <span>{{ $faq['q'] }}</span>
                                <span class="relative size-3 shrink-0" aria-hidden="true">
                                    <span class="absolute inset-x-0 top-1/2 h-0.5 -translate-y-1/2 bg-current"></span>
                                    <span class="absolute inset-y-0 left-1/2 w-0.5 -translate-x-1/2 bg-current transition-transform duration-200 motion-reduce:transition-none" data-plus></span>
                                </span>
                            </button>
                        </h3>
                        <div id="faq-a-{{ $loop->index }}" role="region" aria-labelledby="faq-q-{{ $loop->index }}" data-faq-panel class="grid grid-rows-[1fr] transition-[grid-template-rows] duration-300 motion-reduce:transition-none">
                            <div class="overflow-hidden">
                                <p class="max-w-xl pb-5 text-sm leading-relaxed text-slate-600">{{ $faq['a'] }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============ TEAM (from the staff table: name and role only) ============ --}}
    @if ($team->isNotEmpty())
        <section id="team" class="border-b border-slate-300 bg-brand-light/40">
            <div class="mx-auto max-w-6xl px-6 py-16">
                <h2 class="text-brand-dark text-3xl font-extrabold tracking-tight">The people looking after your pet</h2>

                <ul class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($team as $member)
                        <li class="flex items-center gap-4 border border-slate-300 bg-white p-4">
                            <span class="flex size-12 shrink-0 items-center justify-center rounded-md bg-brand text-lg font-bold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($member->full_name, 0, 1)) }}</span>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold">{{ $member->full_name }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $member->role }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- ============ FIND US + HOURS ============ --}}
    <section class="border-b border-slate-300">
        <div class="mx-auto grid max-w-6xl gap-12 px-6 py-16 lg:grid-cols-2">
            <div>
                <h2 class="text-brand-dark text-3xl font-extrabold tracking-tight">Find us</h2>
                <p class="mt-4 max-w-sm text-sm leading-relaxed text-slate-600">{{ config('clinic.address') }}</p>
                <p class="mt-4 text-sm">Call <a href="tel:{{ config('clinic.phone_link') }}" class="font-semibold underline underline-offset-4 hover:text-slate-600">{{ $phone }}</a></p>
                <a href="{{ $mapsUrl }}" target="_blank" rel="noopener" class="mt-8 inline-block rounded-md border border-brand px-6 py-3 text-[11px] font-bold uppercase tracking-wider hover:bg-brand-light/40">Get directions</a>
            </div>

            <div>
                <h2 class="text-brand-dark text-sm font-bold">Opening hours</h2>
                <table class="mt-4 w-full border border-slate-300 text-left text-sm">
                    <tbody>
                        @foreach ($hours as $row)
                            <tr @class([
                                'border-b border-slate-200 last:border-0',
                                'bg-brand text-white' => $row['weekday'] === $todayWeekday,
                                'text-slate-400' => ! $row['open'] && $row['weekday'] !== $todayWeekday,
                            ])>
                                <th scope="row" class="px-4 py-3 font-semibold">
                                    {{ $row['day'] }}
                                    @if ($row['weekday'] === $todayWeekday)
                                        <span class="ml-2 text-[11px] font-normal opacity-70">Today</span>
                                    @endif
                                </th>
                                <td class="px-4 py-3 text-right">{{ $row['label'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                @if ($closures->isNotEmpty())
                    <p class="mt-4 text-xs leading-relaxed text-slate-500">Closed on: {{ $closures->implode(', ') }}.</p>
                @endif
            </div>
        </div>
    </section>

    {{-- ============ CTA ============ --}}
    <section class="bg-brand text-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-6 px-6 py-14">
            <div>
                <h2 class="text-3xl font-extrabold tracking-tight text-white">Ready when you are.</h2>
                <p class="mt-2 text-sm text-white/85">Pick a service and a time. It takes a couple of minutes.</p>
            </div>
            <a href="{{ route('services') }}" class="rounded-md bg-accent px-8 py-4 text-xs font-bold uppercase tracking-wider text-white shadow-md hover:bg-accent-dark">Book a visit</a>
        </div>
    </section>

    <script>
        (() => {
            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const clinic = @json($clock);

            /* ---------- Open / closed badge (uses the clinic's timezone, not the visitor's) ---------- */
            const dot = document.getElementById('open-dot');
            const text = document.getElementById('open-text');
            const toMinutes = (hhmm) => { const [h, m] = hhmm.split(':').map(Number); return h * 60 + m; };
            const clock = (hhmm) => new Date(2000, 0, 1, ...hhmm.split(':').map(Number)).toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' });
            const addDays = (iso, n) => { const d = new Date(iso + 'T00:00:00Z'); d.setUTCDate(d.getUTCDate() + n); return d.toISOString().slice(0, 10); };

            const clinicNow = () => {
                const parts = new Intl.DateTimeFormat('en-US', {
                    timeZone: clinic.tz, weekday: 'short', year: 'numeric', month: '2-digit', day: '2-digit',
                    hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
                }).formatToParts(new Date());
                const get = (type) => parts.find((p) => p.type === type).value;
                return {
                    date: get('year') + '-' + get('month') + '-' + get('day'),
                    weekday: { Mon: 1, Tue: 2, Wed: 3, Thu: 4, Fri: 5, Sat: 6, Sun: 7 }[get('weekday')],
                    minutes: (Number(get('hour')) % 24) * 60 + Number(get('minute')),
                };
            };

            const openStatus = () => {
                const now = clinicNow();
                const today = clinic.week[now.weekday];
                const closedToday = clinic.closed.includes(now.date) || !today || !today.open;

                if (!closedToday) {
                    if (now.minutes >= toMinutes(today.opens) && now.minutes < toMinutes(today.closes)) {
                        return { open: true, label: 'Open now, until ' + clock(today.closes) };
                    }
                    if (now.minutes < toMinutes(today.opens)) {
                        return { open: false, label: 'Closed, opens today at ' + clock(today.opens) };
                    }
                }

                for (let i = 1; i <= 14; i++) {
                    const weekday = ((now.weekday - 1 + i) % 7) + 1;
                    const hours = clinic.week[weekday];
                    if (hours && hours.open && !clinic.closed.includes(addDays(now.date, i))) {
                        return { open: false, label: 'Closed, opens ' + (i === 1 ? 'tomorrow' : clinic.days[weekday]) + ' at ' + clock(hours.opens) };
                    }
                }
                return { open: false, label: 'Closed' };
            };

            const paintStatus = () => {
                const s = openStatus();
                text.textContent = s.label;
                dot.className = 'size-2.5 shrink-0 rounded-full ' + (s.open ? 'bg-green-600' : 'bg-slate-400');
            };
            paintStatus();
            setInterval(paintStatus, 60000);

            /* ---------- Visit trail ---------- */
            const trail = document.querySelector('[data-trail]');
            if (trail) {
                const tabs = [...trail.querySelectorAll('[role="tab"]')];
                const panels = [...document.querySelectorAll('[data-step-panel]')];
                const fill = trail.querySelector('[data-fill]');
                const paw = trail.querySelector('[data-paw]');
                const prev = document.querySelector('[data-step-prev]');
                const next = document.querySelector('[data-step-next]');
                let current = 0;

                const go = (index, focus = false) => {
                    current = Math.max(0, Math.min(tabs.length - 1, index));
                    const along = (current / (tabs.length - 1)) * 80; // the line spans 80% of the width, starting at 10%
                    fill.style.width = along + '%';
                    paw.style.left = (10 + along) + '%';

                    tabs.forEach((tab, n) => {
                        tab.dataset.state = n < current ? 'done' : n === current ? 'current' : 'todo';
                        tab.setAttribute('aria-selected', String(n === current));
                        tab.tabIndex = n === current ? 0 : -1;
                    });
                    panels.forEach((panel, n) => { panel.hidden = n !== current; });
                    prev.disabled = current === 0;
                    next.disabled = current === tabs.length - 1;
                    if (focus) tabs[current].focus();
                };

                tabs.forEach((tab, n) => tab.addEventListener('click', () => go(n)));
                trail.addEventListener('keydown', (e) => {
                    if (e.key === 'ArrowRight') { e.preventDefault(); go(current + 1, true); }
                    if (e.key === 'ArrowLeft') { e.preventDefault(); go(current - 1, true); }
                });
                prev.addEventListener('click', () => go(current - 1));
                next.addEventListener('click', () => go(current + 1));
                go(0);
            }

            /* ---------- Service category tabs ---------- */
            const catTabs = [...document.querySelectorAll('[data-cat-tab]')];
            const catPanels = [...document.querySelectorAll('[data-cat-panel]')];
            const showCategory = (index, focus = false) => {
                catTabs.forEach((tab, n) => { tab.setAttribute('aria-selected', String(n === index)); tab.tabIndex = n === index ? 0 : -1; });
                catPanels.forEach((panel, n) => { panel.hidden = n !== index; });
                if (focus) catTabs[index].focus();
            };
            if (catTabs.length) {
                catTabs.forEach((tab, n) => {
                    tab.addEventListener('click', () => showCategory(n));
                    tab.addEventListener('keydown', (e) => {
                        if (e.key === 'ArrowRight') { e.preventDefault(); showCategory((n + 1) % catTabs.length, true); }
                        if (e.key === 'ArrowLeft') { e.preventDefault(); showCategory((n - 1 + catTabs.length) % catTabs.length, true); }
                    });
                });
                showCategory(0);
            }

            /* ---------- FAQ accordion (one open at a time; all answers stay readable without JavaScript) ---------- */
            const faqButtons = [...document.querySelectorAll('[data-faq]')];
            const setFaq = (button, open) => {
                const panel = document.getElementById(button.getAttribute('aria-controls'));
                button.setAttribute('aria-expanded', String(open));
                panel.classList.toggle('grid-rows-[1fr]', open);
                panel.classList.toggle('grid-rows-[0fr]', !open);
                panel.firstElementChild.inert = !open;
                button.querySelector('[data-plus]').classList.toggle('scale-y-0', open);
            };
            faqButtons.forEach((button) => {
                setFaq(button, false);
                button.addEventListener('click', () => {
                    const wasOpen = button.getAttribute('aria-expanded') === 'true';
                    faqButtons.forEach((other) => setFaq(other, false));
                    setFaq(button, !wasOpen);
                });
            });

            /* ---------- Count-up numbers ---------- */
            const counters = [...document.querySelectorAll('[data-count]')];
            const countUp = (el) => {
                const target = Number(el.dataset.count);
                if (reduceMotion || target < 2) return;
                const start = performance.now();
                const tick = (now) => {
                    const p = Math.min(1, (now - start) / 1200);
                    el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3))).toLocaleString('en-US');
                    if (p < 1) requestAnimationFrame(tick);
                };
                requestAnimationFrame(tick);
            };
            if ('IntersectionObserver' in window) {
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) { countUp(entry.target); observer.unobserve(entry.target); }
                    });
                }, { threshold: 0.6 });
                counters.forEach((c) => observer.observe(c));
            }
        })();
    </script>

</x-layouts.app>
