<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Elderly extends Model
{
    use HasFactory;

    protected $table = 'elderlies';

    protected $fillable = [
        'user_id',
        'name',
        'date_of_birth',
        'gender',
        'address',
        'medical_conditions',
        'allergies',
        'blood_type',
        'emergency_contact',
        'emergency_phone',
        'photo',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'is_active' => 'boolean',
        ];
    }

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function activities()
    {
        return $this->hasMany(Activity::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function visits()
    {
        return $this->hasMany(Visit::class);
    }

    public function healthData()
    {
        return $this->hasMany(HealthData::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function caregiverTasks()
    {
        return $this->hasMany(CaregiverTask::class);
    }

    public function assignedCaregivers()
    {
        return $this->hasManyThrough(
            User::class,
            CaregiverTask::class,
            'elderly_id',
            'id',
            'id',
            'caregiver_id'
        )->distinct();
    }

    // Accessors
    public function getAgeAttribute()
    {
        return $this->date_of_birth ? $this->date_of_birth->age : null;
    }
}
