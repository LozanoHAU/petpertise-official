@php
    $inputClass = 'mt-1.5 w-full rounded-md border border-slate-300 bg-white px-3.5 py-3 text-sm placeholder:text-slate-400 focus:border-brand focus:outline-none focus:ring-1 focus:ring-brand';
    $labelClass = 'block text-[11px] font-bold uppercase tracking-wider text-slate-500';
@endphp

<x-layouts.staff title="Staff Sign In" :nav="false">
    <section class="border-b border-slate-300 bg-brand-light/40">
        <div class="mx-auto grid max-w-6xl gap-10 px-6 py-16 lg:grid-cols-[1fr_1.1fr] lg:items-stretch">

            {{-- Left: brand panel --}}
            <aside class="relative isolate hidden flex-col justify-between overflow-hidden rounded-lg bg-brand-gradient p-10 text-white shadow-lg lg:flex">
                <div class="paw-pattern absolute inset-0 -z-10 text-white/[0.08]" aria-hidden="true"></div>
                <div>
                    <img src="{{ asset(config('clinic.logo')) }}" alt="" class="h-12 w-auto rounded-md bg-white p-1">
                    <p class="mt-10 text-[11px] font-bold uppercase tracking-wider text-white/75">{{ config('clinic.name') }} &middot; Staff portal</p>
                    <h2 class="text-white mt-3 text-3xl font-extrabold leading-tight tracking-tight">
                        Everything the clinic needs for the day, in one place.
                    </h2>
                    <p class="mt-4 max-w-sm text-sm leading-relaxed text-white/85">
                        Sign in with your staff account to see today's appointments and the latest bookings from pet owners.
                    </p>
                </div>

                <p class="mt-10 text-xs text-white/70">Staff accounts are created by the clinic. There is no public sign up.</p>
            </aside>

            {{-- Right: form card --}}
            <div class="border border-slate-300 bg-white p-8 sm:p-10">
                <p class="text-[11px] font-bold uppercase tracking-wider text-accent">Staff access only</p>
                <h1 class="text-brand-dark mt-2 text-3xl font-extrabold tracking-tight">Staff sign in</h1>

                <form method="POST" action="{{ route('staff.login.store') }}" class="mt-8 space-y-5">
                    @csrf

                    <div>
                        <label for="staff-email" class="{{ $labelClass }}">Email</label>
                        <input id="staff-email" type="email" name="email" value="{{ old('email') }}" placeholder="you@clinic.com" autocomplete="email" autofocus class="{{ $inputClass }}">
                        <x-field-error bag="login" field="email" />
                    </div>

                    <div>
                        <label for="staff-password" class="{{ $labelClass }}">Password</label>
                        <input id="staff-password" type="password" name="password" placeholder="Enter your password" autocomplete="current-password" class="{{ $inputClass }}">
                        <x-field-error bag="login" field="password" />
                    </div>

                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="remember" class="size-4 rounded-md border-slate-300 accent-brand">
                        Remember me
                    </label>

                    <button type="submit" class="w-full rounded-md bg-brand px-6 py-4 text-xs font-bold uppercase tracking-wider text-white hover:bg-brand-dark">
                        Sign In
                    </button>
                </form>

                <p class="mt-6 text-center text-sm text-slate-500">
                    Pet owner?
                    <a href="{{ route('login') }}" class="font-bold text-slate-900 underline underline-offset-4">Sign in here</a>
                </p>
            </div>
        </div>
    </section>
</x-layouts.staff>
