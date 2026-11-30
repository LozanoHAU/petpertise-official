<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\BlockedSlot;
use App\Models\PetOwner;
use App\Support\AppointmentNotifier;
use App\Support\ClinicSchedule;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AppointmentController extends Controller
{
    /** The page: stats, calendar (day / week / month), appointment details, slot settings, recent bookings. */
    public function index(Request $request): View
    {
        $schedule = new ClinicSchedule();

        $view = in_array($request->query('view'), ['day', 'week', 'month'], true) ? $request->query('view') : 'day';
        $date = $this->dateFrom($request->query('date'));

        // Visible date range for the chosen view
        if ($view === 'day') {
            $from = $date->copy();
            $to = $date->copy();
        } elseif ($view === 'week') {
            $from = $date->copy()->startOfWeek();
            $to = $date->copy()->endOfWeek();
        } else {
            $from = $date->copy()->startOfMonth()->startOfWeek();
            $to = $date->copy()->endOfMonth()->endOfWeek();
        }

        $appointments = Appointment::with('pet.owner')
            ->whereBetween('appointment_date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('appointment_time')
            ->get();
        $byDate = $appointments->groupBy(fn (Appointment $a) => $a->appointment_date->toDateString());

        $rows = $weekDays = $weeks = [];

        if ($view === 'day') {
            $rows = $this->dayRows($date, $appointments, $schedule);
        } elseif ($view === 'week') {
            $weekDays = $this->daysBetween($from, $to, $byDate, $schedule, null);
        } else {
            $weeks = array_chunk($this->daysBetween($from, $to, $byDate, $schedule, $date->month), 7);
        }

        [$prev, $next] = match ($view) {
            'day' => [$date->copy()->subDay(), $date->copy()->addDay()],
            'week' => [$date->copy()->subWeek(), $date->copy()->addWeek()],
            default => [$date->copy()->subMonthNoOverflow(), $date->copy()->addMonthNoOverflow()],
        };

        $label = match ($view) {
            'day' => $date->format('l, M j'),
            'month' => $date->format('F Y'),
            default => $from->month === $to->month
                ? $from->format('M j') . ' – ' . $to->format('j, Y')
                : $from->format('M j') . ' – ' . $to->format('M j, Y'),
        };

        // Appointment details (opened from the calendar or the recent list)
        $selected = null;
        $duration = null;
        if (ctype_digit((string) $request->query('appointment'))) {
            $selected = Appointment::with(['pet.owner', 'staff'])->find($request->query('appointment'));
        }
        if ($selected) {
            $service = collect(config('clinic.services'))->firstWhere('title', $selected->purpose);
            $duration = $service['duration'] ?? ($schedule->slotMinutes() . ' minutes');
        }

        $editBlock = ctype_digit((string) $request->query('edit_block'))
            ? BlockedSlot::find($request->query('edit_block'))
            : null;

        $blocks = BlockedSlot::query()
            ->where(fn ($q) => $q->whereNull('block_date')->orWhere('block_date', '>=', today()->toDateString()))
            ->orderByRaw('block_date is not null')
            ->orderBy('block_date')
            ->orderBy('start_time')
            ->get();

        $counts = Appointment::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        $owners = PetOwner::with('pets')->orderBy('full_name')->get()->map(fn (PetOwner $o) => [
            'id' => $o->owner_id,
            'name' => $o->full_name . ' · ' . $o->contact_number,
            'pets' => $o->pets->map(fn ($p) => ['id' => $p->pet_id, 'name' => $p->pet_name . ' (' . $p->species . ')'])->values(),
        ])->values();

        return view('staff.appointments', [
            'view' => $view,
            'date' => $date,
            'label' => $label,
            'prev' => $prev,
            'next' => $next,
            'rows' => $rows,
            'weekDays' => $weekDays,
            'weeks' => $weeks,
            'selected' => $selected,
            'duration' => $duration,
            'hours' => $schedule->weeklyHours(),
            'slotMinutes' => $schedule->slotMinutes(),
            'blocks' => $blocks,
            'editBlock' => $editBlock,
            'owners' => $owners,
            'services' => collect(config('clinic.services'))->map(fn ($s) => $s['title']),
            'stats' => [
                'scheduled' => (int) ($counts['Confirmed'] ?? 0),
                'completed' => (int) ($counts['Completed'] ?? 0),
                'cancelled' => (int) ($counts['Cancelled'] ?? 0),
            ],
            'recent' => Appointment::with('pet.owner')->latest()->limit(5)->get(),
        ]);
    }

    /** JSON: the slots for one date, used by "New appointment" and "Reschedule". */
    public function slots(Request $request): JsonResponse
    {
        $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'ignore' => ['nullable', 'integer'],
        ]);

        $date = Carbon::parse($request->input('date'))->startOfDay();
        $schedule = new ClinicSchedule();

        if ($date->lt(today())) {
            return response()->json(['message' => 'Pick today or a later date.', 'slots' => []]);
        }

        if (! $schedule->isOpenDay($date)) {
            return response()->json(['message' => 'The clinic is closed on this date.', 'slots' => []]);
        }

        $taken = Appointment::query()
            ->whereNotNull('slot_lock')
            ->whereDate('appointment_date', $date->toDateString())
            ->when($request->filled('ignore'), fn ($q) => $q->where('appointment_id', '!=', $request->integer('ignore')))
            ->pluck('slot_lock')
            ->flip();

        $slots = collect($schedule->slotTimes($date))->map(fn (string $time) => [
            'time' => $time,
            'label' => Carbon::createFromFormat('H:i', $time)->format('g:i A'),
            'available' => ! isset($taken[$date->toDateString() . ' ' . $time]),
        ])->values();

        return response()->json([
            'message' => $slots->isEmpty() ? 'No times are open on this date (blocked).' : null,
            'slots' => $slots,
        ]);
    }

    /** Staff create an appointment (walk-in or phone booking): pick the owner, then one of their pets. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('new', [
            'owner_id' => ['required', 'exists:pet_owners,owner_id'],
            'pet_id' => ['required', Rule::exists('pets', 'pet_id')->where('owner_id', $request->input('owner_id'))],
            'service' => ['required', Rule::in(array_keys(config('clinic.services')))],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'symptom_notes' => ['nullable', 'string', 'max:500'],
        ], [
            'owner_id.required' => 'Choose the pet owner.',
            'pet_id.required' => 'Choose one of that owner\'s pets.',
            'pet_id.exists' => 'That pet does not belong to the chosen owner.',
            'service.required' => 'Choose a service.',
            'date.required' => 'Pick a date.',
            'time.required' => 'Pick a time slot.',
        ]);

        $date = Carbon::parse($data['date'])->startOfDay();

        if (! (new ClinicSchedule())->isBookable($date, $data['time'], true)) {
            return $this->newFailed($request, 'That time is not available. Pick another slot.');
        }

        $lock = $date->toDateString() . ' ' . $data['time'];

        try {
            $appointment = DB::transaction(function () use ($lock, $data, $date) {
                if (Appointment::where('slot_lock', $lock)->lockForUpdate()->exists()) {
                    return null;
                }

                return Appointment::create([
                    'pet_id' => $data['pet_id'],
                    'staff_id' => Appointment::defaultStaffId(),
                    'purpose' => config("clinic.services.{$data['service']}.title"),
                    'appointment_date' => $date->toDateString(),
                    'appointment_time' => $data['time'] . ':00',
                    'status' => 'Confirmed',
                    'symptom_notes' => $data['symptom_notes'] ?? null,
                    'slot_lock' => $lock,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            $appointment = null;
        }

        if (! $appointment) {
            return $this->newFailed($request, 'Someone just took that slot. Pick another time.');
        }

        AppointmentNotifier::send($appointment, 'confirmation');

        return redirect($this->detailsUrl($appointment))->with('status', 'Appointment created. The owner was sent a confirmation.');
    }

    /** Change status: Scheduled (stored as Confirmed), Completed or Cancelled. Cancelling frees the slot and tells the owner. */
    public function updateStatus(Request $request, Appointment $appointment): RedirectResponse
    {
        $request->validate(['status' => ['required', Rule::in(['Scheduled', 'Completed', 'Cancelled'])]]);

        $new = $request->input('status') === 'Scheduled' ? 'Confirmed' : $request->input('status');
        $back = $this->detailsUrl($appointment);

        if ($appointment->status === $new) {
            return redirect($back);
        }

        $lock = $appointment->appointment_date->toDateString() . ' ' . substr($appointment->appointment_time, 0, 5);

        try {
            DB::transaction(function () use ($appointment, $new, $lock) {
                if ($new === 'Cancelled') {
                    $appointment->update(['status' => $new, 'slot_lock' => null]); // releases the slot

                    return;
                }

                if ($new === 'Confirmed' && ! $appointment->slot_lock) {
                    // re-opening a cancelled appointment: take the slot back if it is still free
                    if (Appointment::where('slot_lock', $lock)->lockForUpdate()->exists()) {
                        throw new \DomainException('slot taken');
                    }
                    $appointment->update(['status' => $new, 'slot_lock' => $lock]);

                    return;
                }

                $appointment->update(['status' => $new]);
            });
        } catch (\DomainException | UniqueConstraintViolationException) {
            return redirect($back)->with('warning', 'That time slot has been taken since this was cancelled. Reschedule it to a new time instead.');
        }

        if ($new === 'Cancelled') {
            AppointmentNotifier::send($appointment, 'cancelled');

            return redirect($back)->with('status', 'Appointment cancelled. The slot is open again and the owner was notified.');
        }

        $label = $new === 'Confirmed' ? 'Scheduled' : $new;

        return redirect($back)->with('status', "Marked as {$label}.");
    }

    /** Move a scheduled appointment to another open slot and tell the owner. */
    public function reschedule(Request $request, Appointment $appointment): RedirectResponse
    {
        if ($appointment->status !== 'Confirmed') {
            return redirect($this->detailsUrl($appointment))
                ->with('warning', 'Only scheduled appointments can be rescheduled. Set it back to Scheduled first.');
        }

        $data = $request->validateWithBag('reschedule', [
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
        ], [
            'date.required' => 'Pick the new date.',
            'time.required' => 'Pick the new time.',
        ]);

        $date = Carbon::parse($data['date'])->startOfDay();
        $newLock = $date->toDateString() . ' ' . $data['time'];
        $currentLock = $appointment->appointment_date->toDateString() . ' ' . substr($appointment->appointment_time, 0, 5);

        if ($newLock === $currentLock) {
            return $this->rescheduleFailed($request, 'That is already the current time.');
        }

        if (! (new ClinicSchedule())->isBookable($date, $data['time'], true)) {
            return $this->rescheduleFailed($request, 'That time is not available. Pick another slot.');
        }

        $previous = $appointment->starts_at->format('D, M j') . ' at ' . $appointment->time_label;

        try {
            $moved = DB::transaction(function () use ($appointment, $date, $data, $newLock) {
                $taken = Appointment::where('slot_lock', $newLock)
                    ->where('appointment_id', '!=', $appointment->appointment_id)
                    ->lockForUpdate()
                    ->exists();

                if ($taken) {
                    return false;
                }

                $appointment->update([
                    'appointment_date' => $date->toDateString(),
                    'appointment_time' => $data['time'] . ':00',
                    'slot_lock' => $newLock,
                    'reminder_sent_at' => null, // so the owner gets a reminder for the new time
                ]);

                return true;
            });
        } catch (UniqueConstraintViolationException) {
            $moved = false;
        }

        if (! $moved) {
            return $this->rescheduleFailed($request, 'Someone just took that slot. Pick another time.');
        }

        $appointment->refresh();
        AppointmentNotifier::send($appointment, 'rescheduled', $previous);

        return redirect($this->detailsUrl($appointment))->with('status', 'Appointment rescheduled. The owner was notified.');
    }

    // ------------------------------------------------------------------

    private function dateFrom(?string $value): Carbon
    {
        if ($value && Carbon::hasFormat($value, 'Y-m-d')) {
            return Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
        }

        return today();
    }

    private function detailsUrl(Appointment $appointment): string
    {
        return route('staff.appointments', [
            'view' => 'day',
            'date' => $appointment->appointment_date->toDateString(),
            'appointment' => $appointment->appointment_id,
        ]);
    }

    private function newFailed(Request $request, string $message): RedirectResponse
    {
        return back()->withInput()->withErrors(['time' => $message], 'new');
    }

    private function rescheduleFailed(Request $request, string $message): RedirectResponse
    {
        return back()->withInput()->withErrors(['time' => $message], 'reschedule');
    }

    /** Rows for the day timeline: appointments, open slots, blocked stretches and a closed notice. */
    private function dayRows(Carbon $date, Collection $appointments, ClinicSchedule $schedule): array
    {
        $grid = $schedule->isOpenDay($date) ? $schedule->gridTimes($date) : [];

        // Appointments that are outside today's grid (hours changed later) are still shown.
        $times = collect($grid)
            ->merge($appointments->map(fn (Appointment $a) => substr($a->appointment_time, 0, 5)))
            ->unique()
            ->sort()
            ->values();

        $rows = [];

        if ($grid === []) {
            $rows[] = ['type' => 'closed', 'time' => null];
        }

        foreach ($times as $time) {
            $inGrid = in_array($time, $grid, true);
            $here = $appointments->filter(fn (Appointment $a) => substr($a->appointment_time, 0, 5) === $time);

            foreach ($here as $appointment) {
                $rows[] = ['type' => 'appointment', 'time' => $time, 'appointment' => $appointment];
            }

            // A slot is "taken" unless every appointment there was cancelled.
            if (! $inGrid || $here->contains(fn (Appointment $a) => $a->status !== 'Cancelled')) {
                continue;
            }

            $block = $schedule->blockFor($date, $time);

            if ($block) {
                $last = $rows ? $rows[array_key_last($rows)] : null;

                // merge consecutive slots of the same block into one row
                if ($last && $last['type'] === 'blocked' && $last['block']->id === $block->id) {
                    continue;
                }

                $rows[] = ['type' => 'blocked', 'time' => $time, 'block' => $block];

                continue;
            }

            $rows[] = ['type' => 'open', 'time' => $time];
        }

        return $rows;
    }

    /** One entry per calendar day for the week and month views. */
    private function daysBetween(Carbon $from, Carbon $to, Collection $byDate, ClinicSchedule $schedule, ?int $month): array
    {
        $days = [];

        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $days[] = [
                'date' => $d->copy(),
                'inMonth' => $month === null || $d->month === $month,
                'closed' => ! $schedule->isOpenDay($d),
                'appointments' => $byDate->get($d->toDateString(), collect()),
            ];
        }

        return $days;
    }
}
