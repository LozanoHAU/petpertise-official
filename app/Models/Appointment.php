<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Appointment extends Model
{
    protected $table = 'appointments';

    protected $primaryKey = 'appointment_id';

    protected $fillable = [
        'pet_id',
        'staff_id',
        'purpose',
        'appointment_date',
        'appointment_time',
        'status',
        'symptoms',
        'symptom_notes',
        'slot_lock',
        'reminder_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'appointment_date' => 'date',
            'symptoms' => 'array',
            'reminder_sent_at' => 'datetime',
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

    /** The service transaction (services + total) recorded for this appointment, if any. */
    public function transaction(): HasOne
    {
        return $this->hasOne(ServiceTransaction::class, 'appointment_id', 'appointment_id');
    }

    /** Dr. Vet is the only veterinarian, so new bookings are assigned to the clinic's veterinarian. */
    public static function defaultStaffId(): ?int
    {
        return Staff::where('role', 'Veterinarian')->value('staff_id');
    }

    /** Lets {appointment} in routes resolve by appointment_id. */
    public function getRouteKeyName(): string
    {
        return 'appointment_id';
    }

    /** Date and time combined, in the app timezone. */
    public function getStartsAtAttribute(): Carbon
    {
        return Carbon::parse($this->appointment_date->toDateString() . ' ' . $this->appointment_time);
    }

    public function getTimeLabelAttribute(): string
    {
        return $this->starts_at->format('g:i A');
    }

    public function getDateLabelAttribute(): string
    {
        return $this->starts_at->format('l, F j, Y');
    }

    /** The database stores "Confirmed"; staff see "Scheduled". */
    public function getStatusLabelAttribute(): string
    {
        return $this->status === 'Confirmed' ? 'Scheduled' : $this->status;
    }
}
