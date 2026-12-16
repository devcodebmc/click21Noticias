<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Article;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ActivateScheduledFeaturedArticles extends Command
{
    protected $signature = 'articles:activate-scheduled-features';

    protected $description = 'Activa como principal las noticias programadas cuya fecha ya llegó';

    public function handle(): int
    {
        Article::query()
            ->where('status', 'published')
            ->where('scheduled_feature', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->orderBy('published_at')
            ->chunkById(100, function ($articles): void {
                foreach ($articles as $article) {
                    DB::transaction(function () use ($article): void {
                        $scheduledArticle = Article::query()
                            ->whereKey($article->id)
                            ->where('status', 'published')
                            ->where('scheduled_feature', true)
                            ->where('published_at', '<=', now())
                            ->lockForUpdate()
                            ->first();

                        if (! $scheduledArticle) {
                            return;
                        }

                        Article::query()
                            ->where('is_featured', true)
                            ->whereKeyNot($scheduledArticle->id)
                            ->update(['is_featured' => false]);

                        $scheduledArticle->update([
                            'is_featured' => true,
                            'scheduled_feature' => false,
                        ]);

                        ActivityLog::create([
                            'event' => 'article.scheduled_feature_activated',
                            'subject_type' => 'Article',
                            'subject_id' => $scheduledArticle->id,
                            'subject_label' => $scheduledArticle->title,
                            'properties' => [
                                'is_featured' => ['from' => false, 'to' => true],
                            ],
                        ]);
                    });
                }
            });

        $this->info('Se revisaron las noticias principales programadas.');

        return self::SUCCESS;
    }
}
