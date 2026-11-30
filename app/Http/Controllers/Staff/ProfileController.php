<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Staff profile: one page, five sections (activity, details, staff accounts, security, notifications).
 * Every save redirects back to the same page and re-opens the section it came from.
 */
class ProfileController extends Controller
{
    /** Role names stored in staff.role. Must match what Post::canManage() treats as the veterinarian. */
    private const ROLES = ['Veterinarian', 'Vet Assistant'];

    public function show(Request $request): View
    {
        /** @var Staff $staff */
        $staff = $request->user('staff');
        $isVet = $staff->isVeterinarian();

        return view('staff.profile', [
            'staff' => $staff,
            'isVet' => $isVet,
            'stats' => $this->stats($staff),
            'logs' => $this->logs($staff),
            'members' => $isVet ? Staff::orderBy('full_name')->get() : collect(),
            'roles' => self::ROLES,
            'device' => $this->device($request),
            'settings' => $staff->allSettings(),
        ]);
    }

    /** Section 2: name, title, email, phone. Changing the email also needs the current password. */
    public function update(Request $request): RedirectResponse
    {
        /** @var Staff $staff */
        $staff = $request->user('staff');

        $data = $request->validateWithBag('details', [
            'full_name' => ['required', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('staff', 'email')->ignore($staff->staff_id, 'staff_id')],
            'contact_number' => ['required', 'string', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'current_password' => [
                Rule::requiredIf(fn () => strcasecmp((string) $request->input('email'), $staff->email) !== 0),
                'nullable',
                'current_password:staff',
            ],
        ], [
            'contact_number.regex' => 'Enter a valid phone number (digits, spaces, + or - only).',
            'current_password.required' => 'Enter your password to change your email.',
            'current_password.current_password' => 'That password is not correct.',
        ]);

        unset($data['current_password']);

        $staff->update($data);

        return $this->done(2, 'Your details were saved.');
    }

    public function updatePhoto(Request $request): RedirectResponse
    {
        $request->validateWithBag('photo', [
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        /** @var Staff $staff */
        $staff = $request->user('staff');

        if ($staff->profile_photo_path) {
            Storage::disk('public')->delete($staff->profile_photo_path);
        }

        $staff->update(['profile_photo_path' => $request->file('photo')->store('staff-photos', 'public')]);

        return $this->done(2, 'Your photo was updated.');
    }

    public function destroyPhoto(Request $request): RedirectResponse
    {
        /** @var Staff $staff */
        $staff = $request->user('staff');

        if ($staff->profile_photo_path) {
            Storage::disk('public')->delete($staff->profile_photo_path);
            $staff->update(['profile_photo_path' => null]);
        }

        return $this->done(2, 'Your photo was removed.');
    }

    /** Section 3: create a staff account with a temporary password (shown once). Veterinarian only. */
    public function storeMember(Request $request): RedirectResponse
    {
        $this->requireVet($request);

        $data = $request->validateWithBag('invite', [
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('staff', 'email')],
            'contact_number' => ['required', 'string', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'role' => ['required', Rule::in(self::ROLES)],
        ], [
            'contact_number.regex' => 'Enter a valid phone number (digits, spaces, + or - only).',
            'email.unique' => 'A staff account with that email already exists.',
        ]);

        $temporary = Str::password(12, symbols: false);

        $member = Staff::create($data + ['password' => $temporary, 'is_active' => true]);

        return $this->done(3, "Account created for {$member->full_name}.")
            ->with('temp_password', ['name' => $member->full_name, 'email' => $member->email, 'password' => $temporary]);
    }

    /** Section 3: change another staff member's role. Veterinarian only, never your own. */
    public function updateMember(Request $request, Staff $member): RedirectResponse
    {
        $this->requireVet($request);
        $this->notSelf($request, $member);

        $data = $request->validateWithBag('member', [
            'role' => ['required', Rule::in(self::ROLES)],
        ]);

        $member->update($data);

        return $this->done(3, "{$member->full_name} is now a {$member->role}.");
    }

    /** Section 3: deactivate / reactivate. A deactivated account cannot sign in (and is signed out on its next request). */
    public function toggleMember(Request $request, Staff $member): RedirectResponse
    {
        $this->requireVet($request);
        $this->notSelf($request, $member);

        $member->forceFill([
            'is_active' => ! $member->is_active,
            'remember_token' => Str::random(60), // cancels any "remember me" cookie
        ])->save();

        return $this->done(3, $member->is_active
            ? "{$member->full_name} was reactivated."
            : "{$member->full_name} was deactivated.");
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password:staff'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()->symbols(), 'different:current_password'],
        ], [
            'current_password.current_password' => 'That password is not correct.',
            'password.different' => 'Choose a password that is different from your current one.',
        ]);

        $request->user('staff')->update([
            'password' => $request->input('password'), // hashed by the model cast
            'password_changed_at' => now(),
        ]);

        return $this->done(4, 'Your password was changed.');
    }

    /** Section 4: the 2FA preference. Saved only; sign-in verification is not built yet. */
    public function updateSecurity(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('security', [
            'two_factor_method' => ['required', Rule::in(['app', 'email'])],
        ]);

        $this->saveSettings($request->user('staff'), [
            'two_factor_enabled' => $request->boolean('two_factor_enabled'),
            'two_factor_method' => $data['two_factor_method'],
        ]);

        return $this->done(4, 'Your security preference was saved.');
    }

    /** Section 5: digest, vaccination thresholds and (veterinarian only) broadcast channels. */
    public function updateNotifications(Request $request): RedirectResponse
    {
        /** @var Staff $staff */
        $staff = $request->user('staff');
        $isVet = $staff->isVeterinarian();

        $rules = [
            'due_soon_days' => ['required', 'integer', 'between:1,60'],
            'overdue_after_days' => ['required', 'integer', 'between:0,60'],
        ];

        if ($isVet) {
            $rules['broadcast_email'] = ['nullable', 'email', 'max:255'];
            $rules['sms_sender_id'] = ['nullable', 'regex:/^[A-Za-z0-9]{1,11}$/'];
        }

        $data = $request->validateWithBag('notify', $rules, [
            'sms_sender_id.regex' => 'Use 1 to 11 letters or numbers, no spaces.',
        ]);

        $changes = [
            'digest_enabled' => $request->boolean('digest_enabled'),
            'due_soon_days' => (int) $data['due_soon_days'],
            'overdue_after_days' => (int) $data['overdue_after_days'],
            'notify_overdue' => $request->boolean('notify_overdue'),
        ];

        if ($isVet) {
            $changes += [
                'broadcast_email' => (string) ($data['broadcast_email'] ?? ''),
                'sms_sender_id' => (string) ($data['sms_sender_id'] ?? ''),
                'sms_enabled' => $request->boolean('sms_enabled'),
            ];
        }

        $this->saveSettings($staff, $changes);

        return $this->done(5, 'Your notification preferences were saved.');
    }

    /** Section 1 numbers: this staff member's own work in the current month. */
    private function stats(Staff $staff): array
    {
        $start = now()->startOfMonth();
        $id = $staff->staff_id;

        return [
            'vaccinations' => DB::table('vaccinations')->where('staff_id', $id)->where('created_at', '>=', $start)->count(),
            // Advisories only: published community events are not counted here.
            'advisories' => DB::table('posts')->where('staff_id', $id)->where('type', 'Advisory')->where('status', 'Live')->where('published_at', '>=', $start)->count(),
            'consultations' => DB::table('consultations')->where('staff_id', $id)->where('created_at', '>=', $start)->count(),
        ];
    }

    /** Section 1 "Quick logs": the latest records this staff member created, newest first. */
    private function logs(Staff $staff): array
    {
        $id = $staff->staff_id;
        $logs = [];

        $vaccinations = DB::table('vaccinations')
            ->join('pets', 'pets.pet_id', '=', 'vaccinations.pet_id')
            ->where('vaccinations.staff_id', $id)
            ->orderByDesc('vaccinations.created_at')
            ->limit(3)
            ->get(['vaccinations.vaccine_name', 'vaccinations.next_due_date', 'vaccinations.created_at', 'pets.pet_name']);

        foreach ($vaccinations as $row) {
            $logs[] = [
                'icon' => 'file',
                'title' => "Logged a {$row->vaccine_name} for {$row->pet_name}",
                'detail' => $row->next_due_date
                    ? 'Next dose due ' . Carbon::parse($row->next_due_date)->format('F Y')
                    : 'No next dose set',
                'at' => Carbon::parse($row->created_at),
            ];
        }

        $posts = DB::table('posts')
            ->where('staff_id', $id)
            ->where('status', 'Live')
            ->whereNotNull('published_at')
            ->orderByDesc('published_at')
            ->limit(3)
            ->get(['title', 'type', 'published_at']);

        foreach ($posts as $row) {
            $logs[] = [
                'icon' => 'megaphone',
                'title' => $row->type === 'Community Event' ? 'Published a community event' : 'Posted a health advisory',
                'detail' => Str::limit((string) $row->title, 60),
                'at' => Carbon::parse($row->published_at),
            ];
        }

        $visits = DB::table('consultations')
            ->join('pets', 'pets.pet_id', '=', 'consultations.pet_id')
            ->where('consultations.staff_id', $id)
            ->orderByDesc('consultations.created_at')
            ->limit(3)
            ->get(['consultations.diagnosis', 'consultations.created_at', 'pets.pet_name']);

        foreach ($visits as $row) {
            $logs[] = [
                'icon' => 'clipboard',
                'title' => "Logged a consultation for {$row->pet_name}",
                'detail' => $row->diagnosis ? Str::limit((string) $row->diagnosis, 60) : 'No diagnosis entered',
                'at' => Carbon::parse($row->created_at),
            ];
        }

        usort($logs, fn ($a, $b) => $b['at']->getTimestamp() <=> $a['at']->getTimestamp());

        return array_slice($logs, 0, 4);
    }

    /** "Chrome on Windows" from the browser's user agent (only this device is known). */
    private function device(Request $request): array
    {
        $ua = (string) $request->userAgent();

        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') => 'Opera',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Browser',
        };

        $os = match (true) {
            str_contains($ua, 'iPhone') => 'iPhone',
            str_contains($ua, 'iPad') => 'iPad',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS') => 'Mac',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'this device',
        };

        return ['label' => "{$browser} on {$os}", 'ip' => $request->ip()];
    }

    private function saveSettings(Staff $staff, array $changes): void
    {
        $staff->settings = array_merge($staff->allSettings(), $changes);
        $staff->save();
    }

    private function requireVet(Request $request): void
    {
        abort_unless($request->user('staff')->isVeterinarian(), 403, 'Only the veterinarian can manage staff accounts.');
    }

    private function notSelf(Request $request, Staff $member): void
    {
        abort_if($member->staff_id === $request->user('staff')->staff_id, 403, 'You cannot change your own role or status.');
    }

    /** Back to the profile page with the section re-opened. */
    private function done(int $section, string $message): RedirectResponse
    {
        return redirect()->route('staff.profile')->with('status', $message)->with('section', $section);
    }
}
