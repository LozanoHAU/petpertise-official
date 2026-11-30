<?php

namespace App\Http\Controllers;

use App\Models\EventRegistration;
use App\Models\PetOwner;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    private const TABS = ['overview', 'transactions', 'events', 'details', 'security'];

    private const PER_PAGE = 6;

    /** Profile page. ?tab= picks the section; only the data that tab needs is loaded. */
    public function show(Request $request): View
    {
        /** @var PetOwner $owner */
        $owner = $request->user();

        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'overview';

        $pets = $owner->pets()->with('vaccinations')->orderBy('pet_name')->get();

        $data = ['owner' => $owner, 'tab' => $tab, 'pets' => $pets];

        if ($tab === 'overview') {
            $data += $this->overview($owner, $pets);
        } elseif ($tab === 'transactions') {
            $data += $this->transactions($request, $owner, $pets);
        } elseif ($tab === 'events') {
            $data += $this->events($pets);
        }

        return view('user.profile', $data);
    }

    /** Save name, email, contact number and address. Changing the email also needs the current password. */
    public function update(Request $request): RedirectResponse
    {
        /** @var PetOwner $owner */
        $owner = $request->user();

        $data = $request->validateWithBag('details', [
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('pet_owners', 'email')->ignore($owner->owner_id, 'owner_id')],
            'contact_number' => ['required', 'string', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'address' => ['required', 'string', 'max:255'],
            'current_password' => [
                Rule::requiredIf(fn () => strcasecmp((string) $request->input('email'), $owner->email) !== 0),
                'nullable',
                'current_password',
            ],
        ], [
            'contact_number.regex' => 'Enter a valid contact number (digits, spaces, + or - only).',
            'current_password.required' => 'Enter your password to change your email.',
            'current_password.current_password' => 'That password is not correct.',
        ]);

        unset($data['current_password']);

        $owner->update($data);

        return redirect()->route('profile.show', ['tab' => 'details'])->with('status', 'Your details were saved.');
    }

    /** Profile photo: picking a file submits the form straight away. */
    public function updatePhoto(Request $request): RedirectResponse
    {
        $request->validateWithBag('photo', [
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        /** @var PetOwner $owner */
        $owner = $request->user();

        if ($owner->profile_photo_path) {
            Storage::disk('public')->delete($owner->profile_photo_path);
        }

        $owner->update([
            'profile_photo_path' => $request->file('photo')->store('profile-photos', 'public'),
        ]);

        return redirect()->route('profile.show', ['tab' => 'details'])->with('status', 'Your photo was updated.');
    }

    public function destroyPhoto(Request $request): RedirectResponse
    {
        /** @var PetOwner $owner */
        $owner = $request->user();

        if ($owner->profile_photo_path) {
            Storage::disk('public')->delete($owner->profile_photo_path);
            $owner->update(['profile_photo_path' => null]);
        }

        return redirect()->route('profile.show', ['tab' => 'details'])->with('status', 'Your photo was removed.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8), 'different:current_password'],
        ], [
            'current_password.current_password' => 'That password is not correct.',
            'password.different' => 'Choose a password that is different from your current one.',
        ]);

        $request->user()->update(['password' => $request->input('password')]); // hashed by the model cast

        return redirect()->route('profile.show', ['tab' => 'security'])->with('status', 'Your password was changed.');
    }

    /** Overview tab: stats, upcoming visits, latest transactions, vaccines that need attention. */
    private function overview(PetOwner $owner, Collection $pets): array
    {
        $upcoming = $owner->appointments()
            ->with('pet')
            ->where('appointments.status', 'Confirmed')
            ->whereDate('appointments.appointment_date', '>=', today()->toDateString())
            ->orderBy('appointments.appointment_date')
            ->orderBy('appointments.appointment_time')
            ->get()
            ->filter(fn ($a) => $a->starts_at->isFuture())
            ->values();

        return [
            'upcoming' => $upcoming,
            'visitsDone' => $owner->appointments()->where('appointments.status', 'Completed')->count(),
            'spent' => (float) $owner->serviceTransactions()->sum('total_amount'),
            'recent' => $owner->serviceTransactions()
                ->with(['items', 'appointment.pet'])
                ->orderByDesc('transaction_date')
                ->orderByDesc('transaction_id')
                ->limit(3)
                ->get(),
            'attention' => $pets->filter(fn ($p) => in_array($p->vaccination_status, ['overdue', 'due'], true))->values(),
        ];
    }

    /** Transactions tab: the owner's own records only, with search, pet and date filters. */
    private function transactions(Request $request, PetOwner $owner, Collection $pets): array
    {
        $q = trim((string) $request->query('q', ''));
        $from = $this->date($request->query('from'));
        $to = $this->date($request->query('to'));

        if ($from && $to && $from > $to) {
            [$from, $to] = [$to, $from];
        }

        // Only one of the owner's own pets can be filtered on
        $petId = (int) $request->query('pet');
        if (! $pets->contains('pet_id', $petId)) {
            $petId = 0;
        }

        $base = $owner->serviceTransactions()->with(['items', 'appointment.pet', 'staff']);

        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';

            $base->where(function ($w) use ($like) {
                $w->whereHas('items', fn ($i) => $i->where('service_name', 'like', $like))
                    ->orWhereHas('appointment.pet', fn ($p) => $p->where('pet_name', 'like', $like));
            });
        }

        if ($petId) {
            $base->whereHas('appointment', fn ($a) => $a->where('pet_id', $petId));
        }

        if ($from) {
            $base->whereDate('transaction_date', '>=', $from);
        }

        if ($to) {
            $base->whereDate('transaction_date', '<=', $to);
        }

        $total = (float) (clone $base)->sum('total_amount'); // before ordering, so MySQL has no ORDER BY on a SUM

        $base->orderByDesc('transaction_date')->orderByDesc('transaction_id');

        $page = (clone $base)->paginate(self::PER_PAGE)->withQueryString();

        if ($page->isEmpty() && $page->currentPage() > 1) {
            $page = (clone $base)->paginate(self::PER_PAGE, ['*'], 'page', $page->lastPage())->withQueryString();
        }

        return [
            'transactions' => $page,
            'total' => $total,
            'filters' => ['q' => $q, 'pet' => $petId ?: '', 'from' => $from ?? '', 'to' => $to ?? ''],
            'isFiltered' => $q !== '' || $petId || $from || $to,
            'hasAny' => $owner->serviceTransactions()->exists(),
        ];
    }

    /**
     * My events tab: community events this owner's pets are signed up to (only the owner's own pets are ever read).
     * Upcoming = not ended yet (an event staff marked complete early counts as ended). A cancelled event is kept and labelled by the view.
     */
    private function events(Collection $pets): array
    {
        $rows = EventRegistration::query()
            ->active()
            ->whereIn('pet_id', $pets->pluck('pet_id')->all())
            ->with(['post', 'pet'])
            ->get()
            ->filter(fn ($r) => $r->post && $r->post->isEvent() && $r->post->starts_at && $r->post->ends_at && $r->pet)
            ->groupBy('post_id');

        $events = $rows->map(fn (Collection $regs) => [
            'event' => $regs->first()->post,
            'pets' => $regs->pluck('pet')->sortBy('pet_name')->values(),
            'code' => $regs->pluck('ticket_code')->filter()->first(), // the owner's check-in ID for this event
        ])->values();

        return [
            'upcomingEvents' => $events
                ->reject(fn ($e) => $e['event']->hasEnded())
                ->sortBy(fn ($e) => $e['event']->starts_at->getTimestamp())
                ->values(),
            'pastEvents' => $events
                ->filter(fn ($e) => $e['event']->hasEnded())
                ->sortByDesc(fn ($e) => $e['event']->starts_at->getTimestamp())
                ->take(20)
                ->values(),
        ];
    }

    /** Accept only a real Y-m-d date from the query string; anything else is ignored. */
    private function date(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value)->toDateString() === $value ? $value : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
