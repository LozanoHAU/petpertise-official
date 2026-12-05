@php
    $services = [
        [
            'title' => 'Consultations & Treatments',
            'label' => 'Diagnostics Lab Suite',
            'intro' => [
                'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.',
                'Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.',
                'Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur.',
            ],
            'points' => [
                'Expert evaluation of lethargy, appetite loss, skin itching, digestive issues, and discharge.',
                'Effective treatment protocols for dermatitis, ear mites, viral/bacterial infections, parvovirus, and bite wounds.',
                'Tailored treatment plans administered directly.',
            ],
        ],
        [
            'title' => 'Preventative & Immunization Care',
            'label' => 'Vaccination Room',
            'intro' => [
                'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.',
                'Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.',
                'Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur.',
            ],
            'points' => [
                'Core and optional vaccinations scheduled around your pet\'s age and lifestyle.',
                'Routine deworming and parasite protection (fleas, ticks, heartworm).',
                'Official pet vaccination card issued after every visit.',
            ],
        ],
        [
            'title' => 'Veterinary Surgery',
            'label' => 'Surgical Suite',
            'intro' => [
                'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.',
                'Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.',
                'Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur.',
            ],
            'points' => [
                'Spay and neuter procedures performed with a gentle touch.',
                'Soft-tissue surgeries, wound repair, and mass removal.',
                'Pre-operative assessment and attentive post-operative care instructions.',
            ],
        ],
        [
            'title' => 'Professional Pet Grooming',
            'label' => 'Grooming Station',
            'intro' => [
                'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.',
                'Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.',
                'Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur.',
            ],
            'points' => [
                'Refreshing baths and breed-appropriate hair trims.',
                'Nail clipping and gentle ear cleaning.',
                'Best scheduled before vaccination, or about 3 days after.',
            ],
        ],
    ];
    $pillars = [
        ['title' => 'Expert Health Exams', 'body' => 'Thorough physical check-ups to detect and manage ailments early—from skin conditions to viral infections.'],
        ['title' => '360° Diagnostic Network', 'body' => 'Immediate connection to top regional labs and ultrasound centers whenever advanced imaging or deep testing is required.'],
        ['title' => 'Vaccinations & Parasite Protection', 'body' => 'Core vaccines, deworming, and flea and tick prevention scheduled around your pet\'s age and lifestyle.'],
        ['title' => 'Prescription & Pharmacy Guidance', 'body' => 'Clear written prescriptions and personalized direction for specialized or hard-to-find maintenance medications.'],
        ['title' => 'Gentle Surgical Care', 'body' => 'Safe and reliable surgical procedures performed with a gentle touch.'],
        ['title' => 'Pampering Grooming Services', 'body' => 'Refreshing baths, hair trims, nail clipping, and ear cleaning to keep your pet looking and feeling great.'],
    ];

    $faqs = [
        ['q' => 'How do I schedule a visit or consultation?', 'a' => 'You can reserve your spot directly on this website. Simply choose your preferred date and time, select your service (consultation, vaccination, or grooming), and receive instant confirmation. Walk-ins and direct Facebook messages are always welcome, too!'],
        ['q' => 'How do I keep track of my pet\'s vaccination schedule?', 'a' => 'After every vaccination or deworming session, we issue an official pet vaccination card. Keep this card handy—it serves as your pet\'s complete, portable health history for all future visits!'],
        ['q' => 'How do I reschedule or cancel my appointment?', 'a' => 'You can modify your booking up to 24 hours in advance by calling/messaging our desk directly.'],
        ['q' => 'Should my pet get groomed before or after their vaccination?', 'a' => 'We recommend scheduling grooming before vaccination! If your pet has just been vaccinated, we advise waiting around 3 days before their grooming session to ensure they are fully rested and comfortable.'],
    ];
@endphp

