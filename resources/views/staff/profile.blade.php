@php
    /*
     * Staff profile: five sections on one page. Each section is a collapsible panel; every save is a normal
     * form post that redirects back here and re-opens the section it came from.
     * Variables: $staff, $isVet, $stats, $logs, $members, $roles, $device, $settings (from Staff\ProfileController).
     */

    // Which section starts open: the one just saved, else the one with a validation error, else section 1.
    $open = (int) session('section');
    if (! $open) {
        foreach (['details' => 2, 'photo' => 2, 'invite' => 3, 'member' => 3, 'password' => 4, 'security' => 4, 'notify' => 5] as $bag => $n) {
            if ($errors->getBag($bag)->any()) {
                $open = $n;
                break;
            }
        }
    }
    $open = $open ?: 1;

    // After a failed save keep what was typed; otherwise show the saved value. Several forms share field names, so this is per error bag.
    $val = fn (string $bag, string $key, $default = '') => $errors->getBag($bag)->any() ? old($key, $default) : $default;

    $paths = [
        'chevron' => '<path d="m6 9 6 6 6-6"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/>',
        'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/>',
        'megaphone' => '<path d="m3 11 18-5v12L3 14v-3Z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
        'clipboard' => '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>',
        'pencil' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
        'power' => '<path d="M12 2v10"/><path d="M18.4 6.6a9 9 0 1 1-12.8 0"/>',
        'monitor' => '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8M12 17v4"/>',
        'login' => '<path d="m5 12 5 5L20 7"/>',
        'key' => '<circle cx="7.5" cy="15.5" r="4.5"/><path d="m10.7 12.3 9.3-9.3M16 8l3 3"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
    ];
    $icon = fn (string $name, string $class = 'size-4') => '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[$name] . '</svg>';

    // Section heading with the round show/hide button.
    $head = fn (int $n, string $title, string $desc) =>
        '<div class="flex items-start justify-between gap-6">'
        . '<div><p class="flex items-center gap-2 text-xs font-semibold uppercase tracking-widest text-slate-500"><span class="size-2.5 border border-slate-500"></span>Section 0' . $n . '</p>'
        . '<h2 class="mt-3 text-2xl font-bold tracking-tight">' . e($title) . '</h2>'
        . '<p class="mt-2 max-w-sm text-sm leading-relaxed text-slate-500">' . e($desc) . '</p></div>'
        . '<button type="button" data-section-toggle aria-controls="sec-' . $n . '" aria-expanded="' . ($open === $n ? 'true' : 'false') . '" aria-label="Show or hide: ' . e($title) . '"'
        . ' class="group mt-1 flex size-9 shrink-0 items-center justify-center rounded-full border border-slate-300 text-slate-700 hover:border-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-900">'
        . $icon('chevron', 'size-4 transition-transform group-aria-expanded:rotate-180') . '</button></div>';

    $card = 'border border-slate-300 bg-white p-6 sm:p-8';
    $label = 'block text-xs font-semibold uppercase tracking-wider text-slate-600';
    $input = 'mt-2 block w-full rounded-sm border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900';
    $btn = 'rounded-sm bg-slate-900 px-5 py-3 text-xs font-bold uppercase tracking-wider text-white hover:bg-slate-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-900';
    $btnLine = 'rounded-sm border-2 border-slate-900 px-3 py-1.5 text-xs font-bold uppercase tracking-wider text-slate-900 hover:bg-slate-900 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-900';
    $iconBtn = 'flex size-8 items-center justify-center rounded-sm border border-slate-300 text-slate-600 hover:border-slate-900 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-900';
    $errClass = 'mt-1.5 text-xs text-red-600';
    $switchTrack = 'h-6 w-11 rounded-full bg-slate-300 transition-colors peer-checked:bg-slate-900 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-slate-900';
    $switchKnob = 'absolute left-0.5 top-0.5 size-5 rounded-full bg-white transition-transform peer-checked:translate-x-5';
@endphp

