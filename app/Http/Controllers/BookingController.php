<?php

namespace App\Http\Controllers;

use App\Mail\AppointmentMail;
use App\Models\Appointment;
use App\Support\ClinicSchedule;
use App\Support\SmsSender;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    private ?ClinicSchedule $schedule = null;

    /** Booking page for one service. */
    public function create(string $service)
    {
        $details = $this->service($service);
        $owner = auth()->user();
        $pets = $owner->pets()->orderBy('pet_name')->get();

        // Only the signed-in owner's pets are ever sent to the page.
        $petData = $pets->mapWithKeys(fn ($pet) => [$pet->pet_id => [
            'name' => $pet->pet_name,
            'species' => $pet->species,
            'breed' => $pet->breed ?: '—',
            'age' => $pet->age,
            'gender' => $pet->gender,
            'size' => $pet->size ?: '—',
            'weight' => $pet->weight !== null ? $pet->weight . ' kg' : '—',
        ]]);

        return view('user.book-appointment', [
            'slug' => $service,
            'service' => $details,
            'owner' => $owner,
            'pets' => $pets,
            'petData' => $petData,
            'symptoms' => config('clinic.symptoms'),
        ]);
    }

    /** One week of slots as JSON: GET /book/{service}/availability?start=YYYY-MM-DD */
    public function availability(Request $request, string $service): JsonResponse
    {
        $this->service($service);
        $request->validate(['start' => ['nullable', 'date_format:Y-m-d']]);

        $thisMonday = now()->startOfWeek();
        $maxMonday = now()->addWeeks((int) config('clinic.booking_window_weeks'))->startOfWeek();

        $monday = $request->filled('start')
            ? Carbon::parse($request->input('start'))->startOfWeek()
            : $thisMonday->copy();

        if ($monday->lt($thisMonday)) {
            $monday = $thisMonday->copy();
        } elseif ($monday->gt($maxMonday)) {
            $monday = $maxMonday->copy();
        }

        $sunday = $monday->copy()->addDays(6);

        // Slots currently held by an active appointment, e.g. "2026-11-10 09:00"
        $taken = array_flip(
            Appointment::whereNotNull('slot_lock')
                ->whereBetween('appointment_date', [$monday->toDateString(), $sunday->toDateString()])
                ->pluck('slot_lock')
                ->all()
        );

        $schedule = $this->schedule();

        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $date = $monday->copy()->addDays($i);

            if (! $schedule->isOpenWeekday($date)) {
                continue; // weekly closure (e.g. Sunday) is not listed
            }

            $slots = [];
            // On a closed or fully blocked day show the grid greyed out instead of nothing.
            $times = $schedule->slotTimes($date) ?: $schedule->gridTimes($date);
            foreach ($times as $time) {
                $available = $this->slotIsBookable($date, $time)
                    && ! isset($taken[$date->toDateString() . ' ' . $time]);

                $slots[] = [
                    'time' => $time,
                    'label' => Carbon::parse($time)->format('g:i A'),
                    'period' => $time < '12:00' ? 'morning' : 'afternoon',
                    'available' => $available,
                ];
            }

            $anyFree = collect($slots)->contains('available', true);
            $note = null;
            if ($schedule->isClosedAllDay($date)) {
                $note = 'Closed';
            } elseif ($date->lt(now()->startOfDay())) {
                $note = 'Past';
            } elseif (! $anyFree) {
                $note = 'Fully booked';
            }

            $days[] = [
                'date' => $date->toDateString(),
                'weekday' => $date->format('l'),
                'display' => $date->format('d/m/Y'),
                'note' => $note,
                'slots' => $slots,
            ];
        }

        $first = $monday;
        $last = $monday->copy()->addDays(5);
        $label = $first->month === $last->month
            ? $first->format('M j') . ' – ' . $last->format('j, Y')
            : $first->format('M j') . ' – ' . $last->format('M j, Y');

        return response()->json([
            'start' => $monday->toDateString(),
            'label' => $label,
            'prev' => $monday->gt($thisMonday) ? $monday->copy()->subWeek()->toDateString() : null,
            'next' => $monday->lt($maxMonday) ? $monday->copy()->addWeek()->toDateString() : null,
            'days' => $days,
        ]);
    }

    /** Save the booking. Re-checks the slot at this exact moment (step 12). */
    public function store(Request $request, string $service): RedirectResponse
    {
        $details = $this->service($service);
        $owner = auth()->user();

        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            // the pet must belong to the signed-in owner
            'pet_id' => ['required', Rule::exists('pets', 'pet_id')->where('owner_id', $owner->owner_id)],
            'symptoms' => ['nullable', 'array'],
            'symptoms.*' => ['string', Rule::in(config('clinic.symptoms'))],
            'symptom_notes' => ['nullable', 'string', 'max:500'],
        ], [
            'date.required' => 'Please pick a date and time.',
            'time.required' => 'Please pick a time slot.',
            'pet_id.required' => 'Please choose which pet this appointment is for.',
            'pet_id.exists' => 'Please choose one of your saved pets.',
        ]);

        $date = Carbon::parse($data['date'])->startOfDay();

        if (! $this->slotIsBookable($date, $data['time'])) {
            return $this->slotUnavailable($request);
        }

        $lock = $date->toDateString() . ' ' . $data['time'];

        try {
            $appointment = DB::transaction(function () use ($lock, $data, $details, $date) {
                if (Appointment::where('slot_lock', $lock)->lockForUpdate()->exists()) {
                    return null; // someone else just took it
                }

                return Appointment::create([
                    'pet_id' => $data['pet_id'],
                    'purpose' => $details['title'],
                    'appointment_date' => $date->toDateString(),
                    'appointment_time' => $data['time'] . ':00',
                    'staff_id' => Appointment::defaultStaffId(), // Dr. Vet is the only veterinarian
                    'status' => 'Confirmed', // no staff approval step
                    'symptoms' => array_values(array_unique($data['symptoms'] ?? [])),
                    'symptom_notes' => $data['symptom_notes'] ?? null,
                    'slot_lock' => $lock,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            $appointment = null; // two requests raced; the unique index caught it
        }

        if (! $appointment) {
            return $this->slotUnavailable($request);
        }

        $appointment->load('pet.owner');
        $this->notify($appointment);

        return redirect()->route('book.confirmation', $appointment);
    }

    public function confirmation(Appointment $appointment)
    {
        $appointment->load('pet.owner');

        // Owners can only see their own appointments.
        abort_unless((int) $appointment->pet->owner_id === (int) auth()->id(), 404);

        return view('user.appointment-confirmation', [
            'appointment' => $appointment,
            'owner' => $appointment->pet->owner,
        ]);
    }

    // ------------------------------------------------------------------

    private function service(string $slug): array
    {
        $service = config("clinic.services.$slug");
        abort_unless($service, 404);

        return $service;
    }

    private function schedule(): ClinicSchedule
    {
        return $this->schedule ??= new ClinicSchedule();
    }

    /** Open, not blocked, in the future, and inside the booking window. (Does not check other bookings.) */
    private function slotIsBookable(Carbon $date, string $time): bool
    {
        return $this->schedule()->isBookable($date, $time);
    }

    private function slotUnavailable(Request $request): RedirectResponse
    {
        return back()
            ->withInput($request->except(['date', 'time']))
            ->withErrors(['slot' => 'Sorry, that time slot was just taken or is no longer available. Please pick another one.']);
    }

    /** Confirmation by email and SMS. A failure here must not undo the booking. */
    private function notify(Appointment $appointment): void
    {
        $owner = $appointment->pet->owner;

        try {
            Mail::to($owner->email)->send(new AppointmentMail($appointment, 'confirmation'));
        } catch (\Throwable $e) {
            Log::error('Confirmation email failed: ' . $e->getMessage());
        }

        SmsSender::send($owner->contact_number, sprintf(
            config('clinic.short_name') . ': %s for %s is confirmed on %s at %s. Changes: call %s at least %d hours before.',
            $appointment->purpose,
            $appointment->pet->pet_name,
            $appointment->starts_at->format('M j'),
            $appointment->time_label,
            config('clinic.phone'),
            config('clinic.cancellation_hours'),
        ));
    }
}
