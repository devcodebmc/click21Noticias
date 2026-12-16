<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\HomepageSection;
use App\Models\SectionBanner;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PublicNewsController extends Controller
{
    public function home(): View
    {
        $pollInterval = SiteSetting::homePollInterval();
        $version = $pollInterval > 0 ? $this->homeContentVersion() : null;

        return view('news.home', [
            ...$this->homeData(),
            'homeVersion' => $version,
            'homePollInterval' => $pollInterval,
        ]);
    }

    public function homeUpdates(Request $request): Response
    {
        $pollInterval = SiteSetting::homePollInterval();
        $headers = [
            'Cache-Control' => 'no-store',
            'X-Home-Poll-Interval' => (string) $pollInterval,
        ];

        if ($pollInterval === 0) {
            return response('', 204)->withHeaders($headers);
        }

        $validated = $request->validate([
            'version' => ['required', 'string', 'size:64'],
        ]);
        $version = $this->homeContentVersion();

        if (hash_equals($version, $validated['version'])) {
            return response('', 204)->withHeaders($headers);
        }

        $homeData = $this->homeData();

        return response()
            ->view('news.home', [
                ...$homeData,
                'homeVersion' => $version,
                'homePollInterval' => $pollInterval,
            ])
            ->withHeaders($headers);
    }

    /**
     * @return array<string, mixed>
     */
    private function homeData(): array
    {
        SectionBanner::deactivateExpired();

        $featured = Article::published()
            ->where('is_featured', true)
            ->with(['category', 'author'])
            ->first();

        $sections = HomepageSection::query()
            ->where('is_active', true)
            ->where('slug', '!=', 'en-portada')
            ->orderBy('position')
            ->orderBy('id')
            ->with([
                'articles' => fn ($query) => $query->published()
                    ->where('articles.is_featured', false)
                    ->with('category')
                    ->limit(8),
                'banners' => fn ($query) => $query
                    ->where('placement', 'section_grid')
                    ->visible(),
            ])
            ->get();

        $recentArticles = Article::published()
            ->with(['category', 'author'])
            ->when($featured, fn ($query) => $query->whereKeyNot($featured->id))
            ->latest('published_at')
            ->limit(9)
            ->get();

        $moreNews = $recentArticles->slice(3)->values();

        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $reportajes = Article::published()
            ->reportajes()
            ->with(['category', 'author'])
            ->when($featured, fn ($query) => $query->whereKeyNot($featured->id))
            ->latest('published_at')
            ->limit(3)
            ->get();

        $fullWidthBanners = SectionBanner::query()
            ->where('placement', 'full_width')
            ->visible()
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        $homeSquareBanners = SectionBanner::query()
            ->where('placement', 'home_square')
            ->visible()
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        return compact(
            'featured',
            'sections',
            'recentArticles',
            'moreNews',
            'categories',
            'reportajes',
            'fullWidthBanners',
            'homeSquareBanners',
        );
    }

    private function homeContentVersion(): string
    {
        $published = Article::published()
            ->selectRaw('COUNT(*) as total, MAX(id) as latest_id, MAX(updated_at) as latest_update, MAX(published_at) as latest_publication')
            ->first();
        $banners = SectionBanner::query()
            ->selectRaw('COUNT(*) as total, MAX(updated_at) as latest_update, MAX(expires_at) as latest_expiration')
            ->first();
        $sections = HomepageSection::query()
            ->selectRaw('COUNT(*) as total, MAX(updated_at) as latest_update')
            ->first();
        $categories = Category::query()
            ->selectRaw('COUNT(*) as total, MAX(updated_at) as latest_update')
            ->first();

        return hash('sha256', implode('|', [
            (string) $published->total,
            (string) $published->latest_id,
            (string) $published->latest_update,
            (string) $published->latest_publication,
            (string) $banners->total,
            (string) $banners->latest_update,
            (string) $banners->latest_expiration,
            (string) $sections->total,
            (string) $sections->latest_update,
            (string) $categories->total,
            (string) $categories->latest_update,
        ]));
    }

    public function reportajes(): View
    {
        $articles = Article::published()
            ->reportajes()
            ->with(['category', 'author'])
            ->latest('published_at')
            ->paginate(9);

        return view('news.reportajes', compact('articles'));
    }

    public function article(string $slug): View|RedirectResponse
    {
        $article = Article::published()
            ->where('slug', $slug)
            ->with(['category', 'author', 'tags'])
            ->first();

        if (! $article) {
            $redirect = DB::table('slug_redirects')
                ->where('resource_type', 'article')
                ->where('old_slug', $slug)
                ->first();
            $currentArticle = $redirect?->article_id
                ? Article::published()->find($redirect->article_id)
                : null;

            if ($currentArticle) {
                return redirect()->route('news.article', $currentArticle->slug, 301);
            }

            abort(404);
        }

        $relatedArticles = Article::published()
            ->where('id', '!=', $article->id)
            ->when($article->category_id, fn ($query) => $query->where('category_id', $article->category_id))
            ->with('category')
            ->latest('published_at')
            ->limit(3)
            ->get();

        return view('news.article', compact('article', 'relatedArticles'));
    }

    public function category(string $slug): View|RedirectResponse
    {
        $category = Category::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first();

        if (! $category) {
            $redirect = DB::table('slug_redirects')
                ->where('resource_type', 'category')
                ->where('old_slug', $slug)
                ->first();
            $currentCategory = $redirect?->category_id
                ? Category::where('is_active', true)->find($redirect->category_id)
                : null;

            if ($currentCategory) {
                return redirect()->route('category.show', $currentCategory->slug, 301);
            }

            abort(404);
        }

        $articles = $category->articles()
            ->published()
            ->with(['category', 'author'])
            ->latest('published_at')
            ->paginate(9);

        return view('news.category', compact('category', 'articles'));
    }

    public function search(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));

        $articles = Article::published()
            ->with(['category', 'author'])
            ->when($term !== '', function ($query) use ($term) {
                $query->where(function ($search) use ($term) {
                    $search->where('title', 'like', '%'.$term.'%')
                        ->orWhere('excerpt', 'like', '%'.$term.'%');
                });
            })
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        return view('news.search', compact('articles', 'term'));
    }

    public function privacy(): View
    {
        return view('news.privacy');
    }

    public function terms(): View
    {
        return view('news.terms');
    }

    public function sitemap(): Response
    {
        $articles = Article::published()
            ->with('category')
            ->latest('published_at')
            ->get();
        $categories = Category::where('is_active', true)->orderBy('name')->get();

        return response()
            ->view('news.sitemap', compact('articles', 'categories'))
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function rss(): Response
    {
        $articles = Article::published()
            ->with(['category', 'author'])
            ->latest('published_at')
            ->limit(30)
            ->get();

        return response()
            ->view('news.rss', compact('articles'))
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }
}
