<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contest extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'sponsor_name',
        'sponsor_url',
        'prize',
        'description',
        'image_path',
        'max_entries',
        'starts_at',
        'ends_at',
        'is_active',
        'is_closed',
        'winner_entry_id',
        'drawn_at',
        'closed_at',
        'winner_notified_at',
    ];

    protected function casts(): array
    {
        return [
            'max_entries' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'is_closed' => 'boolean',
            'drawn_at' => 'datetime',
            'closed_at' => 'datetime',
            'winner_notified_at' => 'datetime',
        ];
    }

    public function entries(): HasMany
    {
        return $this->hasMany(ContestEntry::class)->latest('id');
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(ContestEntry::class, 'winner_entry_id');
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(function (Builder $builder): void {
                $builder->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now());
            });
    }

    public function isExpired(): bool
    {
        return $this->ends_at !== null && $this->ends_at->isPast();
    }

    public function isNotStartedYet(): bool
    {
        return $this->starts_at !== null && $this->starts_at->isFuture();
    }

    public function isFull(): bool
    {
        if (! $this->max_entries) {
            return false;
        }

        $count = $this->entries_count ?? $this->entries()->count();

        return $count >= $this->max_entries;
    }

    public function remainingSlots(): ?int
    {
        if (! $this->max_entries) {
            return null;
        }

        $count = $this->entries_count ?? $this->entries()->count();

        return max(0, $this->max_entries - $count);
    }

    public function isOpenForRegistration(): bool
    {
        return $this->is_active
            && ! $this->is_closed
            && ! $this->isNotStartedYet()
            && ! $this->isExpired()
            && ! $this->isFull();
    }

    public function statusLabel(): string
    {
        if ($this->is_closed) {
            return 'Cerrado';
        }
        if (! $this->is_active) {
            return 'Pausado';
        }
        if ($this->isNotStartedYet()) {
            return 'Próximamente';
        }
        if ($this->isExpired()) {
            return 'Vigencia finalizada';
        }
        if ($this->isFull()) {
            return 'Cupo lleno';
        }

        return 'Abierto';
    }

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        if (str_starts_with($this->image_path, 'https://') || str_starts_with($this->image_path, 'http://')) {
            return $this->image_path;
        }

        return asset('storage/'.ltrim($this->image_path, '/'));
    }
}
