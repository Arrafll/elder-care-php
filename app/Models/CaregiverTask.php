<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CaregiverTask extends Model
{
    use HasFactory;

    protected $fillable = [
        'caregiver_id',
        'elderly_id',
        'assigned_by',
        'title',
        'description',
        'task_type',
        'priority',
        'status',
        'scheduled_date',
        'scheduled_time',
        'due_date',
        'started_at',
        'completed_at',
        'notes',
        'caregiver_notes',
        'is_recurring',
        'recurrence_pattern',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
            'due_date' => 'date',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'is_recurring' => 'boolean',
        ];
    }

    // Relationships
    public function caregiver()
    {
        return $this->belongsTo(User::class, 'caregiver_id');
    }

    public function elderly()
    {
        return $this->belongsTo(Elderly::class);
    }

    public function assignedBy()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeInProgress($query)
    {
        return $query->where('status', 'in_progress');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeForCaregiver($query, $caregiverId)
    {
        return $query->where('caregiver_id', $caregiverId);
    }

    public function scopeForElderly($query, $elderlyId)
    {
        return $query->where('elderly_id', $elderlyId);
    }

    public function scopeToday($query)
    {
        return $query->whereDate('scheduled_date', today());
    }

    public function scopeUpcoming($query)
    {
        return $query->whereDate('scheduled_date', '>=', today())
            ->whereIn('status', ['pending', 'in_progress']);
    }

    // Helpers
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isInProgress(): bool
    {
        return $this->status === 'in_progress';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function getPriorityColorAttribute(): string
    {
        return match ($this->priority) {
            'low' => 'gray',
            'medium' => 'blue',
            'high' => 'orange',
            'urgent' => 'red',
            default => 'gray',
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'yellow',
            'in_progress' => 'blue',
            'completed' => 'green',
            'cancelled' => 'red',
            default => 'gray',
        };
    }

    public function getTaskTypeLabelAttribute(): string
    {
        return match ($this->task_type) {
            'daily_care' => 'Daily Care',
            'medical' => 'Medical',
            'exercise' => 'Exercise',
            'meal' => 'Meal',
            'hygiene' => 'Hygiene',
            'companionship' => 'Companionship',
            'other' => 'Other',
            default => ucfirst($this->task_type),
        };
    }
}
