<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClinicHour extends Model
{
    protected $table = 'clinic_hours';

    protected $fillable = ['weekday', 'is_open', 'opens', 'closes'];

    protected function casts(): array
    {
        return [
            'is_open' => 'boolean',
        ];
    }
}
