<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use App\Models\Pet;
use App\Models\PetOwner;
use App\Models\Vaccination;
use App\Support\VaccinationNotifier;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PatientController extends Controller
{
    private const PER_PAGE = 10;

    /** Entries per page in a patient's visit history and vaccination record. */
    private const PROFILE_PER_PAGE = 4;

    private const SIZES = ['Miniature', 'Small', 'Medium', 'Large', 'Giant'];

    /**
     * The one Patients page. ?view=directory (default) | log | flags, and:
     *   directory: ?q= &species= &status= &page=   -> list;  ?patient=ID -> that patient's profile
     *   log:       ?tab=visit|vaccine &patient=ID  -> the two logging forms
     *   flags:     ?flag=overdue|due &page=         -> vaccination follow-up (overdue / due soon)
     */
    public function index(Request $request): View
    {
        $view = match ($request->query('view')) {
            'log' => 'log',
            'flags' => 'flags',
            default => 'directory',
        };
        $tab = $request->query('tab') === 'vaccine' ? 'vaccine' : 'visit';
        $patientId = ctype_digit((string) $request->query('patient')) ? (int) $request->query('patient') : null;

        $patient = null;
        $patients = null;
        $logPets = [];

        if ($view === 'directory' && $patientId) {
            // All vaccinations are loaded because the status badges look at every dose; the table below is paged separately.
            $patient = Pet::with(['owner', 'vaccinations'])->find($patientId);
        }

        $visits = $vaccinations = null;

        if ($patient) {
            $visits = $this->paged($patient->consultations()->with('staff'), 'visits_page');
            $vaccinations = $this->paged($patient->vaccinations()->with('staff'), 'vax_page');
        }

        if ($view === 'directory' && ! $patient) {
            $patients = $this->directory($request);
        }

        $flags = $view === 'flags' ? $this->flags($request) : null;

        if ($view === 'log') {
            $logPets = Pet::with('owner')
                ->withMax('consultations', 'visit_date')
                ->orderBy('pet_name')
                ->get()
                ->map(function (Pet $p) {
                    $breed = $p->breed ?: $p->species;

                    return [
                        'id' => $p->pet_id,
                        'label' => $p->code . ' · ' . $p->pet_name . ' (' . $breed . ', owner ' . $p->owner->full_name . ')',
                        'pet' => $p->pet_name . ' (' . $breed . ')',
                        'owner' => $p->owner->full_name,
                        'age' => $p->age,
                        'weight' => $p->weight !== null ? $p->weight . ' kg' : '—',
                        'weight_raw' => $p->weight ?? '',
                        'last' => $p->consultations_max_visit_date
                            ? \Illuminate\Support\Carbon::parse($p->consultations_max_visit_date)->format('M j, Y')
                            : 'No visits yet',
                    ];
                })
                ->values();
        }

        return view('staff.patients', [
            'view' => $view,
            'tab' => $tab,
            'patient' => $patient,
            'visits' => $visits,
            'vaccinations' => $vaccinations,
            'patients' => $patients,
            'logPets' => $logPets,
            'flags' => $flags,
            'selectedId' => $patientId,
            'q' => trim((string) $request->query('q')),
            'speciesFilter' => (string) $request->query('species'),
            'statusFilter' => (string) $request->query('status'),
            'speciesList' => Pet::query()->distinct()->orderBy('species')->pluck('species'),
            'owners' => PetOwner::orderBy('full_name')->get(['owner_id', 'full_name', 'contact_number']),
            'sizes' => self::SIZES,
            'vaccineSuggestions' => Vaccination::SUGGESTED,
        ]);
    }

    /** Create a patient record: a pet, for an existing owner or for a brand-new owner. */
    public function store(Request $request): RedirectResponse
    {
        $isNew = $request->input('owner_id') === 'new';

        $data = $request->validateWithBag('create', [
            'owner_id' => ['required', $isNew ? Rule::in(['new']) : Rule::exists('pet_owners', 'owner_id')],
            'owner_name' => [Rule::requiredIf($isNew), 'nullable', 'string', 'max:255'],
            'owner_email' => [Rule::requiredIf($isNew), 'nullable', 'email', 'max:255', Rule::unique('pet_owners', 'email')],
            'owner_contact' => [Rule::requiredIf($isNew), 'nullable', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'owner_address' => [Rule::requiredIf($isNew), 'nullable', 'string', 'max:255'],
            ...$this->petRules(),
        ], [
            'owner_id.required' => 'Choose an existing owner or add a new one.',
            'owner_name.required' => 'Enter the owner\'s full name.',
            'owner_email.required' => 'Enter the owner\'s email.',
            'owner_email.unique' => 'An owner with this email already exists. Pick them from the owner list instead.',
            'owner_contact.required' => 'Enter the owner\'s contact number.',
            'owner_contact.regex' => 'Enter a valid contact number.',
            'owner_address.required' => 'Enter the owner\'s home address.',
        ] + $this->petMessages());

        $pet = DB::transaction(function () use ($data, $isNew) {
            $ownerId = $data['owner_id'];

            if ($isNew) {
                // No one signed up for this owner, so the account gets a random password nobody knows.
                $ownerId = PetOwner::create([
                    'full_name' => $data['owner_name'],
                    'email' => $data['owner_email'],
                    'contact_number' => $data['owner_contact'],
                    'address' => $data['owner_address'],
                    'password' => Str::random(32),
                ])->owner_id;
            }

            return Pet::create(['owner_id' => $ownerId] + $this->petAttributes($data));
        });

        return redirect($this->profileUrl($pet))->with('status', $pet->pet_name . '\'s patient record was created (' . $pet->code . ').');
    }

    public function updatePet(Request $request, Pet $pet): RedirectResponse
    {
        $data = $request->validateWithBag('pet_edit', $this->petRules(), $this->petMessages());

        $pet->update($this->petAttributes($data));

        return redirect($this->profileUrl($pet))->with('status', 'Pet details updated.');
    }

    public function updateOwner(Request $request, Pet $pet): RedirectResponse
    {
        $owner = $pet->owner;

        $data = $request->validateWithBag('owner_edit', [
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('pet_owners', 'email')->ignore($owner->owner_id, 'owner_id')],
            'contact_number' => ['required', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'address' => ['required', 'string', 'max:255'],
        ], [
            'full_name.required' => 'Enter the owner\'s full name.',
            'email.required' => 'Enter the owner\'s email.',
            'email.unique' => 'Another owner already uses this email.',
            'contact_number.required' => 'Enter the owner\'s contact number.',
            'contact_number.regex' => 'Enter a valid contact number.',
            'address.required' => 'Enter the owner\'s home address.',
        ]);

        $owner->update($data);

        return redirect($this->profileUrl($pet))->with('status', 'Owner details updated.');
    }

    public function storeVisit(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('visit', [
            'pet_id' => ['required', Rule::exists('pets', 'pet_id')],
            'visit_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'diagnosis' => ['required', 'string', 'max:255'],
            'treatment' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'pet_id.required' => 'Choose the patient.',
            'visit_date.required' => 'Enter the visit date.',
            'visit_date.before_or_equal' => 'The visit date cannot be in the future.',
            'diagnosis.required' => 'Enter a diagnosis or the reason for the visit.',
        ]);

        $pet = Pet::findOrFail($data['pet_id']);

        Consultation::create($data + ['staff_id' => auth('staff')->id()]);

        return redirect($this->profileUrl($pet))->with('status', 'Visit record saved for ' . $pet->pet_name . '.');
    }

    public function storeVaccination(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('vaccine', [
            'pet_id' => ['required', Rule::exists('pets', 'pet_id')],
            'vaccine_name' => ['required', 'string', 'max:120'],
            'brand' => ['nullable', 'string', 'max:120'],
            'manufacturer' => ['nullable', 'string', 'max:120'],
            'lot_number' => ['nullable', 'string', 'max:60'],
            'lot_expiry' => ['nullable', 'date_format:Y-m-d'],
            'date_administered' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'weight' => ['nullable', 'numeric', 'min:0.1', 'max:200'],
            'next_due_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_administered'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'pet_id.required' => 'Choose the patient.',
            'vaccine_name.required' => 'Enter the vaccine name.',
            'date_administered.required' => 'Enter the date the vaccine was given.',
            'date_administered.before_or_equal' => 'The date administered cannot be in the future.',
            'next_due_date.after_or_equal' => 'The next due date must be on or after the date administered.',
            'weight.numeric' => 'Weight must be a number in kg.',
        ]);

        $pet = Pet::findOrFail($data['pet_id']);

        Vaccination::create($data + ['staff_id' => auth('staff')->id()]);

        return redirect($this->profileUrl($pet))->with('status', 'Vaccination saved for ' . $pet->pet_name . '.');
    }

    public function updateVisit(Request $request, Consultation $consultation): RedirectResponse
    {
        $data = $request->validateWithBag('visit_edit_' . $consultation->consultation_id, [
            'visit_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'diagnosis' => ['required', 'string', 'max:255'],
            'treatment' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'visit_date.required' => 'Enter the visit date.',
            'visit_date.before_or_equal' => 'The visit date cannot be in the future.',
            'diagnosis.required' => 'Enter a diagnosis or the reason for the visit.',
        ]);

        $consultation->update($data);

        return $this->backToProfile($consultation->pet)->with('status', 'Visit record updated.');
    }

    public function destroyVisit(Consultation $consultation): RedirectResponse
    {
        $pet = $consultation->pet;
        $consultation->delete();

        return $this->backToProfile($pet)->with('status', 'Visit record deleted.');
    }

    public function updateVaccination(Request $request, Vaccination $vaccination): RedirectResponse
    {
        $data = $request->validateWithBag('vax_edit_' . $vaccination->vaccination_id, [
            'vaccine_name' => ['required', 'string', 'max:120'],
            'brand' => ['nullable', 'string', 'max:120'],
            'manufacturer' => ['nullable', 'string', 'max:120'],
            'lot_number' => ['nullable', 'string', 'max:60'],
            'lot_expiry' => ['nullable', 'date_format:Y-m-d'],
            'date_administered' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'weight' => ['nullable', 'numeric', 'min:0.1', 'max:200'],
            'next_due_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_administered'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'vaccine_name.required' => 'Enter the vaccine name.',
            'date_administered.required' => 'Enter the date the vaccine was given.',
            'date_administered.before_or_equal' => 'The date administered cannot be in the future.',
            'next_due_date.after_or_equal' => 'The next due date must be on or after the date administered.',
            'weight.numeric' => 'Weight must be a number in kg.',
        ]);

        // A new due date makes any earlier "owner notified" reminder out of date.
        if (($data['next_due_date'] ?? null) !== $vaccination->next_due_date?->format('Y-m-d')) {
            $data['owner_notified_at'] = null;
        }

        $vaccination->update($data);

        return $this->backToProfile($vaccination->pet)->with('status', 'Vaccination record updated.');
    }

    public function destroyVaccination(Vaccination $vaccination): RedirectResponse
    {
        $pet = $vaccination->pet;
        $vaccination->delete();

        return $this->backToProfile($pet)->with('status', 'Vaccination record deleted.');
    }

    /** Overdue flags > Notify owner: email + SMS listing the pet's overdue and due-soon vaccines. */
    public function notifyOwner(Request $request, Pet $pet): RedirectResponse
    {
        $pet->load(['owner', 'vaccinations']);

        $due = $pet->currentVaccinations()
            ->filter(fn (Vaccination $v) => $v->due_status !== 'up_to_date')
            ->sortBy(fn (Vaccination $v) => $v->next_due_date->timestamp)
            ->values();

        $fallback = route('staff.patients', ['view' => 'flags']);
        $back = url()->previous($fallback);
        $back = str_starts_with($back, url('/staff')) ? $back : $fallback;

        if ($due->isEmpty()) {
            return redirect($back)->with('warning', $pet->pet_name . ' has no overdue or due vaccines right now.');
        }

        VaccinationNotifier::send($pet, $due);
        Vaccination::whereIn('vaccination_id', $due->pluck('vaccination_id'))->update(['owner_notified_at' => now()]);

        return redirect($back)->with('status', 'Reminder sent to ' . $pet->owner->full_name . ' about ' . $pet->pet_name . '.');
    }

    // ------------------------------------------------------------------

    /** Back to the profile page the staff member was on, so they stay on the same page of the lists. */
    private function backToProfile(Pet $pet): RedirectResponse
    {
        $previous = url()->previous();

        return redirect(str_starts_with($previous, route('staff.patients')) ? $previous : $this->profileUrl($pet));
    }

    /** One page of a profile list; if the last entry on a page was just deleted, fall back to the new last page. */
    private function paged($query, string $pageName): LengthAwarePaginator
    {
        $page = $query->paginate(self::PROFILE_PER_PAGE, ['*'], $pageName)->withQueryString();

        if ($page->isEmpty() && $page->currentPage() > 1) {
            $page = $query->paginate(self::PROFILE_PER_PAGE, ['*'], $pageName, $page->lastPage())->withQueryString();
        }

        return $page;
    }

    private function profileUrl(Pet $pet): string
    {
        return route('staff.patients', ['patient' => $pet->pet_id]);
    }

    /**
     * Vaccination follow-up: how many pets are overdue / due soon / up to date, and the flagged pets
     * (overdue first, then by how soon the next dose is due). One row per pet.
     */
    private function flags(Request $request): array
    {
        $flag = in_array($request->query('flag'), ['overdue', 'due'], true) ? $request->query('flag') : '';
        $soon = today()->addDays(Vaccination::DUE_WINDOW_DAYS)->toDateString();

        $counts = [];
        foreach (['overdue', 'due', 'up_to_date', 'none'] as $status) {
            $counts[$status] = $this->filterByStatus(Pet::query(), $status)->count();
        }

        $query = Pet::query()
            ->with(['owner', 'vaccinations'])
            ->withMin(['vaccinations as flagged_due' => fn (Builder $v) => $v->current()->where('next_due_date', '<=', $soon)], 'next_due_date')
            ->whereHas('vaccinations', fn (Builder $v) => $v->current()->where('next_due_date', '<=', $soon));

        if ($flag !== '') {
            $this->filterByStatus($query, $flag);
        }

        return [
            'flag' => $flag,
            'counts' => $counts,
            'pets' => $query->orderBy('flagged_due')->orderBy('pet_name')->paginate(self::PER_PAGE)->withQueryString(),
        ];
    }

    /** The searchable, filterable, paged list. */
    private function directory(Request $request): LengthAwarePaginator
    {
        $q = trim((string) $request->query('q'));
        $species = (string) $request->query('species');
        $status = (string) $request->query('status');

        return Pet::query()
            ->with(['owner', 'vaccinations'])
            ->when($q !== '', function (Builder $query) use ($q) {
                $like = '%' . addcslashes($q, '%_\\') . '%';

                $query->where(function (Builder $w) use ($q, $like) {
                    $w->where('pet_name', 'like', $like)
                        ->orWhere('species', 'like', $like)
                        ->orWhere('breed', 'like', $like)
                        ->orWhereHas('owner', fn (Builder $o) => $o->where('full_name', 'like', $like));

                    // "PT-0201" or "201" style IDs
                    if (preg_match('/^pt-?(\d+)$/i', $q, $m)) {
                        $w->orWhere('pet_id', (int) $m[1]);
                    }
                });
            })
            ->when($species !== '', fn (Builder $query) => $query->where('species', $species))
            ->when($status !== '', fn (Builder $query) => $this->filterByStatus($query, $status))
            ->orderBy('pet_name')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    private function filterByStatus(Builder $query, string $status): Builder
    {
        return $query->vaccinationStatus($status);
    }

    private function petRules(): array
    {
        return [
            'pet_name' => ['required', 'string', 'max:100'],
            'species' => ['required', 'string', 'max:50'],
            'breed' => ['required', 'string', 'max:100'],
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'gender' => ['required', Rule::in(['Male', 'Female'])],
            'size' => ['nullable', Rule::in(self::SIZES)],
            'weight' => ['nullable', 'numeric', 'min:0.1', 'max:200'],
        ];
    }

    private function petMessages(): array
    {
        return [
            'pet_name.required' => 'Enter the pet\'s name.',
            'species.required' => 'Enter the species (for example Dog or Cat).',
            'breed.required' => 'Enter the breed (or "Mixed" if unknown).',
            'date_of_birth.required' => 'Enter the date of birth.',
            'date_of_birth.before_or_equal' => 'The date of birth cannot be in the future.',
            'gender.required' => 'Choose the pet\'s gender.',
            'weight.numeric' => 'Weight must be a number in kg.',
        ];
    }

    /** Only the pet columns, from validated data (the create form also carries owner fields). */
    private function petAttributes(array $data): array
    {
        return [
            'pet_name' => $data['pet_name'],
            'species' => $data['species'],
            'breed' => $data['breed'],
            'date_of_birth' => $data['date_of_birth'],
            'gender' => $data['gender'],
            'size' => $data['size'] ?? null,
            'weight' => $data['weight'] ?? null,
        ];
    }
}
