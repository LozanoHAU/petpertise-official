@php
    $inputClass = 'mt-1.5 w-full rounded-sm border border-slate-300 bg-white px-3.5 py-3 text-sm placeholder:text-slate-400 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900';
    $labelClass = 'block text-[11px] font-bold uppercase tracking-wider text-slate-500';
@endphp

<x-layouts.staff title="Staff Sign In" :nav="false">
    <section class="border-b border-slate-300 bg-slate-50">
        <div class="mx-auto grid max-w-6xl gap-10 px-6 py-16 lg:grid-cols-[1fr_1.1fr] lg:items-stretch">

            {{-- Left: brand panel --}}
            <aside class="hidden flex-col justify-between border border-slate-300 bg-slate-900 p-10 text-white lg:flex">
                <div>
                    <span class="flex size-10 items-center justify-center rounded-md border-2 border-white text-lg font-bold">P</span>
                    <p class="mt-10 text-[11px] font-bold uppercase tracking-wider text-slate-400">Petpertise &middot; Staff portal</p>
                    <h2 class="mt-3 text-3xl font-extrabold leading-tight tracking-tight">
                        Everything the clinic needs for the day, in one place.
                    </h2>
                    <p class="mt-4 max-w-sm text-sm leading-relaxed text-slate-300">
                        Sign in with your staff account to see today's appointments and the latest bookings from pet owners.
                    </p>
                </div>

                <p class="mt-10 text-xs text-slate-400">Staff accounts are created by the clinic. There is no public sign up.</p>
            </aside>

            {{-- Right: form card --}}
            <div class="border border-slate-300 bg-white p-8 sm:p-10">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Staff access only</p>
                <h1 class="mt-2 text-3xl font-extrabold tracking-tight">Staff sign in</h1>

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
                        <input type="checkbox" name="remember" class="size-4 rounded-sm border-slate-300 accent-slate-900">
                        Remember me
                    </label>

                    <button type="submit" class="w-full rounded-sm bg-slate-900 px-6 py-4 text-xs font-bold uppercase tracking-wider text-white hover:bg-slate-800">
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
