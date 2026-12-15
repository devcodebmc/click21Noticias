<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NewsletterSubscriber extends Model
{
    protected $fillable = [
        'email',
        'consented_at',
        'subscribed_at',
        'confirmed_at',
        'confirmation_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'consented_at' => 'datetime',
            'subscribed_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'confirmation_sent_at' => 'datetime',
        ];
    }
}
