<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'is_active',
        'avatar',
        'address',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer';
    }

    public function isCaregiver(): bool
    {
        return $this->role === 'caregiver';
    }

    // Relationships
    public function elderlies()
    {
        return $this->hasMany(Elderly::class);
    }

    public function activities()
    {
        return $this->hasMany(Activity::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function caregiverVisits()
    {
        return $this->hasMany(Visit::class, 'caregiver_id');
    }

    public function healthDataRecorded()
    {
        return $this->hasMany(HealthData::class, 'recorded_by');
    }

    public function caregiverTasks()
    {
        return $this->hasMany(CaregiverTask::class, 'caregiver_id');
    }

    public function assignedTasks()
    {
        return $this->hasMany(CaregiverTask::class, 'assigned_by');
    }
}
