<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class Pet extends Model
{
    protected $table = 'pets';

    protected $primaryKey = 'pet_id';

    protected $fillable = [
        'owner_id',
        'pet_name',
        'species',
        'breed',
        'date_of_birth',
        'gender',
        'size',
        'weight',
        'photo_path',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'weight' => 'decimal:1',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(PetOwner::class, 'owner_id', 'owner_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'pet_id', 'pet_id');
    }

    /** Visit history, newest first. */
    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class, 'pet_id', 'pet_id')
            ->orderByDesc('visit_date')
            ->orderByDesc('consultation_id');
    }

    /** Every vaccination ever given, newest first. */
    public function vaccinations(): HasMany
    {
        return $this->hasMany(Vaccination::class, 'pet_id', 'pet_id')
            ->orderByDesc('date_administered')
            ->orderByDesc('vaccination_id');
    }

    /** "3 yrs, 4 mos" style age, computed from date_of_birth. */
    public function getAgeAttribute(): string
    {
        $diff = $this->date_of_birth->diff(now());

        if ($diff->y > 0) {
            return $diff->y . ($diff->y === 1 ? ' yr' : ' yrs') . ', ' . $diff->m . ($diff->m === 1 ? ' mo' : ' mos');
        }

        return $diff->m > 0 ? $diff->m . ($diff->m === 1 ? ' mo' : ' mos') : 'Under 1 mo';
    }

    /** Public URL of the uploaded photo, or null if none. */
    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    public function getInitialAttribute(): string
    {
        return mb_strtoupper(mb_substr($this->pet_name, 0, 1));
    }

    /** Patient ID shown to staff, e.g. PT-0201. */
    public function getCodeAttribute(): string
    {
        return 'PT-' . str_pad((string) $this->pet_id, 4, '0', STR_PAD_LEFT);
    }

    /** The newest dose of each vaccine. Older doses of the same vaccine are history only. */
    public function currentVaccinations(): Collection
    {
        return $this->vaccinations
            ->sort(fn ($a, $b) => [$b->date_administered->timestamp, $b->vaccination_id] <=> [$a->date_administered->timestamp, $a->vaccination_id])
            ->unique(fn ($v) => mb_strtolower($v->vaccine_name))
            ->values();
    }

    /**
     * Filter pets by vaccination status in SQL (mirrors getVaccinationStatusAttribute, newest dose of each vaccine only):
     * overdue | due | up_to_date | none | flagged (overdue or due soon).
     */
    public function scopeVaccinationStatus(Builder $query, string $status): Builder
    {
        $today = today()->toDateString();
        $soon = today()->addDays(Vaccination::DUE_WINDOW_DAYS)->toDateString();

        $overdue = fn (Builder $v) => $v->current()->where('next_due_date', '<', $today);

        return match ($status) {
            'overdue' => $query->whereHas('vaccinations', $overdue),
            'due' => $query
                ->whereHas('vaccinations', fn (Builder $v) => $v->current()->whereBetween('next_due_date', [$today, $soon]))
                ->whereDoesntHave('vaccinations', $overdue),
            'up_to_date' => $query
                ->whereHas('vaccinations')
                ->whereDoesntHave('vaccinations', fn (Builder $v) => $v->current()->where('next_due_date', '<=', $soon)),
            'flagged' => $query->whereHas('vaccinations', fn (Builder $v) => $v->current()->where('next_due_date', '<=', $soon)),
            'none' => $query->whereDoesntHave('vaccinations'),
            default => $query,
        };
    }

    /** overdue | due | up_to_date | none (no vaccination on file). The worst status of the current doses wins. */
    public function getVaccinationStatusAttribute(): string
    {
        $current = $this->currentVaccinations();

        if ($current->isEmpty()) {
            return 'none';
        }

        $statuses = $current->pluck('due_status');

        return $statuses->contains('overdue') ? 'overdue' : ($statuses->contains('due') ? 'due' : 'up_to_date');
    }
}
