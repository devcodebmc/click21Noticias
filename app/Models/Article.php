<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Article extends Model
{
    protected $fillable = [
        'user_id',
        'author_name',
        'category_id',
        'title',
        'slug',
        'excerpt',
        'body',
        'featured_image',
        'image_alt',
        'video_source',
        'video_url',
        'video_path',
        'seo_title',
        'seo_description',
        'status',
        'is_featured',
        'scheduled_feature',
        'is_reportaje',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'scheduled_feature' => 'boolean',
            'is_reportaje' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function homepageSections(): BelongsToMany
    {
        return $this->belongsToMany(HomepageSection::class, 'homepage_section_article')
            ->withPivot('position')
            ->withTimestamps();
    }

    public function getFeaturedImageUrlAttribute(): ?string
    {
        if (! $this->featured_image) {
            return null;
        }

        if (str_starts_with($this->featured_image, 'https://') || str_starts_with($this->featured_image, 'http://')) {
            return $this->featured_image;
        }

        return asset('storage/'.ltrim($this->featured_image, '/'));
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeReportajes(Builder $query): Builder
    {
        return $query->where('is_reportaje', true);
    }

    public function hasVideo(): bool
    {
        return (bool) ($this->video_path || $this->video_url);
    }

    public function isScheduled(): bool
    {
        return $this->status === 'published'
            && $this->published_at !== null
            && $this->published_at->isFuture();
    }

    public function getVideoFileUrlAttribute(): ?string
    {
        if (! $this->video_path) {
            return null;
        }

        if (str_starts_with($this->video_path, 'https://') || str_starts_with($this->video_path, 'http://')) {
            return $this->video_path;
        }

        return asset('storage/'.ltrim($this->video_path, '/'));
    }

    public function getEmbedVideoUrlAttribute(): ?string
    {
        $url = trim((string) $this->video_url);
        if ($url === '') {
            return null;
        }

        $host = mb_strtolower((string) parse_url($url, PHP_URL_HOST));

        if (str_contains($host, 'facebook.com') || str_contains($host, 'fb.watch')) {
            return 'https://www.facebook.com/plugins/video.php?href='.urlencode($url).'&show_text=false&width=734';
        }

        if (str_contains($host, 'youtu.be')) {
            $id = trim((string) parse_url($url, PHP_URL_PATH), '/');

            return $id !== '' ? 'https://www.youtube.com/embed/'.$id : null;
        }

        if (str_contains($host, 'youtube.com')) {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            if (! empty($query['v'])) {
                return 'https://www.youtube.com/embed/'.$query['v'];
            }

            $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
            if (preg_match('#^(?:shorts|embed|live)/([^/?]+)#', $path, $matches)) {
                return 'https://www.youtube.com/embed/'.$matches[1];
            }
        }

        if (str_contains($host, 'vimeo.com')) {
            $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
            if (preg_match('#^(\d+)#', $path, $matches)) {
                return 'https://player.vimeo.com/video/'.$matches[1];
            }
        }

        return null;
    }

    public function isDirectVideoUrl(): bool
    {
        $path = mb_strtolower((string) parse_url((string) $this->video_url, PHP_URL_PATH));

        return (bool) preg_match('/\.(mp4|webm|mov|m4v|ogg)$/', $path);
    }
}
