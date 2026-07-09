<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'elderly_id',
        'subscription_id',
        'type',
        'amount',
        'payment_method',
        'status',
        'description',
        'transaction_code',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function elderly()
    {
        return $this->belongsTo(Elderly::class);
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class);
    }
}
