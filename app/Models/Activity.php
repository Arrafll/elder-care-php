<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    use HasFactory;

    protected $fillable = [
        'elderly_id',
        'user_id',
        'activity_type',
        'description',
        'duration',
        'mood_level',
        'activity_date',
        'activity_time',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
        ];
    }

    public function elderly()
    {
        return $this->belongsTo(Elderly::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
