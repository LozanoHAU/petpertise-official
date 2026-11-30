<x-layouts.app title="Home">

    {{-- ============ HERO ============ --}}
    <section class="border-b border-slate-300">
        <div class="mx-auto grid max-w-6xl items-center gap-10 px-6 py-16 lg:grid-cols-[1.2fr_1fr]">
            <div>
                <p class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <span class="inline-block size-2.5 border border-slate-400"></span>
                    Loving care your pets deserve, right in the heart of Mabalacat!
                </p>

                <h1 class="mt-4 text-4xl font-extrabold leading-tight tracking-tight md:text-5xl">
                    Here At Mabalacat Pet Veterinary Clinic
                </h1>

                <div class="mt-8 flex gap-3 border-b border-slate-200 pb-4">
                    <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Address</p>
                        <p class="mt-1 text-sm">PELCO Mabalacat, beside Puregold Mabalacat, MacArthur Highway, Mabalacat, Pampanga</p>
                    </div>
                </div>

                <div class="mt-4 grid gap-6 border-b border-slate-200 pb-4 sm:grid-cols-2">
                    <div class="flex gap-3">
                        <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z"/></svg>
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Inquiries &amp; Appointments</p>
                            <p class="mt-1 text-sm font-bold">(0919) 256-1124</p>
                            <p class="mt-2 text-sm font-bold">www.facebook.com/petclinic07</p>
                        </div>
                    </div>

                    <div class="flex gap-3">
                        <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Clinic Hours</p>
                            <p class="mt-1 text-sm">8:00 AM to 5:00 PM, Mondays to Saturdays</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Quick actions panel --}}
            <div class="space-y-4 border border-slate-300 bg-slate-100 p-10">
                <a href="tel:+639192561124" class="flex items-center justify-center gap-2 rounded-sm bg-slate-900 px-6 py-4 text-xs font-bold uppercase tracking-wider text-white hover:bg-slate-800">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z"/></svg>
                    Call Us
                </a>
                <a href="#map" class="flex items-center justify-center gap-2 rounded-sm border border-slate-900 bg-white px-6 py-4 text-xs font-bold uppercase tracking-wider hover:bg-slate-50">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3 11 19-9-9 19-2-8-8-2Z"/></svg>
                    Get Directions
                </a>
            </div>
        </div>
    </section>

    {{-- ============ HIGHLIGHTS (3 image cards) ============ --}}
    <section class="border-b border-slate-300 bg-slate-50">
        <div class="mx-auto grid max-w-6xl gap-8 px-6 py-12 md:grid-cols-3">
            @foreach ([
                'Led by Dr. Vet, delivering compassionate, personalized treatment tailored to your pet\'s exact needs.',
                'Everything under one roof—from consultations and vaccinations to grooming and surgical care.',
                'Convenient access to care whenever your pet needs immediate attention or routine check-ups.',
            ] as $caption)
                <figure>
                    <x-image-placeholder class="aspect-[16/10]" />
                    <figcaption class="mt-3 text-xs leading-relaxed text-slate-500">{{ $caption }}</figcaption>
                </figure>
            @endforeach
        </div>
    </section>

    {{-- ============ LATEST ADVISORIES (only shown when staff have published some) ============ --}}
    @if (($latestPosts ?? collect())->isNotEmpty())
        <section class="border-b border-slate-300">
            <div class="mx-auto max-w-6xl px-6 py-16">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Disease Updates</p>
                        <h2 class="mt-2 text-3xl font-extrabold tracking-tight">Latest Advisories</h2>
                    </div>
                    <a href="{{ route('posts.index') }}" class="text-xs font-bold uppercase tracking-wider underline underline-offset-4 hover:text-slate-600">View all</a>
                </div>

                <div class="mt-8 grid gap-6 md:grid-cols-3">
                    @foreach ($latestPosts as $p)
                        <a href="{{ route('posts.show', $p) }}" class="group flex flex-col border border-slate-300 bg-white hover:border-slate-900">
                            @if ($p->thumbnail_url)
                                <img src="{{ $p->thumbnail_url }}" alt="" loading="lazy" class="aspect-[16/10] w-full border-b border-slate-200 object-cover">
                            @else
                                <div class="flex aspect-[16/10] w-full items-center justify-center border-b border-slate-200 bg-slate-100 text-slate-400" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" class="size-10 fill-none stroke-current stroke-[1.5]"><path d="M20 13c0 5-3.5 7.5-7.7 8.9a1 1 0 0 1-.6 0C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.2-2.7a1.2 1.2 0 0 1 1.6 0C14.5 3.8 17 5 19 5a1 1 0 0 1 1 1Z"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
                                </div>
                            @endif
                            <div class="flex flex-1 flex-col p-5">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ $p->date_posted->format('M j, Y') }}</p>
                                <h3 class="mt-2 font-bold leading-snug group-hover:underline group-hover:underline-offset-4">{{ $p->title }}</h3>
                                @if (filled($p->body_text))
                                    <p class="mt-2 text-sm leading-relaxed text-slate-500">{{ $p->excerpt }}</p>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ============ OUR STORY ============ --}}
    <section id="about" class="border-b border-slate-300">
        <div class="mx-auto grid max-w-6xl items-center gap-12 px-6 py-20 lg:grid-cols-[1.6fr_1fr]">
            <div>
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Our Story</p>
                <h2 class="mt-2 text-3xl font-extrabold tracking-tight">You Can Count On US</h2>
                <p class="mt-6 max-w-2xl leading-relaxed">
                    At Mabalacat Pet Clinic, your pet's health and happiness are our top priorities. Led by our attentive team, we offer gentle, professional care in a warm and friendly environment. Whether it's a routine physical exam, protective immunization, or an urgent medical concern, we are here to support your pet every step of the way.
                </p>
                <p class="mt-4 max-w-2xl text-sm leading-relaxed text-slate-500">
                    Mabalacat Pet Clinic incorporates top-tier veterinary technologies with a seasoned professional to handle everything from routine check-ups to surgical needs.
                </p>
            </div>

            <x-image-placeholder class="aspect-[4/5]" />
        </div>
    </section>

    {{-- ============ WHAT WE OFFER ============ --}}
    <section id="services" class="border-b border-slate-300 bg-slate-50">
        <div class="mx-auto max-w-6xl px-6 py-20">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">What We Do</p>
            <h2 class="mt-2 text-3xl font-extrabold tracking-tight">What Do We Offer</h2>

            <div class="mt-10 grid items-start gap-6 lg:grid-cols-[1.6fr_1fr]">
                <div class="space-y-4">
                    @foreach ([
                        ['Comprehensive Health Consultations', 'Thorough physical assessments to catch ailments early—treating skin issues, viral infections, ear mites, parvovirus, and injuries'],
                        ['Vital Vaccinations & Deworming', 'Protect your furry companions against severe diseases with safe, routine immunization and parasite control.'],
                        ['Pampering Pet Grooming', 'Keep your pet fresh and healthy with expert baths, hair trims, and nail clipping'],
                        ['Professional Veterinary Surgery', 'Dependable surgical procedures performed with precision, care, and a gentle touch'],
                    ] as [$title, $body])
                        <div class="border border-slate-300 bg-white px-5 py-4">
                            <p class="flex items-center gap-2 text-sm font-semibold">
                                <span class="inline-block size-2 bg-slate-400"></span>
                                {{ $title }}
                            </p>
                            <p class="mt-1.5 text-sm leading-relaxed text-slate-500">{{ $body }}</p>
                        </div>
                    @endforeach
                </div>

                <aside class="border-2 border-slate-900 bg-white p-6">
                    <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 13c0 5-3.5 7.5-7.7 8.9a1 1 0 0 1-.6 0C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.2-2.7a1.2 1.2 0 0 1 1.6 0C14.5 3.8 17 5 19 5a1 1 0 0 1 1 1Z"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
                        Care Beyond Our Doors
                    </p>
                    <h3 class="mt-4 text-lg font-bold leading-snug">Need Laboratory Tests or Specialty Medications? We've Got You Covered!</h3>
                    <p class="mt-3 text-sm leading-relaxed text-slate-500">
                        Your pet's health journey doesn't stop here! Whenever your pet needs advanced diagnostic imaging, full lab panels, or hard-to-find maintenance medicine, we guide you every step of the way.
                    </p>

                    <ul class="mt-5 space-y-3 text-sm font-semibold">
                        @foreach (['Seamless Diagnostic Network', 'Hassle-Free Prescriptions', 'Continuity of Care'] as $item)
                            <li class="flex items-center gap-2">
                                <span class="inline-block size-2 bg-slate-900"></span>{{ $item }}
                            </li>
                        @endforeach
                    </ul>

                    <p class="mt-6 border-t border-slate-300 pt-4 text-[11px] italic leading-relaxed text-slate-500">
                        * Our priority is getting your pet the exact care they need as efficiently as possible
                    </p>
                </aside>
            </div>
        </div>
    </section>

    {{-- ============ CTA + MAP ============ --}}
    <section id="map" class="border-b border-slate-300">
        <div class="mx-auto max-w-6xl px-6 py-20">
            <h2 class="text-center text-3xl font-extrabold tracking-tight">Ready to Give Your Pet the Best Care?</h2>

            <div class="mt-14 grid gap-10 lg:grid-cols-[1fr_1.5fr]">
                <div class="space-y-8">
                    @foreach ([
                        ['Send us a Message', 'Online Inquiry Form', '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>'],
                        ['Call Us Today', 'Direct Trunk Lines', '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z"/>'],
                        ['Follow Us', '@vetsinpractice.ph', '<path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><path d="m16 6-4-4-4 4"/><path d="M12 2v13"/>'],
                    ] as [$title, $sub, $iconPath])
                        <a href="#" class="flex flex-col items-center border border-slate-300 bg-white px-6 py-8 text-center hover:bg-slate-50">
                            <span class="flex size-10 items-center justify-center rounded-full bg-slate-100">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! $iconPath !!}</svg>
                            </span>
                            <span class="mt-3 text-sm font-bold">{{ $title }}</span>
                            <span class="mt-1 text-xs text-slate-500">{{ $sub }}</span>
                        </a>
                    @endforeach
                </div>

                {{-- Static map placeholder. Swap for Leaflet/Google Maps later. --}}
                <div class="relative min-h-96 overflow-hidden border border-slate-300 bg-slate-200">
                    <div class="absolute inset-0 grid grid-cols-3 grid-rows-3">
                        @for ($i = 0; $i < 9; $i++)
                            <div class="border border-slate-300/60"></div>
                        @endfor
                    </div>

                    {{-- Roads --}}
                    <div class="absolute top-0 left-[38%] h-full w-5 -rotate-6 bg-white"></div>
                    <div class="absolute top-[45%] left-0 h-4 w-full rotate-[14deg] bg-white"></div>

                    {{-- Labels --}}
                    <span class="absolute top-[14%] left-[12%] border border-slate-300 bg-white px-2 py-0.5 text-[10px] font-semibold">Barangay Dau</span>
                    <span class="absolute top-[34%] right-[22%] border border-slate-300 bg-white px-2 py-0.5 text-[10px] font-semibold">San Joaquin</span>
                    <span class="absolute bottom-[26%] left-[34%] border border-slate-300 bg-white px-2 py-0.5 text-[10px] font-semibold">Lakandula</span>

                    {{-- Pins --}}
                    @foreach ([['1', 'top-[48%] left-[34%]'], ['2', 'top-[56%] right-[24%]'], ['3', 'bottom-[30%] left-[44%]']] as [$n, $pos])
                        <span class="absolute {{ $pos }} flex items-center gap-1 rounded-full bg-slate-900 px-2 py-1 text-[10px] font-bold text-white">
                            <svg class="size-3" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a8 8 0 0 0-8 8c0 6 8 12 8 12s8-6 8-12a8 8 0 0 0-8-8Zm0 11a3 3 0 1 1 0-6 3 3 0 0 1 0 6Z"/></svg>{{ $n }}
                        </span>
                    @endforeach

                    {{-- Zoom controls --}}
                    <div class="absolute top-3 right-3 flex flex-col border border-slate-300 bg-white text-sm font-bold">
                        <span class="flex size-7 items-center justify-center border-b border-slate-300">+</span>
                        <span class="flex size-7 items-center justify-center">-</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

</x-layouts.app>
