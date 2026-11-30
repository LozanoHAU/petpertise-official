<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One service line on a transaction: the name and the price charged at that time. */
class ServiceTransactionItem extends Model
{
    protected $table = 'service_transaction_items';

    protected $primaryKey = 'item_id';

    public $timestamps = false;

    protected $fillable = [
        'transaction_id',
        'service_name',
        'service_price',
    ];

    protected function casts(): array
    {
        return [
            'service_price' => 'decimal:2',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(ServiceTransaction::class, 'transaction_id', 'transaction_id');
    }
}
