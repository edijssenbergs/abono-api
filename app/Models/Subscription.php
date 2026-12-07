<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'amount',
        'next_payment',
        'rarely_used',
        'category',
        'remind_days_before',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'next_payment' => 'date:Y-m-d',
            'rarely_used' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}