<x-layouts.app title="Services">

    {{-- Hero --}}
    <section class="border-b border-slate-200 bg-gradient-to-b from-brand-light via-white to-white">
        <div class="mx-auto grid max-w-[74rem] items-center gap-12 px-6 py-24 lg:grid-cols-[1.15fr_1fr] lg:px-10">
            <div>
                <h1 class="text-4xl font-bold leading-tight tracking-tight text-brand-dark sm:text-5xl">Compassionate Care for Every Stage of Your Pet's Life</h1>
                <p class="mt-6 max-w-xl leading-relaxed text-slate-600">We provide gentle, high-quality primary care and personalized attention for your beloved pets. From routine consultations and preventative treatments to grooming and surgery, our dedication is to support your pet's health and happiness.</p>
            </div>

            <aside class="border-2 border-brand bg-brand-light/40 p-7">
                <p class="text-xs font-semibold uppercase tracking-wide text-accent">Your Assigned Clinic</p>
                <h2 class="mt-1 text-xl font-bold text-brand-dark">{{ config('clinic.name') }}</h2>
                <hr class="my-5 border-slate-300">

                <dl class="space-y-5 text-sm">
                    <div class="flex gap-3">
                        <svg class="mt-0.5 size-4 shrink-0 text-slate-900" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                        <div>
                            <dt class="text-xs font-semibold uppercase text-slate-600">Address</dt>
                            <dd class="mt-0.5 text-slate-900">{{ config('clinic.address') }}</dd>
                        </div>
                    </div>
                    <div class="flex gap-3">
                        <svg class="mt-0.5 size-4 shrink-0 text-slate-900" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 10a16 16 0 0 0 6 6l1.4-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/></svg>
                        <div>
                            <dt class="text-xs font-semibold uppercase text-slate-600">Inquiries &amp; Appointments</dt>
                            <dd class="mt-0.5 text-base font-semibold text-slate-900"><a href="tel:{{ config('clinic.phone_link') }}">{{ config('clinic.phone') }}</a></dd>
                        </div>
                    </div>
                    <div class="flex gap-3">
                        <svg class="mt-0.5 size-4 shrink-0 text-slate-900" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                        <div>
                            <dt class="text-xs font-semibold uppercase text-slate-600">Clinic Hours</dt>
                            <dd class="mt-0.5 text-slate-900">{{ \App\Support\Clinic::hoursSummary() }}</dd>
                        </div>
                    </div>
                    <div class="flex gap-3">
                        <svg class="mt-0.5 size-4 shrink-0 text-slate-900" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>
                        <div>
                            <dt class="text-xs font-semibold uppercase text-slate-600">Facebook</dt>
                            <dd class="mt-0.5 font-semibold text-slate-900"><a href="{{ config('clinic.facebook') }}" target="_blank" rel="noopener">{{ config('clinic.facebook_label') }}</a></dd>
                        </div>
                    </div>
                </dl>
            </aside>
        </div>
    </section>
    <section class="border-b border-slate-200 bg-brand-light/40">
        <div class="mx-auto max-w-[78rem] px-6 py-20 lg:px-10">
            <p class="text-xs font-semibold uppercase tracking-wide text-accent">Clinic Capabilities</p>
            <h2 class="mt-2 text-3xl font-bold tracking-tight text-brand-dark">Our Veterinary Services</h2>
            <p class="mt-2 text-slate-600">Below is a comprehensive guide to the physical and technical capabilities available.</p>

            <div class="mt-10 grid border border-slate-300 bg-white lg:grid-cols-[21rem_1fr]" data-service-tabs>
                {{-- Tab list --}}
                <div class="flex flex-col self-start lg:self-stretch lg:border-r lg:border-slate-300" role="tablist" aria-orientation="vertical">
                    @foreach ($services as $i => $service)
                        <button
                            type="button"
                            role="tab"
                            id="service-tab-{{ $i }}"
                            aria-controls="service-panel-{{ $i }}"
                            aria-selected="{{ $i === 0 ? 'true' : 'false' }}"
                            data-tab="{{ $i }}"
                            class="border-b border-l-8 border-b-slate-300 border-l-transparent px-6 py-5 text-left text-slate-700 hover:bg-brand-light/40 aria-selected:border-l-slate-500 aria-selected:font-semibold aria-selected:text-slate-900"
                        >{{ $service['title'] }}</button>
                    @endforeach
                    <div class="hidden flex-1 lg:block"></div>
                </div>

                {{-- Panels --}}
                <div class="bg-brand-light/70">
                    @foreach ($services as $i => $service)
                        <div
                            role="tabpanel"
                            id="service-panel-{{ $i }}"
                            aria-labelledby="service-tab-{{ $i }}"
                            data-panel="{{ $i }}"
                            @class(['grid gap-10 p-8 lg:grid-cols-2 lg:p-10', 'hidden' => $i !== 0])
                        >
                            <div>
                                <div class="flex items-center gap-5">
                                    <div class="size-20 shrink-0 overflow-hidden rounded-full"><x-image-placeholder class="h-full rounded-full" /></div>
                                    <h2 class="text-brand-dark border-b border-slate-400 pb-3 text-2xl font-bold leading-tight text-slate-600">{{ $service['title'] }}</h2>
                                </div>

                                <div class="mt-8 space-y-3 text-sm leading-relaxed text-slate-600">
                                    @foreach ($service['intro'] as $line)
                                        <p>{{ $line }}</p>
                                    @endforeach
                                </div>

                                <ul class="mt-8 space-y-6">
                                    @foreach ($service['points'] as $point)
                                        <li class="flex items-start gap-4">
                                            <span class="mt-1 size-8 shrink-0 rounded-full bg-slate-300"></span>
                                            <span class="text-slate-600">{{ $point }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>

                            <div class="flex flex-col">
                                <div class="flex min-h-80 flex-1 flex-col items-center border border-slate-300 bg-white p-4">
                                    <svg class="size-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/></svg>
                                    <p class="mt-1 text-xs font-semibold uppercase text-slate-800">{{ $service['label'] }}</p>
                                </div>

                                @php($bookable = collect(config('clinic.services'))->where('category', $service['title']))
                                <div class="mt-6">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-700">Book online</p>
                                    <div class="mt-3 space-y-2">
                                        @foreach ($bookable as $slug => $bookableService)
                                            <a href="{{ route('book.create', $slug) }}" class="flex items-center justify-between bg-brand-dark px-5 py-3 text-sm font-semibold text-white hover:bg-brand-dark">
                                                <span>{{ $bookableService['title'] }}</span>
                                                <span aria-hidden="true">→</span>
                                            </a>
                                        @endforeach
                                    </div>
                                    <p class="mt-4 text-xs text-slate-600">Prefer to talk to someone? Call <a href="tel:{{ config('clinic.phone_link') }}" class="font-semibold text-slate-900 underline">{{ config('clinic.phone') }}</a>.</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Comprehensive Primary Care --}}
    <section class="bg-white">
        <div class="mx-auto max-w-[78rem] px-6 py-20 lg:px-10">
            <p class="text-xs font-semibold uppercase tracking-wide text-accent">Standards of Medical Excellence</p>
            <h2 class="mt-2 text-3xl font-bold tracking-tight text-brand-dark">Comprehensive Primary Care</h2>
            <p class="mt-2 text-slate-600">Our clinic focuses on six vital pillars of day-to-day pet wellness. Here is what to expect during a medical visit:</p>

            <dl class="mt-10 grid gap-x-16 gap-y-8 md:grid-cols-2">
                @foreach ($pillars as $pillar)
                    <div>
                        <dt class="font-semibold text-slate-900">{{ $pillar['title'] }}</dt>
                        <dd class="mt-1 text-sm leading-relaxed text-slate-600">{{ $pillar['body'] }}</dd>
                    </div>
                @endforeach
            </dl>

            <h3 class="mt-16 text-2xl font-bold tracking-tight text-slate-900">Frequently Asked Questions</h3>

            <div class="mt-6 space-y-4">
                @foreach ($faqs as $faq)
                    <details class="group border border-slate-300 bg-white" open>
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 font-semibold text-slate-900 [&::-webkit-details-marker]:hidden">
                            {{ $faq['q'] }}
                            <svg class="size-4 shrink-0 text-slate-500 transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </summary>
                        <p class="px-5 pb-5 text-sm leading-relaxed text-slate-600">{{ $faq['a'] }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    <script>
        document.querySelectorAll('[data-service-tabs]').forEach((root) => {
            const tabs = root.querySelectorAll('[data-tab]');
            const panels = root.querySelectorAll('[data-panel]');

            tabs.forEach((tab) => {
                tab.addEventListener('click', () => {
                    tabs.forEach((t) => t.setAttribute('aria-selected', t === tab ? 'true' : 'false'));
                    panels.forEach((p) => p.classList.toggle('hidden', p.dataset.panel !== tab.dataset.tab));
                });
            });
        });
    </script>
</x-layouts.app>
