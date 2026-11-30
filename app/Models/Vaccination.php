<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Vaccination extends Model
{
    /** "Due" starts this many days before the next due date (matches the legend on My Pets). */
    public const DUE_WINDOW_DAYS = 14;

    /** Suggested vaccines and how many months until the next dose. Staff may type any other name. */
    public const SUGGESTED = [
        'Canine Parvovirus, CPV' => 12,
        'Distemper, CDV' => 12,
        'Rabies' => 12,
        'Canine Coronavirus, CCoV' => 12,
        'Kennel Cough, Bordetella' => 12,
        'Leptospirosis' => 12,
        'Feline Panleukopenia, FVRCP' => 12,
        'Feline Leukemia, FeLV' => 12,
    ];

    protected $table = 'vaccinations';

    protected $primaryKey = 'vaccination_id';

    protected $fillable = [
        'pet_id',
        'staff_id',
        'vaccine_name',
        'brand',
        'manufacturer',
        'lot_number',
        'lot_expiry',
        'date_administered',
        'weight',
        'next_due_date',
        'notes',
        'owner_notified_at',
    ];

    protected function casts(): array
    {
        return [
            'date_administered' => 'date',
            'next_due_date' => 'date',
            'lot_expiry' => 'date',
            'weight' => 'decimal:1',
            'owner_notified_at' => 'datetime',
        ];
    }

    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class, 'pet_id', 'pet_id');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'staff_id', 'staff_id');
    }

    /**
     * Only the newest dose of each vaccine per pet. An older Rabies record whose due date has passed
     * must not count as overdue once a newer Rabies dose was given.
     */
    public function scopeCurrent(Builder $query): Builder
    {
        return $query->whereNotExists(function ($sub) {
            $sub->selectRaw('1')
                ->from('vaccinations as newer')
                ->whereColumn('newer.pet_id', 'vaccinations.pet_id')
                ->whereColumn('newer.vaccine_name', 'vaccinations.vaccine_name')
                ->where(function ($w) {
                    $w->whereColumn('newer.date_administered', '>', 'vaccinations.date_administered')
                        ->orWhere(function ($x) {
                            $x->whereColumn('newer.date_administered', 'vaccinations.date_administered')
                                ->whereColumn('newer.vaccination_id', '>', 'vaccinations.vaccination_id');
                        });
                });
        });
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->vaccine_name . ($this->brand ? ' (' . $this->brand . ')' : '');
    }

    /** Days until the next due date: negative once it has passed, null when there is none. */
    public function getDaysUntilDueAttribute(): ?int
    {
        return $this->next_due_date ? (int) today()->diffInDays($this->next_due_date, false) : null;
    }

    /** overdue | due | up_to_date (worked out from next_due_date, never stored). */
    public function getDueStatusAttribute(): string
    {
        $days = $this->days_until_due;

        return match (true) {
            $days === null => 'up_to_date',
            $days < 0 => 'overdue',
            $days <= self::DUE_WINDOW_DAYS => 'due',
            default => 'up_to_date',
        };
    }

    /** "Overdue by 110 days", "Due in 9 days", "Due today", "Up to date". */
    public function getStatusLabelAttribute(): string
    {
        $days = $this->days_until_due;

        return match ($this->due_status) {
            'overdue' => 'Overdue by ' . abs($days) . ' ' . Str::plural('day', abs($days)),
            'due' => $days === 0 ? 'Due today' : 'Due in ' . $days . ' ' . Str::plural('day', $days),
            default => 'Up to date',
        };
    }
}
