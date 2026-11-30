<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class BlockedSlot extends Model
{
    protected $table = 'blocked_slots';

    protected $fillable = ['reason', 'block_date', 'repeat_days', 'start_time', 'end_time'];

    private const DAY_NAMES = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];

    protected function casts(): array
    {
        return [
            'block_date' => 'date',
            'repeat_days' => 'array',
        ];
    }

    /** Does this block apply to the given calendar day? */
    public function appliesTo(Carbon $date): bool
    {
        if ($this->block_date) {
            return $this->block_date->isSameDay($date);
        }

        return in_array($date->isoWeekday(), $this->repeat_days ?? [], true);
    }

    /** Is a slot starting at "H:i" inside this block? No start time means all day. */
    public function coversTime(string $time): bool
    {
        if (! $this->start_time || ! $this->end_time) {
            return true;
        }

        return $time >= substr($this->start_time, 0, 5) && $time < substr($this->end_time, 0, 5);
    }

    public function getIsAllDayAttribute(): bool
    {
        return ! $this->start_time || ! $this->end_time;
    }

    /** "12:00 PM to 1:00 PM" or "all day". */
    public function getTimeLabelAttribute(): string
    {
        if ($this->is_all_day) {
            return 'all day';
        }

        return Carbon::createFromFormat('H:i', substr($this->start_time, 0, 5))->format('g:i A')
            . ' to '
            . Carbon::createFromFormat('H:i', substr($this->end_time, 0, 5))->format('g:i A');
    }

    /** "Mon to Fri · 12:00 PM to 1:00 PM · recurring" or "Wed, Sep 23 · 4:00 PM to 5:00 PM". */
    public function getWhenLabelAttribute(): string
    {
        if ($this->block_date) {
            return $this->block_date->format('D, M j') . ' · ' . $this->time_label;
        }

        return $this->days_label . ' · ' . $this->time_label . ' · recurring';
    }

    public function getDaysLabelAttribute(): string
    {
        $days = collect($this->repeat_days ?? [])->map(fn ($d) => (int) $d)->unique()->sort()->values();

        if ($days->isEmpty()) {
            return '';
        }

        $contiguous = $days->last() - $days->first() === $days->count() - 1;

        if ($days->count() > 2 && $contiguous) {
            return self::DAY_NAMES[$days->first()] . ' to ' . self::DAY_NAMES[$days->last()];
        }

        return $days->map(fn ($d) => self::DAY_NAMES[$d])->implode(', ');
    }
}
