<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HealthData extends Model
{
    use HasFactory;

    protected $table = 'health_data';

    protected $fillable = [
        'elderly_id',
        'recorded_by',
        'blood_pressure_systolic',
        'blood_pressure_diastolic',
        'heart_rate',
        'temperature',
        'blood_sugar',
        'weight',
        'oxygen_saturation',
        'notes',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'temperature' => 'decimal:1',
            'blood_sugar' => 'decimal:2',
            'weight' => 'decimal:2',
            'recorded_at' => 'datetime',
        ];
    }

    public function elderly()
    {
        return $this->belongsTo(Elderly::class);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
