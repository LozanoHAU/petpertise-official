@php
    // 'signin' or 'signup'. Passed in from the route so /login and /register open the right tab.
    $mode = $mode ?? 'signin';

    $inputClass = 'mt-1.5 w-full rounded-sm border border-slate-300 bg-white px-3.5 py-3 text-sm placeholder:text-slate-400 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900';
    $labelClass = 'block text-[11px] font-bold uppercase tracking-wider text-slate-500';
@endphp

<x-layouts.app :title="$mode === 'signup' ? 'Sign Up' : 'Sign In'">
    <section id="auth-page" data-mode="{{ $mode }}" class="border-b border-slate-300 bg-slate-50">
        <div class="mx-auto grid max-w-6xl gap-10 px-6 py-16 lg:grid-cols-[1fr_1.1fr] lg:items-stretch">

            {{-- Left: brand panel --}}
            <aside class="hidden flex-col justify-between border border-slate-300 bg-slate-900 p-10 text-white lg:flex">
                <div>
                    <span class="flex size-10 items-center justify-center rounded-md border-2 border-white text-lg font-bold">P</span>
                    <p class="mt-10 text-[11px] font-bold uppercase tracking-wider text-slate-400">Petpertise &middot; Mabalacat Pet Clinic</p>
                    <h2 class="mt-3 text-3xl font-extrabold leading-tight tracking-tight">
                        Your pet's health records, all in one place.
                    </h2>
                    <p class="mt-4 max-w-sm text-sm leading-relaxed text-slate-300">
                        Create an account to register your pets, keep track of their visits, and stay connected with the clinic.
                    </p>
                </div>

                <ul class="mt-10 space-y-3 text-sm font-semibold">
                    @foreach (['Register and manage your pets', 'View clinic posts and events', 'Quick access to clinic contact details'] as $item)
                        <li class="flex items-center gap-2">
                            <span class="inline-block size-2 bg-white"></span>{{ $item }}
                        </li>
                    @endforeach
                </ul>
            </aside>

            {{-- Right: form card --}}
            <div class="border border-slate-300 bg-white p-8 sm:p-10">

                {{-- Toggle --}}
                <div class="grid grid-cols-2 border border-slate-300 p-1 text-xs font-bold uppercase tracking-wider" role="tablist">
                    <button type="button" role="tab" data-tab="signin"
                        @class([
                            'rounded-sm px-4 py-3 transition-colors',
                            'bg-slate-900 text-white' => $mode === 'signin',
                            'text-slate-500 hover:text-slate-900' => $mode !== 'signin',
                        ])>Sign In</button>
                    <button type="button" role="tab" data-tab="signup"
                        @class([
                            'rounded-sm px-4 py-3 transition-colors',
                            'bg-slate-900 text-white' => $mode === 'signup',
                            'text-slate-500 hover:text-slate-900' => $mode !== 'signup',
                        ])>Sign Up</button>
                </div>

                {{-- ============ SIGN IN ============ --}}
                <div data-panel="signin" @class(['hidden' => $mode !== 'signin'])>
                    <p class="mt-8 text-[11px] font-bold uppercase tracking-wider text-slate-500">Welcome back</p>
                    <h1 class="mt-2 text-3xl font-extrabold tracking-tight">Sign in to your account</h1>

                    <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-5">
                        @csrf

                        <div>
                            <label for="signin-email" class="{{ $labelClass }}">Email</label>
                            <input id="signin-email" type="email" name="email" value="{{ $mode === 'signin' ? old('email') : '' }}" placeholder="you@example.com" autocomplete="email" class="{{ $inputClass }}">
                            <x-field-error bag="login" field="email" />
                        </div>

                        <div>
                            <label for="signin-password" class="{{ $labelClass }}">Password</label>
                            <input id="signin-password" type="password" name="password" placeholder="Enter your password" autocomplete="current-password" class="{{ $inputClass }}">
                            <x-field-error bag="login" field="password" />
                        </div>

                        <div class="flex items-center justify-between text-sm">
                            <label class="flex items-center gap-2 text-slate-600">
                                <input type="checkbox" name="remember" class="size-4 rounded-sm border-slate-300 accent-slate-900">
                                Remember me
                            </label>
                            <a href="#" class="font-semibold underline underline-offset-4 hover:text-slate-600">Forgot password?</a>
                        </div>

                        <button type="submit" class="w-full rounded-sm bg-slate-900 px-6 py-4 text-xs font-bold uppercase tracking-wider text-white hover:bg-slate-800">
                            Sign In
                        </button>
                    </form>

                    <p class="mt-6 text-center text-sm text-slate-500">
                        Don't have an account?
                        <button type="button" data-switch="signup" class="font-bold text-slate-900 underline underline-offset-4">Sign up</button>
                    </p>
                </div>

                {{-- ============ SIGN UP ============ --}}
                <div data-panel="signup" @class(['hidden' => $mode !== 'signup'])>
                    <p class="mt-8 text-[11px] font-bold uppercase tracking-wider text-slate-500">Pet owner registration</p>
                    <h1 class="mt-2 text-3xl font-extrabold tracking-tight">Create your account</h1>

                    <form method="POST" action="{{ route('register.store') }}" class="mt-8 space-y-5">
                        @csrf

                        <div>
                            <label for="full_name" class="{{ $labelClass }}">Full Name</label>
                            <input id="full_name" type="text" name="full_name" value="{{ $mode === 'signup' ? old('full_name') : '' }}" placeholder="Juan Dela Cruz" autocomplete="name" class="{{ $inputClass }}">
                            <x-field-error bag="register" field="full_name" />
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="signup-email" class="{{ $labelClass }}">Email</label>
                                <input id="signup-email" type="email" name="email" value="{{ $mode === 'signup' ? old('email') : '' }}" placeholder="you@example.com" autocomplete="email" class="{{ $inputClass }}">
                                <x-field-error bag="register" field="email" />
                            </div>
                            <div>
                                <label for="contact_number" class="{{ $labelClass }}">Contact Number</label>
                                <input id="contact_number" type="tel" name="contact_number" value="{{ $mode === 'signup' ? old('contact_number') : '' }}" placeholder="09XX XXX XXXX" autocomplete="tel" class="{{ $inputClass }}">
                                <x-field-error bag="register" field="contact_number" />
                            </div>
                        </div>

                        <div>
                            <label for="address" class="{{ $labelClass }}">Address</label>
                            <input id="address" type="text" name="address" value="{{ $mode === 'signup' ? old('address') : '' }}" placeholder="Street, Barangay, Mabalacat, Pampanga" autocomplete="street-address" class="{{ $inputClass }}">
                            <x-field-error bag="register" field="address" />
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="signup-password" class="{{ $labelClass }}">Password</label>
                                <input id="signup-password" type="password" name="password" placeholder="At least 8 characters" autocomplete="new-password" class="{{ $inputClass }}">
                                <x-field-error bag="register" field="password" />
                            </div>
                            <div>
                                <label for="password_confirmation" class="{{ $labelClass }}">Confirm Password</label>
                                <input id="password_confirmation" type="password" name="password_confirmation" placeholder="Repeat your password" autocomplete="new-password" class="{{ $inputClass }}">
                            </div>
                        </div>

                        <button type="submit" class="w-full rounded-sm bg-slate-900 px-6 py-4 text-xs font-bold uppercase tracking-wider text-white hover:bg-slate-800">
                            Create Account
                        </button>
                    </form>

                    <p class="mt-6 text-center text-sm text-slate-500">
                        Already have an account?
                        <button type="button" data-switch="signin" class="font-bold text-slate-900 underline underline-offset-4">Sign in</button>
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- Sign in / sign up toggle --}}
    <script>
        (function () {
            const root = document.getElementById('auth-page');
            const tabs = root.querySelectorAll('[data-tab]');
            const panels = root.querySelectorAll('[data-panel]');
            const urls = { signin: @json(url('/login')), signup: @json(url('/register')) };
            const titles = { signin: 'Sign In', signup: 'Sign Up' };
            const active = ['bg-slate-900', 'text-white'];
            const idle = ['text-slate-500', 'hover:text-slate-900'];

            function setMode(mode) {
                panels.forEach(p => p.classList.toggle('hidden', p.dataset.panel !== mode));
                tabs.forEach(t => {
                    const on = t.dataset.tab === mode;
                    t.classList.remove(...active, ...idle);
                    t.classList.add(...(on ? active : idle));
                    t.setAttribute('aria-selected', on);
                });
                document.title = titles[mode] + ' | Mabalacat Pet Clinic';
                history.replaceState(null, '', urls[mode]);
            }

            root.querySelectorAll('[data-tab], [data-switch]').forEach(el =>
                el.addEventListener('click', () => setMode(el.dataset.tab || el.dataset.switch))
            );
        })();
    </script>
</x-layouts.app>