<x-layouts.staff title="Profile">
    <div class="mx-auto max-w-6xl px-6 pb-10 pt-10">
        {{-- Profile header --}}
        <div class="flex flex-wrap items-center justify-between gap-6">
            <div class="flex items-center gap-5">
                @if ($staff->photo_url)
                    <img src="{{ $staff->photo_url }}" alt="" class="size-[4.5rem] rounded-full border border-slate-300 object-cover">
                @else
                    <span class="flex size-[4.5rem] items-center justify-center rounded-full border border-slate-300 bg-slate-100 text-xl font-bold text-slate-600" aria-hidden="true">{{ $staff->initials }}</span>
                @endif
                <div>
                    <p class="flex items-center gap-2 text-xs font-semibold uppercase tracking-widest text-slate-500"><span class="size-2.5 border border-slate-500"></span>{{ $isVet ? 'Admin profile' : 'Staff profile' }}</p>
                    <h1 class="mt-2 text-3xl font-bold tracking-tight">{{ $staff->full_name }}</h1>
                    <p class="mt-1 text-sm text-slate-500">{{ $staff->title ?: $staff->role }} &middot; {{ config('clinic.name') }}</p>
                </div>
            </div>
            <span class="inline-flex items-center gap-2 border-2 border-slate-900 px-4 py-3 text-sm font-bold uppercase tracking-wider">
                {!! $icon('shield') !!} {{ $isVet ? 'Administrator access' : 'Front desk access' }}
            </span>
        </div>

        @if (session('status'))
            <p role="status" class="mt-8 border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('status') }}</p>
        @endif

        @if (session('temp_password'))
            @php($temp = session('temp_password'))
            <div role="status" class="mt-4 border border-amber-300 bg-amber-50 px-4 py-4 text-sm text-amber-900">
                <p class="font-semibold">Temporary sign-in for {{ $temp['name'] }}</p>
                <p class="mt-1">Email <span class="font-mono">{{ $temp['email'] }}</span> &middot; password <span class="font-mono font-bold">{{ $temp['password'] }}</span></p>
                <p class="mt-2 text-xs">This is shown once. Give it to them in person and ask them to change it under Security.</p>
            </div>
        @endif
    </div>

    {{-- SECTION 01: activity --}}
    <section class="border-t border-slate-200">
        <div class="mx-auto max-w-6xl px-6 py-10">
            {!! $head(1, 'Your activity & analytics', 'A summary of your administrative and clinical contributions this month.') !!}

            <div id="sec-1" class="mt-8" @if ($open !== 1) hidden @endif>
                <div class="grid items-start gap-6 lg:grid-cols-[1.1fr_1fr]">
                    <div class="{{ $card }}">
                        <h3 class="text-base font-semibold">This month</h3>
                        <div class="mt-6 grid grid-cols-3 gap-3 sm:gap-4">
                            @foreach ([['Vaccinations logged', $stats['vaccinations']], ['Advisories published', $stats['advisories']], ['Consultations logged', $stats['consultations']]] as [$name, $count])
                                <div class="border border-slate-200 bg-slate-50 p-4">
                                    <p class="text-3xl font-bold tabular-nums">{{ number_format($count) }}</p>
                                    <p class="mt-3 text-sm text-slate-500">{{ $name }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="{{ $card }}">
                        <h3 class="text-base font-semibold">Quick logs</h3>
                        @if (count($logs))
                            <ul class="mt-6 divide-y divide-slate-200 border border-slate-200">
                                @foreach ($logs as $log)
                                    <li class="flex items-start gap-4 p-4">
                                        <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-600">{!! $icon($log['icon']) !!}</span>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-sm font-semibold">{{ $log['title'] }}</p>
                                            <p class="mt-1 text-sm text-slate-500">{{ $log['detail'] }}</p>
                                        </div>
                                        <time datetime="{{ $log['at']->toIso8601String() }}" title="{{ $log['at']->format('M j, Y g:i A') }}" class="shrink-0 text-sm text-slate-500">{{ $log['at']->diffForHumans() }}</time>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="mt-6 border border-dashed border-slate-300 p-6 text-sm text-slate-500">Nothing logged yet. Vaccinations, consultations and advisories you create will show up here.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 02: personal details --}}
    <section class="border-t border-slate-200">
        <div class="mx-auto max-w-6xl px-6 py-10">
            {!! $head(2, 'Personal & contact information', 'This information appears on your staff profile and as the attending clinician on records you generate.') !!}

            <div id="sec-2" class="mt-8" @if ($open !== 2) hidden @endif>
                <div class="{{ $card }}">
                    <h3 class="text-base font-semibold">Your details</h3>
                    <p class="mt-1 text-sm text-slate-500">Visible to other staff members and printed on official documents.</p>

                    <div class="mt-6 flex max-w-xl flex-wrap items-center gap-4 border border-dashed border-slate-300 p-4">
                        @if ($staff->photo_url)
                            <img src="{{ $staff->photo_url }}" alt="" class="size-12 rounded-full border border-slate-300 object-cover">
                        @else
                            <span class="flex size-12 items-center justify-center rounded-full border border-slate-300 bg-slate-100 text-sm font-bold text-slate-600" aria-hidden="true">{{ $staff->initials }}</span>
                        @endif
                        <div class="min-w-40 flex-1">
                            <p class="text-sm font-semibold">Profile photo</p>
                            <p class="text-sm text-slate-500">JPG, PNG or WebP, up to 2 MB.</p>
                            @error('photo', 'photo')<p class="{{ $errClass }}">{{ $message }}</p>@enderror
                        </div>
                        <form method="POST" action="{{ route('staff.profile.photo') }}" enctype="multipart/form-data">
                            @csrf
                            <label class="{{ $btnLine }} inline-block cursor-pointer focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-slate-900">
                                Upload
                                <input type="file" name="photo" accept="image/png,image/jpeg,image/webp" class="sr-only" onchange="this.form.submit()">
                            </label>
                        </form>
                        @if ($staff->profile_photo_path)
                            <form method="POST" action="{{ route('staff.profile.photo.destroy') }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-bold uppercase tracking-wider text-slate-500 underline hover:text-slate-900">Remove</button>
                            </form>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('staff.profile.update') }}" class="mt-6">
                        @csrf
                        @method('PUT')
                        <div class="grid gap-6 sm:grid-cols-2">
                            <div>
                                <label for="profile-name" class="{{ $label }}">Full name</label>
                                <input id="profile-name" name="full_name" type="text" required maxlength="255" autocomplete="name" value="{{ $val('details', 'full_name', $staff->full_name) }}" class="{{ $input }}">
                                @error('full_name', 'details')<p class="{{ $errClass }}">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="profile-title" class="{{ $label }}">Title / position</label>
                                <input id="profile-title" name="title" type="text" maxlength="100" value="{{ $val('details', 'title', $staff->title) }}" placeholder="{{ $staff->role }}" class="{{ $input }}">
                                @error('title', 'details')<p class="{{ $errClass }}">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="profile-email" class="{{ $label }}">Email address</label>
                                <input id="profile-email" name="email" type="email" required maxlength="255" autocomplete="email" data-original="{{ $staff->email }}" value="{{ $val('details', 'email', $staff->email) }}" class="{{ $input }}">
                                @error('email', 'details')<p class="{{ $errClass }}">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="profile-phone" class="{{ $label }}">Direct phone number</label>
                                <input id="profile-phone" name="contact_number" type="tel" required maxlength="20" autocomplete="tel" value="{{ $val('details', 'contact_number', $staff->contact_number) }}" class="{{ $input }}">
                                @error('contact_number', 'details')<p class="{{ $errClass }}">{{ $message }}</p>@enderror
                            </div>
                            <div id="email-password-box" class="sm:col-span-2 sm:max-w-sm" @if (! $errors->getBag('details')->has('current_password')) hidden @endif>
                                <label for="profile-email-password" class="{{ $label }}">Current password</label>
                                <input id="profile-email-password" name="current_password" type="password" autocomplete="current-password" placeholder="Needed to change your email" class="{{ $input }}">
                                @error('current_password', 'details')<p class="{{ $errClass }}">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <div class="mt-6 flex flex-wrap items-center gap-4 border-t border-slate-200 pt-6">
                            <button type="submit" class="{{ $btn }}">Save changes</button>
                            <p class="text-sm text-slate-500">Last updated {{ $staff->updated_at?->format('M j, Y') ?? 'never' }}</p>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 03: staff accounts --}}
    <section class="border-t border-slate-200 bg-slate-50">
        <div class="mx-auto max-w-6xl px-6 py-10">
            {!! $head(3, 'Role & staff account management', 'Veterinarians can log diagnoses and medical records. Vet assistants manage bookings and front-desk tasks only.') !!}

            <div id="sec-3" class="mt-8" @if ($open !== 3) hidden @endif>
                @if (! $isVet)
                    <div class="{{ $card }}">
                        <p class="text-sm text-slate-600">Only the veterinarian can create staff accounts, change roles or deactivate accounts. Ask the veterinarian if you need a change.</p>
                    </div>
                @else
                    <div class="{{ $card }}">
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div>
                                <h3 class="text-base font-semibold">Clinic staff</h3>
                                <p class="mt-1 text-sm text-slate-500">{{ $members->count() }} registered {{ Str::plural('account', $members->count()) }}</p>
                            </div>
                            <button type="button" data-toggle-target="invite-panel" class="{{ $btn }} inline-flex items-center gap-2">{!! $icon('plus') !!} Invite staff</button>
                        </div>

                        @if ($errors->getBag('member')->any())
                            <p role="alert" class="mt-4 border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errors->getBag('member')->first() }}</p>
                        @endif

                        <form id="invite-panel" method="POST" action="{{ route('staff.profile.staff.store') }}" class="mt-6 border border-slate-200 bg-slate-50 p-5" @if (! $errors->getBag('invite')->any()) hidden @endif>
                            @csrf
                            <p class="text-sm font-semibold">New staff account</p>
                            <p class="mt-1 text-sm text-slate-500">A temporary password is created and shown once after you save. No invite email is sent.</p>
                            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                                <div>
                                    <label for="invite-name" class="{{ $label }}">Full name</label>
                                    <input id="invite-name" name="full_name" type="text" required maxlength="255" value="{{ $val('invite', 'full_name') }}" class="{{ $input }}">
                                    @error('full_name', 'invite')<p class="{{ $errClass }}">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="invite-email" class="{{ $label }}">Email address</label>
                                    <input id="invite-email" name="email" type="email" required maxlength="255" value="{{ $val('invite', 'email') }}" class="{{ $input }}">
                                    @error('email', 'invite')<p class="{{ $errClass }}">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="invite-phone" class="{{ $label }}">Phone number</label>
                                    <input id="invite-phone" name="contact_number" type="tel" required maxlength="20" value="{{ $val('invite', 'contact_number') }}" class="{{ $input }}">
                                    @error('contact_number', 'invite')<p class="{{ $errClass }}">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="invite-role" class="{{ $label }}">Role</label>
                                    <select id="invite-role" name="role" class="{{ $input }}">
                                        @foreach ($roles as $role)
                                            <option value="{{ $role }}" @selected($val('invite', 'role', 'Vet Assistant') === $role)>{{ $role }}</option>
                                        @endforeach
                                    </select>
                                    @error('role', 'invite')<p class="{{ $errClass }}">{{ $message }}</p>@enderror
                                </div>
                            </div>
                            <div class="mt-5"><button type="submit" class="{{ $btn }}">Create account</button></div>
                        </form>

                        <div class="mt-6 overflow-x-auto">
                            <table class="w-full min-w-[44rem] border-collapse text-left text-sm">
                                <thead>
                                    <tr class="border-b border-slate-300 text-xs font-semibold uppercase tracking-wider text-slate-500">
                                        <th scope="col" class="py-3 pr-4 font-semibold">Staff member</th>
                                        <th scope="col" class="px-4 py-3 font-semibold">Role</th>
                                        <th scope="col" class="px-4 py-3 font-semibold">Access</th>
                                        <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                                        <th scope="col" class="py-3 pl-4"><span class="sr-only">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($members as $m)
                                        @php($isMe = $m->staff_id === $staff->staff_id)
                                        @php($memberIsVet = $m->isVeterinarian())
                                        <tr class="border-b border-slate-200 align-middle">
                                            <td class="py-4 pr-4">
                                                <div class="flex items-center gap-3">
                                                    @if ($m->photo_url)
                                                        <img src="{{ $m->photo_url }}" alt="" class="size-9 rounded-full border border-slate-300 object-cover">
                                                    @else
                                                        <span class="flex size-9 items-center justify-center rounded-full border border-slate-300 bg-slate-100 text-xs font-bold text-slate-600" aria-hidden="true">{{ $m->initials }}</span>
                                                    @endif
                                                    <div class="min-w-0">
                                                        <p class="font-semibold">{{ $m->full_name }}</p>
                                                        <p class="truncate text-slate-500">{{ $m->email }}</p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-4 py-4">
                                                <span @class([
                                                    'inline-block whitespace-nowrap border px-3 py-1.5 text-xs font-bold uppercase tracking-wider',
                                                    'border-2 border-slate-900 text-slate-900' => $memberIsVet,
                                                    'border-slate-300 bg-slate-100 text-slate-600' => ! $memberIsVet,
                                                ])>{{ $m->role }}</span>
                                            </td>
                                            <td class="px-4 py-4 text-slate-600">{{ $memberIsVet ? 'Full access · diagnosis & records' : 'Bookings & front desk only' }}</td>
                                            <td class="px-4 py-4">
                                                <span @class([
                                                    'inline-block border px-3 py-1.5 text-xs font-bold uppercase tracking-wider',
                                                    'border-emerald-200 bg-emerald-50 text-emerald-800' => $m->is_active,
                                                    'border-slate-300 bg-slate-100 text-slate-500' => ! $m->is_active,
                                                ])>{{ $m->is_active ? 'Active' : 'Deactivated' }}</span>
                                            </td>
                                            <td class="py-4 pl-4">
                                                @if ($isMe)
                                                    <span class="block text-right text-slate-500">You</span>
                                                @else
                                                    <div class="flex items-center justify-end gap-2">
                                                        <button type="button" data-toggle-target="edit-{{ $m->staff_id }}" class="{{ $iconBtn }}" title="Change role" aria-label="Change role for {{ $m->full_name }}">{!! $icon('pencil') !!}</button>
                                                        <form method="POST" action="{{ route('staff.profile.staff.toggle', $m) }}" data-confirm="{{ $m->is_active ? 'Deactivate ' . $m->full_name . '? They will be signed out and cannot sign in until reactivated.' : 'Reactivate ' . $m->full_name . '?' }}">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit" class="{{ $iconBtn }}" title="{{ $m->is_active ? 'Deactivate account' : 'Reactivate account' }}" aria-label="{{ $m->is_active ? 'Deactivate' : 'Reactivate' }} {{ $m->full_name }}">{!! $icon('power') !!}</button>
                                                        </form>
                                                    </div>
                                                @endif
                                            </td>
                                        </tr>
                                        @unless ($isMe)
                                            <tr id="edit-{{ $m->staff_id }}" class="border-b border-slate-200 bg-slate-50" hidden>
                                                <td colspan="5" class="px-4 py-4">
                                                    <form method="POST" action="{{ route('staff.profile.staff.update', $m) }}" class="flex flex-wrap items-end gap-4">
                                                        @csrf
                                                        @method('PUT')
                                                        <div>
                                                            <label for="role-{{ $m->staff_id }}" class="{{ $label }}">Role for {{ $m->full_name }}</label>
                                                            <select id="role-{{ $m->staff_id }}" name="role" class="{{ $input }} min-w-52">
                                                                @foreach ($roles as $role)
                                                                    <option value="{{ $role }}" @selected($m->role === $role)>{{ $role }}</option>
                                                                @endforeach
                                                            </select>
                                                        </div>
                                                        <button type="submit" class="{{ $btn }}">Save role</button>
                                                        <button type="button" data-toggle-target="edit-{{ $m->staff_id }}" class="text-xs font-bold uppercase tracking-wider text-slate-500 underline hover:text-slate-900">Cancel</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        @endunless
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- SECTION 04: security --}}
    <section class="border-t border-slate-200">
        <div class="mx-auto max-w-6xl px-6 py-10">
            {!! $head(4, 'Security & account controls', 'Essential protections for sensitive client and patient health records.') !!}

            <div id="sec-4" class="mt-8" @if ($open !== 4) hidden @endif>
                <div class="grid items-start gap-6 lg:grid-cols-2">
                    <div class="space-y-6">
                        <form method="POST" action="{{ route('staff.profile.password') }}" class="{{ $card }}">
                            @csrf
                            @method('PUT')
                            <h3 class="text-base font-semibold">Change password</h3>
                            <div class="mt-6">
                                <label for="current-password" class="{{ $label }}">Current password</label>
                                <input id="current-password" name="current_password" type="password" required autocomplete="current-password" placeholder="Enter current password" class="{{ $input }}">
                                @error('current_password', 'password')<p class="{{ $errClass }}">{{ $message }}</p>@enderror
                            </div>
                            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                                <div>
                                    <label for="new-password" class="{{ $label }}">New password</label>
                                    <input id="new-password" name="password" type="password" required autocomplete="new-password" placeholder="Enter new password" class="{{ $input }}">
                                    @error('password', 'password')<p class="{{ $errClass }}">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="confirm-password" class="{{ $label }}">Confirm new password</label>
                                    <input id="confirm-password" name="password_confirmation" type="password" required autocomplete="new-password" placeholder="Re-enter new password" class="{{ $input }}">
                                </div>
                            </div>
                            <div class="mt-5">
                                <p class="text-sm text-slate-600">Password strength: <span id="pw-text" class="font-semibold">not entered yet</span></p>
                                <div class="mt-2 h-1 bg-slate-200"><div id="pw-bar" class="h-1 w-0 bg-slate-900 transition-all"></div></div>
                                <p class="mt-2 text-sm text-slate-500">Use at least 12 characters with a letter, a number and a symbol.</p>
                            </div>
                            <div class="mt-6 border-t border-slate-200 pt-6"><button type="submit" class="{{ $btn }}">Update password</button></div>
                        </form>

                        <form method="POST" action="{{ route('staff.profile.security') }}" class="{{ $card }}">
                            @csrf
                            @method('PUT')
                            <h3 class="text-base font-semibold">Two-factor authentication</h3>
                            <div class="mt-6 flex items-start justify-between gap-6">
                                <div>
                                    <p id="tfa-label" class="text-sm font-semibold">Require 2FA to access patient records</p>
                                    <p class="mt-1 text-sm text-slate-500">Adds a verification step before viewing or editing medical histories.</p>
                                </div>
                                <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                                    <input type="checkbox" name="two_factor_enabled" value="1" aria-labelledby="tfa-label" class="peer sr-only" @checked($val('security', 'two_factor_enabled', $settings['two_factor_enabled']))>
                                    <span class="{{ $switchTrack }}"></span>
                                    <span class="{{ $switchKnob }}"></span>
                                </label>
                            </div>
                            <div class="mt-5 flex items-start justify-between gap-6 border-t border-slate-200 pt-5">
                                <div>
                                    <label for="tfa-method" class="text-sm font-semibold">Verification method</label>
                                    <p class="mt-1 text-sm text-slate-500">Authenticator app (recommended) or a one-time email code.</p>
                                </div>
                                <select id="tfa-method" name="two_factor_method" class="block rounded-sm border border-slate-300 bg-white px-3 py-2 text-sm focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                                    <option value="app" @selected($val('security', 'two_factor_method', $settings['two_factor_method']) === 'app')>Authenticator app</option>
                                    <option value="email" @selected($val('security', 'two_factor_method', $settings['two_factor_method']) === 'email')>Email code</option>
                                </select>
                            </div>
                            @error('two_factor_method', 'security')<p class="{{ $errClass }}">{{ $message }}</p>@enderror
                            <p class="mt-5 border border-amber-300 bg-amber-50 px-3 py-2 text-xs text-amber-900">This is saved to your account, but the verification step at sign-in is not built yet, so it is not enforced.</p>
                            <div class="mt-5"><button type="submit" class="{{ $btn }}">Save</button></div>
                        </form>
                    </div>

                    <div class="space-y-6">
                        <div class="{{ $card }}">
                            <h3 class="text-base font-semibold">Active sessions</h3>
                            <div class="mt-6 flex items-start gap-4 border border-slate-200 p-4">
                                <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-600">{!! $icon('monitor') !!}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold">{{ $device['label'] }}</p>
                                    <p class="mt-1 text-sm text-slate-500">{{ $device['ip'] }}</p>
                                </div>
                                <span class="shrink-0 text-xs font-bold uppercase tracking-wider text-emerald-700">This device</span>
                            </div>
                            <p class="mt-3 text-sm text-slate-500">Only this browser is shown. Sign-ins on other devices are not tracked yet.</p>
                        </div>

                        <div class="{{ $card }}">
                            <h3 class="text-base font-semibold">Recent security events</h3>
                            @if ($staff->last_login_at || $staff->password_changed_at)
                                <ul class="mt-6 divide-y divide-slate-200 border border-slate-200">
                                    @if ($staff->last_login_at)
                                        <li class="flex items-start gap-4 p-4">
                                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-600">{!! $icon('login') !!}</span>
                                            <div class="min-w-0 flex-1">
                                                <p class="text-sm font-semibold">Last sign-in</p>
                                                <p class="mt-1 text-sm text-slate-500">{{ $staff->last_login_ip ?: 'Unknown address' }}</p>
                                            </div>
                                            <time datetime="{{ $staff->last_login_at->toIso8601String() }}" class="shrink-0 text-sm text-slate-500">{{ $staff->last_login_at->format('M j, g:i A') }}</time>
                                        </li>
                                    @endif
                                    @if ($staff->password_changed_at)
                                        <li class="flex items-start gap-4 p-4">
                                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-600">{!! $icon('key') !!}</span>
                                            <div class="min-w-0 flex-1">
                                                <p class="text-sm font-semibold">Password changed</p>
                                                <p class="mt-1 text-sm text-slate-500">Requested by you</p>
                                            </div>
                                            <time datetime="{{ $staff->password_changed_at->toIso8601String() }}" class="shrink-0 text-sm text-slate-500">{{ $staff->password_changed_at->format('M j, g:i A') }}</time>
                                        </li>
                                    @endif
                                </ul>
                            @else
                                <p class="mt-6 border border-dashed border-slate-300 p-6 text-sm text-slate-500">Your last sign-in and password changes will be listed here.</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 05: notifications --}}
    <section class="border-t border-slate-200 bg-slate-50">
        <div class="mx-auto max-w-6xl px-6 py-10">
            {!! $head(5, 'Notifications & automated alerts', 'Configure how you\'re alerted about clinic activity, overdue vaccinations, and broadcasts to pet owners.') !!}

            <div id="sec-5" class="mt-8" @if ($open !== 5) hidden @endif>
                <form method="POST" action="{{ route('staff.profile.notifications') }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <p class="border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">These preferences are saved to your account. The morning email, overdue alerts and broadcasts will read them once those features are built. The Patients page still flags vaccines using its fixed 14-day window.</p>

                    <div class="{{ $card }}">
                        <h3 class="text-base font-semibold">Daily digest</h3>
                        <div class="mt-6 flex items-start justify-between gap-6">
                            <div>
                                <p id="digest-label" class="text-sm font-semibold">Morning summary email</p>
                                <p class="mt-1 max-w-sm text-sm text-slate-500">A daily 7:00 AM email with today's scheduled appointments and pending booking requests.</p>
                            </div>
                            <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                                <input type="checkbox" name="digest_enabled" value="1" aria-labelledby="digest-label" class="peer sr-only" @checked($val('notify', 'digest_enabled', $settings['digest_enabled']))>
                                <span class="{{ $switchTrack }}"></span>
                                <span class="{{ $switchKnob }}"></span>
                            </label>
                        </div>
                    </div>

                    <div class="{{ $card }}">
                        <h3 class="text-base font-semibold">Overdue vaccination thresholds</h3>
                        <div class="mt-6 divide-y divide-slate-200">
                            <div class="flex flex-wrap items-center justify-between gap-4 pb-5">
                                <div>
                                    <label for="due-soon" class="text-sm font-semibold">Flag as "due soon"</label>
                                    <p class="mt-1 text-sm text-slate-500">Pets are flagged this many days before their next booster is due.</p>
                                </div>
                                <div class="flex items-center gap-3 text-sm text-slate-600">
                                    <input id="due-soon" name="due_soon_days" type="number" min="1" max="60" required value="{{ $val('notify', 'due_soon_days', $settings['due_soon_days']) }}" class="w-20 rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                                    days before
                                </div>
                            </div>
                            @error('due_soon_days', 'notify')<p class="{{ $errClass }} !mt-0 py-2">{{ $message }}</p>@enderror
                            <div class="flex flex-wrap items-center justify-between gap-4 py-5">
                                <div>
                                    <label for="overdue-after" class="text-sm font-semibold">Flag as "overdue"</label>
                                    <p class="mt-1 text-sm text-slate-500">Pets move to overdue status this many days after the missed due date.</p>
                                </div>
                                <div class="flex items-center gap-3 text-sm text-slate-600">
                                    <input id="overdue-after" name="overdue_after_days" type="number" min="0" max="60" required value="{{ $val('notify', 'overdue_after_days', $settings['overdue_after_days']) }}" class="w-20 rounded-sm border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                                    days after
                                </div>
                            </div>
                            @error('overdue_after_days', 'notify')<p class="{{ $errClass }} !mt-0 py-2">{{ $message }}</p>@enderror
                            <div class="flex items-start justify-between gap-6 pt-5">
                                <div>
                                    <p id="overdue-notify-label" class="text-sm font-semibold">Notify me of new overdue flags</p>
                                    <p class="mt-1 text-sm text-slate-500">Get an alert whenever a patient newly crosses into overdue status.</p>
                                </div>
                                <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                                    <input type="checkbox" name="notify_overdue" value="1" aria-labelledby="overdue-notify-label" class="peer sr-only" @checked($val('notify', 'notify_overdue', $settings['notify_overdue']))>
                                    <span class="{{ $switchTrack }}"></span>
                                    <span class="{{ $switchKnob }}"></span>
                                </label>
                            </div>
                        </div>
                    </div>

                    @if ($isVet)
                        <div class="{{ $card }}">
                            <h3 class="text-base font-semibold">System broadcast channels</h3>
                            <p class="mt-1 text-sm text-slate-500">Used for disease advisories and community vaccination drive updates sent to registered pet owners.</p>
                            <div class="mt-6 grid gap-6 sm:grid-cols-2">
                                <div>
                                    <label for="broadcast-email" class="{{ $label }}">Email gateway sender address</label>
                                    <input id="broadcast-email" name="broadcast_email" type="email" maxlength="255" value="{{ $val('notify', 'broadcast_email', $settings['broadcast_email']) }}" placeholder="advisories@yourclinic.com" class="{{ $input }}">
                                    @error('broadcast_email', 'notify')<p class="{{ $errClass }}">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="sms-sender" class="{{ $label }}">SMS gateway sender ID</label>
                                    <input id="sms-sender" name="sms_sender_id" type="text" maxlength="11" value="{{ $val('notify', 'sms_sender_id', $settings['sms_sender_id']) }}" placeholder="PETPERTISE" class="{{ $input }}">
                                    @error('sms_sender_id', 'notify')<p class="{{ $errClass }}">{{ $message }}</p>@enderror
                                </div>
                            </div>
                            <div class="mt-6 flex items-start justify-between gap-6">
                                <div>
                                    <p id="sms-label" class="text-sm font-semibold">Enable SMS broadcasts</p>
                                    <p class="mt-1 max-w-sm text-sm text-slate-500">Send urgent disease advisories to owners via SMS in addition to email.</p>
                                </div>
                                <label class="relative inline-flex shrink-0 cursor-pointer items-center">
                                    <input type="checkbox" name="sms_enabled" value="1" aria-labelledby="sms-label" class="peer sr-only" @checked($val('notify', 'sms_enabled', $settings['sms_enabled']))>
                                    <span class="{{ $switchTrack }}"></span>
                                    <span class="{{ $switchKnob }}"></span>
                                </label>
                            </div>
                        </div>
                    @endif

                    <div><button type="submit" class="{{ $btn }}">Save preferences</button></div>
                </form>
            </div>
        </div>
    </section>

    <script>
        (function () {
            // Section show / hide
            document.querySelectorAll('[data-section-toggle]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var panel = document.getElementById(btn.getAttribute('aria-controls'));
                    var isOpen = btn.getAttribute('aria-expanded') === 'true';
                    btn.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
                    if (panel) panel.hidden = isOpen;
                });
            });

            // Invite panel and role edit rows
            document.querySelectorAll('[data-toggle-target]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var el = document.getElementById(btn.getAttribute('data-toggle-target'));
                    if (el) el.hidden = !el.hidden;
                });
            });

            // Confirm before deactivating / reactivating
            document.querySelectorAll('form[data-confirm]').forEach(function (form) {
                form.addEventListener('submit', function (e) {
                    if (!window.confirm(form.getAttribute('data-confirm'))) e.preventDefault();
                });
            });

            // Changing the email asks for the current password
            var email = document.getElementById('profile-email');
            var box = document.getElementById('email-password-box');
            if (email && box) {
                var original = (email.getAttribute('data-original') || '').trim().toLowerCase();
                email.addEventListener('input', function () {
                    box.hidden = email.value.trim().toLowerCase() === original;
                });
            }

            // Password strength hint (the server enforces the real rules)
            var pw = document.getElementById('new-password');
            var bar = document.getElementById('pw-bar');
            var text = document.getElementById('pw-text');
            if (pw && bar && text) {
                pw.addEventListener('input', function () {
                    var v = pw.value, score = 0;
                    if (v.length >= 12) score++;
                    if (/[A-Za-z]/.test(v)) score++;
                    if (/\d/.test(v)) score++;
                    if (/[^A-Za-z0-9]/.test(v)) score++;
                    if (!v) { bar.style.width = '0'; text.textContent = 'not entered yet'; return; }
                    bar.style.width = (score * 25) + '%';
                    text.textContent = score <= 2 ? 'Weak' : (score === 3 ? 'Fair' : 'Strong');
                });
            }
        })();
    </script>
</x-layouts.staff>
