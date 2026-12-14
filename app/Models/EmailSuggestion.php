<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailSuggestion extends Model
{
    protected $fillable = [
        'user_id',
        'message_id',
        'name',
        'amount',
        'next_payment',
        'sender',
        'status',
    ];

    protected $casts = [
        'next_payment' => 'date:Y-m-d',
    ];
}