<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Visit extends Model
{
    use HasFactory;

    protected $fillable = [
        'elderly_id',
        'caregiver_id',
        'scheduled_date',
        'scheduled_time',
        'status',
        'actual_start_time',
        'actual_end_time',
        'notes',
        'report',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
            'actual_start_time' => 'datetime',
            'actual_end_time' => 'datetime',
        ];
    }

    public function elderly()
    {
        return $this->belongsTo(Elderly::class);
    }

    public function caregiver()
    {
        return $this->belongsTo(User::class, 'caregiver_id');
    }
}
