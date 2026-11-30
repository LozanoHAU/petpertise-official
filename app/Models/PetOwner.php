<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class PetOwner extends Authenticatable
{
    use Notifiable;

    protected $table = 'pet_owners';

    protected $primaryKey = 'owner_id';

    protected $fillable = [
        'full_name',
        'email',
        'password',
        'contact_number',
        'address',
        'profile_photo_path',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed', // auto-hashes on save
        ];
    }

    public function pets(): HasMany
    {
        return $this->hasMany(Pet::class, 'owner_id', 'owner_id');
    }

    /** Every appointment of every pet this owner has (owner -> pets -> appointments). */
    public function appointments(): HasManyThrough
    {
        return $this->hasManyThrough(Appointment::class, Pet::class, 'owner_id', 'pet_id', 'owner_id', 'pet_id');
    }

    /** Service transactions recorded for this owner's pets (owner -> pets -> appointments -> transaction). */
    public function serviceTransactions(): Builder
    {
        return ServiceTransaction::query()
            ->whereHas('appointment.pet', fn (Builder $pet) => $pet->where('pets.owner_id', $this->owner_id));
    }

    /** Public URL of the profile photo, or null if none. */
    public function getPhotoUrlAttribute(): ?string
    {
        return $this->profile_photo_path ? Storage::disk('public')->url($this->profile_photo_path) : null;
    }

    public function getInitialAttribute(): string
    {
        return mb_strtoupper(mb_substr($this->full_name, 0, 1));
    }
}
