<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceTransaction extends Model
{
    protected $table = 'service_transactions';

    protected $primaryKey = 'transaction_id';

    protected $fillable = [
        'appointment_id',
        'staff_id',
        'total_amount',
        'transaction_date',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'total_amount' => 'decimal:2',
        ];
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id', 'appointment_id');
    }

    /** The staff member who recorded the transaction. */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'staff_id', 'staff_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ServiceTransactionItem::class, 'transaction_id', 'transaction_id')->orderBy('item_id');
    }

    /** Lets {transaction} in routes resolve by transaction_id. */
    public function getRouteKeyName(): string
    {
        return 'transaction_id';
    }

    /** Transaction ID shown to staff, e.g. TX-0012. */
    public function getCodeAttribute(): string
    {
        return 'TX-' . str_pad((string) $this->transaction_id, 4, '0', STR_PAD_LEFT);
    }

    /** "Vaccination, Deworming" style list (items must be loaded). */
    public function getServicesLabelAttribute(): string
    {
        return $this->items->pluck('service_name')->implode(', ');
    }

    /**
     * Who may edit or delete: the veterinarian, or the staff member who recorded it.
     * Change this one method if the clinic decides differently.
     */
    public function canBeChangedBy(?Staff $staff): bool
    {
        return $staff !== null
            && ($staff->role === 'Veterinarian' || (int) $staff->staff_id === (int) $this->staff_id);
    }
}
