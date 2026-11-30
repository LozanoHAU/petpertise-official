<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One pet signed up to one community event. The owner is the pet's owner (pet -> owner).
 * Cancelling keeps the row (status Cancelled); signing up again reactivates it.
 *
 * ticket_code is the random check-in ID ("EVT-K7M2-QX9P"). It is one ID per owner per event: every pet the same
 * owner signs up to the same event carries the same code.
 */
class EventRegistration extends Model
{
    public const REGISTERED = 'Registered';

    public const CANCELLED = 'Cancelled';

    protected $primaryKey = 'registration_id';

    protected $fillable = ['post_id', 'pet_id', 'status', 'ticket_code', 'registered_at', 'cancelled_at'];

    protected function casts(): array
    {
        return [
            'registered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'post_id', 'post_id');
    }

    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class, 'pet_id', 'pet_id');
    }

    /** A new random check-in ID that no other sign-up uses: "EVT-K7M2-QX9P" (no I, O, 0 or 1, so it is easy to read out). */
    public static function newTicketCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $raw = '';

            for ($i = 0; $i < 8; $i++) {
                $raw .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }

            $code = 'EVT-' . substr($raw, 0, 4) . '-' . substr($raw, 4);
        } while (self::where('ticket_code', $code)->exists());

        return $code;
    }

    /** Sign-ups that still count (they use a place). */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::REGISTERED);
    }
}
