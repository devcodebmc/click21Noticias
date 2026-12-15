<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContestEntry extends Model
{
    protected $fillable = [
        'contest_id',
        'participant_name',
        'email',
        'phone',
        'facebook_handle',
        'social_network',
        'ticket_code',
    ];

    public function socialNetworkLabel(): string
    {
        return match ($this->social_network) {
            'instagram' => 'Instagram',
            'facebook' => 'Facebook',
            default => 'Perfil social',
        };
    }

    public function contest(): BelongsTo
    {
        return $this->belongsTo(Contest::class);
    }
}
