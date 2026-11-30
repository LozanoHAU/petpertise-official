<?php

namespace App\Support;

use App\Models\BlockedSlot;
use App\Models\ClinicHour;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * One place that knows when the clinic can take appointments.
 * Used by the owner booking page and by the staff Appointments page, so both always agree.
 *
 * Opening hours, blocked times and slot length live in the database (edited from Slot Settings).
 * config/clinic.php is only the starting default and still supplies closed_dates and the booking window.
 */
class ClinicSchedule
{
    private ?Collection $hours = null;

    private ?int $slotMinutes = null;

    /** @var array<string, Collection> */
    private array $blockCache = [];

    public function slotMinutes(): int
    {
        if ($this->slotMinutes === null) {
            $value = DB::table('clinic_settings')->where('key', 'slot_minutes')->value('value');
            $this->slotMinutes = max(5, (int) ($value ?: config('clinic.slot_minutes', 30)));
        }

        return $this->slotMinutes;
    }

    /** Opening hours for the weekday of $date, or null if the clinic is normally closed that weekday. */
    public function hoursFor(Carbon $date): ?array
    {
        $row = $this->hours()->get($date->isoWeekday());

        if ($row) {
            return $row->is_open && $row->opens && $row->closes
                ? ['opens' => substr($row->opens, 0, 5), 'closes' => substr($row->closes, 0, 5)]
                : null;
        }

        if (! in_array($date->isoWeekday(), config('clinic.open_days', []), true)) {
            return null;
        }

        return ['opens' => config('clinic.opens'), 'closes' => config('clinic.closes')];
    }

    /** Open on this weekday in the weekly hours (ignores holidays). */
    public function isOpenWeekday(Carbon $date): bool
    {
        return $this->hoursFor($date) !== null;
    }

    /** Open on this weekday and not a closed date from config. */
    public function isOpenDay(Carbon $date): bool
    {
        return $this->isOpenWeekday($date)
            && ! in_array($date->toDateString(), config('clinic.closed_dates', []), true);
    }

    /** True when nobody can book anything that day (closed, holiday, or blocked all day). */
    public function isClosedAllDay(Carbon $date): bool
    {
        return ! $this->isOpenDay($date) || $this->slotTimes($date) === [];
    }

    /** Every slot start time inside opening hours, e.g. ['08:00', '08:30', ...], blocked or not. */
    public function gridTimes(Carbon $date): array
    {
        $hours = $this->hoursFor($date);

        if (! $hours) {
            return [];
        }

        $step = $this->slotMinutes();
        $cursor = Carbon::createFromTimeString($hours['opens']);
        $close = Carbon::createFromTimeString($hours['closes']);
        $times = [];

        while ($cursor->copy()->addMinutes($step)->lte($close)) {
            $times[] = $cursor->format('H:i');
            $cursor->addMinutes($step);
        }

        return $times;
    }

    /** Slot start times that can be booked at all: inside opening hours and not blocked. */
    public function slotTimes(Carbon $date): array
    {
        if (! $this->isOpenDay($date)) {
            return [];
        }

        return array_values(array_filter(
            $this->gridTimes($date),
            fn (string $time) => $this->blockFor($date, $time) === null,
        ));
    }

    public function blockFor(Carbon $date, string $time): ?BlockedSlot
    {
        return $this->blocksFor($date)->first(fn (BlockedSlot $block) => $block->coversTime($time));
    }

    /** All blocks (one-off and weekly) that apply to this day. */
    public function blocksFor(Carbon $date): Collection
    {
        $key = $date->toDateString();

        return $this->blockCache[$key] ??= BlockedSlot::query()
            ->where(fn ($q) => $q->where('block_date', $key)->orWhereNull('block_date'))
            ->get()
            ->filter(fn (BlockedSlot $block) => $block->appliesTo($date))
            ->values();
    }

    /**
     * Can this slot be booked (ignoring other bookings)?
     * Owners: must be in the future and inside the booking window.
     * Staff ($asStaff): today or later, including times already started today (walk-ins).
     */
    public function isBookable(Carbon $date, string $time, bool $asStaff = false): bool
    {
        if (! in_array($time, $this->slotTimes($date), true)) {
            return false;
        }

        if ($asStaff) {
            return $date->copy()->startOfDay()->gte(now()->startOfDay());
        }

        if (Carbon::parse($date->toDateString() . ' ' . $time)->lte(now())) {
            return false;
        }

        return $date->lte(now()->addWeeks((int) config('clinic.booking_window_weeks'))->endOfDay());
    }

    /** Weekly hours as [1 => ['open' => bool, 'opens' => 'H:i', 'closes' => 'H:i'], ... 7 => ...]. */
    public function weeklyHours(): array
    {
        $out = [];

        foreach (range(1, 7) as $weekday) {
            $row = $this->hours()->get($weekday);

            $out[$weekday] = [
                'open' => $row ? (bool) $row->is_open : in_array($weekday, config('clinic.open_days', []), true),
                'opens' => $row && $row->opens ? substr($row->opens, 0, 5) : config('clinic.opens'),
                'closes' => $row && $row->closes ? substr($row->closes, 0, 5) : config('clinic.closes'),
            ];
        }

        return $out;
    }

    private function hours(): Collection
    {
        return $this->hours ??= ClinicHour::all()->keyBy('weekday');
    }
}
