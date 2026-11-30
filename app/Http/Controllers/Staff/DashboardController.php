<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\Pet;
use App\Models\Vaccination;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $staff = Auth::guard('staff')->user();
        $now = now();
        $today = $now->toDateString();

        $hour = (int) $now->format('G');
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

        // Today's counts. Cancelled bookings are not counted as scheduled.
        $byStatus = Appointment::query()
            ->whereDate('appointment_date', $today)
            ->whereIn('status', ['Confirmed', 'Completed'])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $confirmed = (int) ($byStatus['Confirmed'] ?? 0);
        $completed = (int) ($byStatus['Completed'] ?? 0);

        // Next confirmed appointment today that has not started yet.
        $next = $this->withPetAndOwner(Appointment::query())
            ->whereDate('appointments.appointment_date', $today)
            ->where('appointments.status', 'Confirmed')
            ->where('appointments.appointment_time', '>=', $now->format('H:i:s'))
            ->orderBy('appointments.appointment_time')
            ->first();

        // Recent activity: the latest bookings by pet owners, plus visits and vaccinations logged by staff.
        $bookings = $this->withPetAndOwner(Appointment::query())
            ->latest('appointments.created_at')
            ->limit(7)
            ->get()
            ->map(fn ($a) => [
                'type' => 'booking',
                'icon' => 'calendar',
                'title' => "{$a->owner_name} booked {$a->purpose} for {$a->pet_name}",
                'subtitle' => ($a->breed ?: $a->species) . ', slot ' . $a->starts_at->format('l, M j') . ' at ' . $a->time_label,
                'badge' => $a->status,
                'at' => $a->created_at,
            ]);

        $visits = Consultation::with(['pet', 'staff'])->latest()->limit(7)->get()->map(fn ($c) => [
            'type' => 'record',
            'icon' => 'file-plus',
            'title' => ($c->staff?->full_name ?? 'Staff') . ' logged a visit for ' . $c->pet->pet_name,
            'subtitle' => $c->diagnosis . ', ' . $c->visit_date->format('M j, Y'),
            'badge' => 'Visit',
            'at' => $c->created_at,
        ]);

        $shots = Vaccination::with(['pet', 'staff'])->latest()->limit(7)->get()->map(fn ($v) => [
            'type' => 'record',
            'icon' => 'syringe',
            'title' => ($v->staff?->full_name ?? 'Staff') . ' logged a ' . $v->vaccine_name . ' vaccination for ' . $v->pet->pet_name,
            'subtitle' => $v->next_due_date ? 'Next due ' . $v->next_due_date->format('M j, Y') : 'No next dose scheduled',
            'badge' => 'Vaccination',
            'at' => $v->created_at,
        ]);

        $recent = $bookings->concat($visits)->concat($shots)->sortByDesc('at')->take(10)->values();

        // Clinic hours come from config/clinic.php.
        $opens = config('clinic.opens');
        $closes = config('clinic.closes');
        $isOpenDay = in_array($now->isoWeekday(), config('clinic.open_days'), true)
            && ! in_array($today, config('clinic.closed_dates'), true);
        $isOpen = $isOpenDay && $now->format('H:i') >= $opens && $now->format('H:i') < $closes;

        return view('staff.dashboard', [
            'staff' => $staff,
            'greeting' => $greeting,
            'dateLabel' => $now->format('l, F j, Y'),
            'clinicOpen' => $isOpen,
            'clinicHours' => Carbon::createFromFormat('H:i', $opens)->format('g:i A')
                .' to '.Carbon::createFromFormat('H:i', $closes)->format('g:i A'),
            'confirmed' => $confirmed,
            'completed' => $completed,
            'total' => $confirmed + $completed,
            'next' => $next,
            'recent' => $recent,
            'recentTotal' => Appointment::count() + Consultation::count() + Vaccination::count(),
            'vaccination' => $this->vaccinationAlert(),
        ]);
    }

    /** Vaccination alert: how many pets are overdue / due soon, and the three most urgent. */
    private function vaccinationAlert(): array
    {
        $soon = today()->addDays(Vaccination::DUE_WINDOW_DAYS)->toDateString();

        $pets = Pet::query()
            ->with(['owner', 'vaccinations'])
            ->withMin(['vaccinations as flagged_due' => fn ($v) => $v->current()->where('next_due_date', '<=', $soon)], 'next_due_date')
            ->vaccinationStatus('flagged')
            ->orderBy('flagged_due')
            ->orderBy('pet_name')
            ->limit(3)
            ->get()
            ->map(function (Pet $p) {
                $v = $p->currentVaccinations()
                    ->filter(fn (Vaccination $x) => $x->due_status !== 'up_to_date')
                    ->sortBy(fn (Vaccination $x) => $x->next_due_date->timestamp)
                    ->first();

                return $v ? [
                    'id' => $p->pet_id,
                    'pet' => $p->pet_name,
                    'owner' => $p->owner->full_name,
                    'vaccine' => $v->vaccine_name,
                    'label' => $v->status_label,
                    'status' => $v->due_status,
                ] : null;
            })
            ->filter()
            ->values();

        return [
            'hasData' => Vaccination::exists(),
            'overdue' => Pet::query()->vaccinationStatus('overdue')->count(),
            'due' => Pet::query()->vaccinationStatus('due')->count(),
            'pets' => $pets,
        ];
    }

    /** Adds pet_name, species, breed and owner_name to each appointment row. */
    private function withPetAndOwner(Builder $query): Builder
    {
        return $query
            ->join('pets', 'pets.pet_id', '=', 'appointments.pet_id')
            ->join('pet_owners', 'pet_owners.owner_id', '=', 'pets.owner_id')
            ->select(
                'appointments.*',
                'pets.pet_name',
                'pets.species',
                'pets.breed',
                'pet_owners.full_name as owner_name',
            );
    }
}
