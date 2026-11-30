<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\BlockedSlot;
use App\Models\ClinicHour;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Slot Settings on the staff Appointments page: weekly hours, slot length and blocked times. */
class ScheduleSettingsController extends Controller
{
    private const DAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

    /** Save weekly hours + default slot length. Existing appointments are never changed. */
    public function updateHours(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('hours', [
            'slot_minutes' => ['required', Rule::in([10, 15, 20, 30, 45, 60])],
            'hours' => ['required', 'array'],
            'hours.*.opens' => ['nullable', 'date_format:H:i'],
            'hours.*.closes' => ['nullable', 'date_format:H:i'],
        ]);

        $errors = [];
        foreach (self::DAYS as $weekday => $name) {
            $open = $request->boolean("hours.$weekday.open");
            $opens = $data['hours'][$weekday]['opens'] ?? null;
            $closes = $data['hours'][$weekday]['closes'] ?? null;

            if ($open && (! $opens || ! $closes || $closes <= $opens)) {
                $errors["hours.$weekday"] = "$name: set an opening time that is earlier than the closing time.";
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors)->errorBag('hours');
        }

        DB::transaction(function () use ($request, $data) {
            foreach (self::DAYS as $weekday => $name) {
                $existing = ClinicHour::where('weekday', $weekday)->first();
                $row = $data['hours'][$weekday] ?? [];

                ClinicHour::updateOrCreate(['weekday' => $weekday], [
                    'is_open' => $request->boolean("hours.$weekday.open"),
                    // a closed day keeps its old times if the fields were left empty
                    'opens' => ($row['opens'] ?? null) ?: $existing?->opens,
                    'closes' => ($row['closes'] ?? null) ?: $existing?->closes,
                ]);
            }

            DB::table('clinic_settings')->updateOrInsert(
                ['key' => 'slot_minutes'],
                ['value' => (string) $data['slot_minutes'], 'updated_at' => now(), 'created_at' => now()],
            );
        });

        return $this->back()->with('status', 'Availability saved. Owners now see the new hours when booking.');
    }

    public function storeBlock(Request $request): RedirectResponse
    {
        $block = BlockedSlot::create($this->validatedBlock($request));

        return $this->afterBlock($block, 'Time blocked.');
    }

    public function updateBlock(Request $request, BlockedSlot $block): RedirectResponse
    {
        $block->update($this->validatedBlock($request));

        return $this->afterBlock($block, 'Blocked time updated.');
    }

    public function destroyBlock(BlockedSlot $block): RedirectResponse
    {
        $block->delete();

        return $this->back()->with('status', 'Block removed. Those times are open for booking again.');
    }

    // ------------------------------------------------------------------

    private function validatedBlock(Request $request): array
    {
        $data = $request->validateWithBag('block', [
            'reason' => ['required', 'string', 'max:80'],
            'block_date' => ['nullable', 'date_format:Y-m-d'],
            'repeat_days' => ['nullable', 'array'],
            'repeat_days.*' => ['integer', 'between:1,7'],
            'all_day' => ['nullable', 'boolean'],
            'start_time' => ['nullable', 'required_without:all_day', 'date_format:H:i'],
            'end_time' => ['nullable', 'required_without:all_day', 'date_format:H:i', 'after:start_time'],
        ], [
            'start_time.required_without' => 'Pick a start and end time, or tick "All day".',
            'end_time.required_without' => 'Pick a start and end time, or tick "All day".',
            'end_time.after' => 'The end time must be later than the start time.',
        ]);

        $repeat = collect($data['repeat_days'] ?? [])->map(fn ($d) => (int) $d)->unique()->sort()->values()->all();

        if (! $repeat && empty($data['block_date'])) {
            throw ValidationException::withMessages([
                'block_date' => 'Pick a date, or choose the days this repeats every week.',
            ])->errorBag('block');
        }

        $allDay = $request->boolean('all_day');

        return [
            'reason' => $data['reason'],
            // repeating days win over a date
            'block_date' => $repeat ? null : $data['block_date'],
            'repeat_days' => $repeat ?: null,
            'start_time' => $allDay ? null : $data['start_time'],
            'end_time' => $allDay ? null : $data['end_time'],
        ];
    }

    /** Tell staff if already-scheduled appointments sit inside the new block (they are not touched). */
    private function afterBlock(BlockedSlot $block, string $message): RedirectResponse
    {
        $clashes = Appointment::query()
            ->where('status', 'Confirmed')
            ->whereDate('appointment_date', '>=', today()->toDateString())
            ->get()
            ->filter(fn (Appointment $a) => $block->appliesTo($a->appointment_date)
                && $block->coversTime(substr($a->appointment_time, 0, 5)))
            ->count();

        $redirect = $this->back()->with('status', $message);

        if ($clashes > 0) {
            $redirect->with('warning', $clashes . ($clashes === 1 ? ' scheduled appointment falls' : ' scheduled appointments fall')
                . ' inside this block and ' . ($clashes === 1 ? 'was' : 'were') . ' not changed. Reschedule or cancel from the calendar.');
        }

        return $redirect;
    }

    private function back(): RedirectResponse
    {
        return redirect()->route('staff.appointments')->with('open_panel', 'settings');
    }
}
