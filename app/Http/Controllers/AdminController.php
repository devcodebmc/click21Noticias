<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\HomepageSection;
use App\Models\NewsletterSubscriber;
use App\Models\SectionBanner;
use App\Models\Tag;
use App\Support\ActivityLogger;
use App\Support\ArticleHtmlSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(Request $request): View
    {
        $typeFilter = $request->query('tipo');
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:180'],
        ]);
        $search = trim($validated['q'] ?? '');

        $articleQuery = Article::query()
            ->with(['category', 'author'])
            ->when($typeFilter === 'reportajes', fn ($query) => $query->where('is_reportaje', true))
            ->when($typeFilter === 'noticias', fn ($query) => $query->where('is_reportaje', false))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($matches) use ($search): void {
                    $matches->where('title', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('excerpt', 'like', "%{$search}%")
                        ->orWhere('author_name', 'like', "%{$search}%")
                        ->orWhereHas('author', fn ($author) => $author->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('category', fn ($category) => $category->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('is_featured')
            ->latest('updated_at');

        if (auth()->user()->hasRole('author')) {
            $articleQuery->where('user_id', auth()->id());
        }

        $articles = $articleQuery->paginate(8)->withQueryString();

        $counts = [
            'articles' => auth()->user()->hasRole('author')
                ? Article::where('user_id', auth()->id())->count()
                : Article::count(),
            'reportajes' => auth()->user()->hasRole('author')
                ? Article::where('user_id', auth()->id())->where('is_reportaje', true)->count()
                : Article::where('is_reportaje', true)->count(),
            'published' => auth()->user()->hasRole('author')
                ? Article::where('user_id', auth()->id())->published()->count()
                : Article::published()->count(),
            'scheduled' => auth()->user()->hasRole('author')
                ? 0
                : Article::query()
                    ->where('status', 'published')
                    ->where('published_at', '>', now())
                    ->count(),
            'drafts' => auth()->user()->hasRole('author')
                ? Article::where('user_id', auth()->id())->where('status', 'draft')->count()
                : Article::where('status', 'draft')->count(),
            'categories' => Category::count(),
            'subscribers' => NewsletterSubscriber::query()->whereNotNull('confirmed_at')->count(),
        ];

        return view('admin.dashboard', compact('articles', 'counts', 'typeFilter', 'search'));
    }

    public function createArticle(): View
    {
        Gate::authorize('create', Article::class);

        return $this->articleForm(new Article(['status' => 'draft']));
    }

    public function editArticle(Article $article): View
    {
        Gate::authorize('update', $article);
        $article->load('tags');

        return $this->articleForm($article);
    }

    public function previewArticle(Article $article): View
    {
        Gate::authorize('update', $article);
        $article->load(['category', 'author', 'tags']);

        $relatedArticles = Article::published()
            ->where('id', '!=', $article->id)
            ->when($article->category_id, fn ($query) => $query->where('category_id', $article->category_id))
            ->with('category')
            ->latest('published_at')
            ->limit(3)
            ->get();

        return view('news.article', compact('article', 'relatedArticles'));
    }

    private function articleForm(Article $article): View
    {
        $categories = Category::query()->orderBy('name')->get();
        $tagNames = $article->exists ? $article->tags->pluck('name')->implode(', ') : '';
        $canManageEditorial = auth()->user()->can('manage-editorial');

        return view('admin.articles.form', compact('article', 'categories', 'tagNames', 'canManageEditorial'));
    }

    public function storeArticle(Request $request): RedirectResponse
    {
        Gate::authorize('create', Article::class);

        return $this->saveArticle($request, new Article);
    }

    public function updateArticle(Request $request, Article $article): RedirectResponse
    {
        Gate::authorize('update', $article);

        return $this->saveArticle($request, $article);
    }

    private function saveArticle(Request $request, Article $article): RedirectResponse
    {
        $before = $article->exists ? [
            'title' => $article->title,
            'status' => $article->status,
            'published_at' => $article->published_at?->toAtomString(),
            'is_featured' => $article->is_featured,
            'scheduled_feature' => $article->scheduled_feature,
        ] : null;

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'author_name' => ['nullable', 'string', 'max:120'],
            'body' => ['required', 'string'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'new_category_name' => ['nullable', 'string', 'max:80'],
            'tags' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'image_alt' => ['nullable', 'string', 'max:180'],
            'seo_title' => ['nullable', 'string', 'max:180'],
            'seo_description' => ['nullable', 'string', 'max:300'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'published_at' => ['nullable', 'date'],
            'is_featured' => ['nullable', 'boolean'],
            'is_reportaje' => ['nullable', 'boolean'],
            'video_source' => ['nullable', Rule::in(['url', 'upload'])],
            'video_url' => ['nullable', 'url', 'max:500'],
            'video_file' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:102400'],
            'remove_video' => ['nullable', 'boolean'],
        ]);

        if (! $request->user()->can('manage-editorial') && ! empty($validated['new_category_name'])) {
            abort(403);
        }

        DB::transaction(function () use ($request, $article, $validated): void {
            $previousSlug = $article->slug;
            $wasExisting = $article->exists;
            $categoryId = $validated['category_id'] ?? null;
            $status = $request->user()->hasRole('author') ? 'draft' : $validated['status'];
            $publishedAt = $request->user()->hasRole('author')
                ? null
                : ($validated['published_at']
                    ?? $article->published_at
                    ?? ($status === 'published' ? now() : null));
            $isScheduled = $status === 'published'
                && $publishedAt
                && Carbon::parse($publishedAt)->isFuture();
            $isFeatured = $status === 'published'
                && ! $isScheduled
                && $request->boolean('is_featured');
            $scheduledFeature = $status === 'published'
                && $isScheduled
                && $request->boolean('is_featured');
            $slug = $wasExisting && $validated['title'] === $article->title
                ? $article->slug
                : $this->generateArticleSlug($validated['title'], $article->id);

            if (! empty($validated['new_category_name'])) {
                $category = Category::create([
                    'name' => $validated['new_category_name'],
                    'slug' => $this->generateCategorySlug($validated['new_category_name']),
                    'is_active' => true,
                ]);
                $categoryId = $category->id;
            }

            if ($isFeatured) {
                Article::query()
                    ->where('is_featured', true)
                    ->where('id', '!=', $article->id ?? 0)
                    ->update(['is_featured' => false]);

                if ($article->exists) {
                    DB::table('homepage_section_article')
                        ->where('article_id', $article->id)
                        ->delete();
                }
            }

            $article->fill([
                'user_id' => $article->user_id ?? $request->user()->id,
                'author_name' => ($validated['author_name'] ?? null) ?: $article->author_name ?: $request->user()->name,
                'category_id' => $categoryId,
                'title' => $validated['title'],
                'slug' => $slug,
                'excerpt' => $validated['excerpt'] ?? null,
                'body' => ArticleHtmlSanitizer::sanitize($validated['body']),
                'image_alt' => $validated['image_alt'] ?? null,
                'seo_title' => $validated['seo_title'] ?? null,
                'seo_description' => $validated['seo_description'] ?? null,
                'status' => $status,
                'is_featured' => $isFeatured,
                'scheduled_feature' => $scheduledFeature,
                'is_reportaje' => $request->boolean('is_reportaje'),
                'published_at' => $publishedAt,
            ]);

            if ($request->hasFile('image')) {
                if ($article->featured_image && ! str_starts_with($article->featured_image, 'http://') && ! str_starts_with($article->featured_image, 'https://')) {
                    Storage::disk('public')->delete($article->featured_image);
                }
                $article->featured_image = $request->file('image')->store('articles', 'public');
            }

            $videoSource = $validated['video_source'] ?? null;

            if ($request->boolean('remove_video') || ! $videoSource) {
                if ($article->video_path) {
                    Storage::disk('public')->delete($article->video_path);
                }
                $article->video_source = null;
                $article->video_url = null;
                $article->video_path = null;
            } elseif ($videoSource === 'url') {
                $videoUrl = trim((string) ($validated['video_url'] ?? ''));
                if ($videoUrl !== '') {
                    if ($article->video_path) {
                        Storage::disk('public')->delete($article->video_path);
                    }
                    $article->video_source = 'url';
                    $article->video_url = $videoUrl;
                    $article->video_path = null;
                } elseif (! $article->video_url) {
                    $article->video_source = null;
                }
            } elseif ($videoSource === 'upload') {
                if ($request->hasFile('video_file')) {
                    if ($article->video_path) {
                        Storage::disk('public')->delete($article->video_path);
                    }
                    $article->video_source = 'upload';
                    $article->video_path = $request->file('video_file')->store('articles/videos', 'public');
                    $article->video_url = null;
                } elseif ($article->video_path) {
                    $article->video_source = 'upload';
                    $article->video_url = null;
                } else {
                    $article->video_source = null;
                }
            }

            $article->save();
            $article->tags()->sync($this->resolveTags($validated['tags'] ?? ''));

            if ($wasExisting && $previousSlug !== $article->slug) {
                DB::table('slug_redirects')->updateOrInsert(
                    ['resource_type' => 'article', 'old_slug' => $previousSlug],
                    [
                        'article_id' => $article->id,
                        'category_id' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                );
            }
        });

        $article->refresh();
        $current = [
            'title' => $article->title,
            'status' => $article->status,
            'published_at' => $article->published_at?->toAtomString(),
            'is_featured' => $article->is_featured,
            'scheduled_feature' => $article->scheduled_feature,
        ];
        $changes = [];

        foreach ($current as $field => $value) {
            $previousValue = $before[$field] ?? null;
            if ($before === null || $previousValue !== $value) {
                $changes[$field] = ['from' => $previousValue, 'to' => $value];
            }
        }

        $event = match (true) {
            $article->isScheduled() => 'article.scheduled',
            $before === null && $article->status === 'published' => 'article.published',
            $before === null => 'article.created',
            ($before['status'] ?? null) !== 'published' && $article->status === 'published' => 'article.published',
            ($before['status'] ?? null) === 'published' && $article->status === 'draft' => 'article.unpublished',
            default => 'article.updated',
        };
        ActivityLogger::record($event, $article, $changes);

        return redirect()
            ->route('admin.dashboard')
            ->with('success', 'La noticia se guardó correctamente.');
    }

    public function destroyArticle(Article $article): RedirectResponse
    {
        Gate::authorize('delete', $article);
        ActivityLogger::record('article.deleted', $article, ['status' => ['from' => $article->status, 'to' => null]]);
        if ($article->featured_image && ! str_starts_with($article->featured_image, 'http://') && ! str_starts_with($article->featured_image, 'https://')) {
            Storage::disk('public')->delete($article->featured_image);
        }
        if ($article->video_path && ! str_starts_with($article->video_path, 'http://') && ! str_starts_with($article->video_path, 'https://')) {
            Storage::disk('public')->delete($article->video_path);
        }
        $article->delete();

        return back()->with('success', 'La noticia se eliminó correctamente.');
    }

    public function uploadMedia(Request $request): JsonResponse
    {
        Gate::authorize('create', Article::class);

        $validated = $request->validate([
            'file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $path = $validated['file']->store('articles/content', 'public');

        return response()->json(['location' => asset('storage/'.ltrim($path, '/'))]);
    }

    public function updateArticleStatus(Request $request, Article $article): RedirectResponse
    {
        Gate::authorize('changeStatus', $article);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['draft', 'published'])],
        ]);

        $beforeStatus = $article->status;
        $article->update([
            'status' => $validated['status'],
            'published_at' => $validated['status'] === 'published' ? ($article->published_at ?? now()) : null,
            'is_featured' => $validated['status'] === 'published' && $article->is_featured,
            'scheduled_feature' => false,
        ]);
        ActivityLogger::record('article.status_changed', $article, [
            'status' => ['from' => $beforeStatus ?? null, 'to' => $article->status],
        ]);

        return back()->with('success', 'El estatus de la noticia se actualizó correctamente.');
    }

    public function featureArticle(Article $article): RedirectResponse
    {
        if (! Article::published()->whereKey($article->getKey())->exists()) {
            throw ValidationException::withMessages([
                'article' => 'Solo puedes elegir como noticia principal una historia publicada y visible.',
            ]);
        }

        DB::transaction(function () use ($article): void {
            DB::table('homepage_section_article')
                ->where('article_id', $article->id)
                ->delete();

            Article::query()
                ->where('is_featured', true)
                ->update(['is_featured' => false]);

            $article->update(['is_featured' => true]);
        });
        ActivityLogger::record('article.featured', $article);

        return back()->with('success', 'La noticia principal de la portada se actualizó correctamente.');
    }

    private function resolveTags(string $input): array
    {
        $names = collect(explode(',', $input))
            ->map(fn (string $name) => trim($name))
            ->filter()
            ->unique(fn (string $name) => Str::lower($name))
            ->take(20);

        return $names->map(function (string $name): int {
            $slug = Str::slug($name);

            if ($slug === '') {
                throw ValidationException::withMessages([
                    'tags' => 'Cada etiqueta debe incluir al menos una letra o un número.',
                ]);
            }

            return Tag::firstOrCreate(
                ['slug' => $slug],
                ['name' => Str::limit($name, 60, '')],
            )->id;
        })->all();
    }

    private function generateArticleSlug(string $title, ?int $articleId = null): string
    {
        $base = Str::limit(Str::slug($title) ?: 'noticia', 180, '');
        $slug = $base;
        $suffix = 2;

        while (Article::query()
            ->where('slug', $slug)
            ->when($articleId, fn ($query) => $query->whereKeyNot($articleId))
            ->exists()) {
            $ending = '-'.$suffix++;
            $slug = Str::limit($base, 180 - strlen($ending), '').$ending;
        }

        return $slug;
    }

    private function generateCategorySlug(string $name, ?int $categoryId = null): string
    {
        $base = Str::limit(Str::slug($name) ?: 'pagina', 100, '');
        $slug = $base;
        $suffix = 2;
        $reservedSlugs = ['admin', 'buscar', 'noticias', 'up'];

        while (in_array($slug, $reservedSlugs, true)
            || Category::query()
                ->where('slug', $slug)
                ->when($categoryId, fn ($query) => $query->whereKeyNot($categoryId))
                ->exists()) {
            $ending = '-'.$suffix++;
            $slug = Str::limit($base, 100 - strlen($ending), '').$ending;
        }

        return $slug;
    }

    private function generateSectionSlug(string $name, ?int $sectionId = null): string
    {
        $base = Str::limit(Str::slug($name) ?: 'seccion', 100, '');
        $slug = $base;
        $suffix = 2;

        while ($slug === 'en-portada'
            || HomepageSection::query()
                ->where('slug', $slug)
                ->when($sectionId, fn ($query) => $query->whereKeyNot($sectionId))
                ->exists()) {
            $ending = '-'.$suffix++;
            $slug = Str::limit($base, 100 - strlen($ending), '').$ending;
        }

        return $slug;
    }

    public function organize(): View
    {
        $sections = HomepageSection::query()
            ->where('slug', '!=', 'en-portada')
            ->with([
                'articles' => fn ($query) => $query->published()
                    ->where('articles.is_featured', false)
                    ->with('category'),
                'banners',
            ])
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        $categories = Category::query()->orderBy('name')->get();

        $articles = Article::published()
            ->with('category')
            ->latest('published_at')
            ->get();

        $featuredArticle = $articles->firstWhere('is_featured', true);
        $gridTypes = HomepageSection::GRID_TYPES;

        return view('admin.organize', compact('sections', 'categories', 'articles', 'featuredArticle', 'gridTypes'));
    }

    public function saveOrganization(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'sections' => ['present', 'array'],
            'sections.*.id' => ['required', 'integer', 'distinct', 'exists:homepage_sections,id'],
            'sections.*.grid_type' => ['nullable', Rule::in(array_keys(HomepageSection::GRID_TYPES))],
            'sections.*.articles' => ['present', 'array'],
            'sections.*.articles.*' => ['required', 'integer', 'exists:articles,id'],
            'sections.*.items' => ['nullable', 'array'],
            'sections.*.items.*.type' => ['required', Rule::in(['article', 'banner'])],
            'sections.*.items.*.id' => ['required', 'integer'],
            'featured_article_id' => ['nullable', 'integer', 'exists:articles,id'],
        ]);

        $featuredId = isset($validated['featured_article_id'])
            ? (int) $validated['featured_article_id']
            : null;

        if ($featuredId && ! Article::published()->whereKey($featuredId)->exists()) {
            throw ValidationException::withMessages([
                'featured_article_id' => 'La noticia principal debe estar publicada.',
            ]);
        }

        $featuredIsInSection = $featuredId
            ? collect($validated['sections'])
                ->flatMap(fn (array $section) => $section['articles'] ?? [])
                ->contains(fn ($articleId) => (int) $articleId === $featuredId)
            : false;

        if ($featuredIsInSection) {
            throw ValidationException::withMessages([
                'featured_article_id' => 'La noticia principal no puede repetirse dentro de una sección de la portada.',
            ]);
        }

        // Exclude the featured article from any section automatically so promoting
        // an existing section article to featured never fails validation.
        $sectionsPayload = collect($validated['sections'])->map(function (array $section) use ($featuredId): array {
            $articles = collect($section['articles'])
                ->map(fn ($id) => (int) $id)
                ->when($featuredId, fn ($ids) => $ids->reject(fn (int $id) => $id === $featuredId))
                ->unique()
                ->values()
                ->all();

            $items = isset($section['items'])
                ? collect($section['items'])
                    ->map(fn (array $item) => [
                        'type' => $item['type'],
                        'id' => (int) $item['id'],
                    ])
                    ->reject(fn (array $item) => $item['type'] === 'article' && $featuredId && $item['id'] === $featuredId)
                    ->values()
                    ->all()
                : collect($articles)->map(fn (int $id) => ['type' => 'article', 'id' => $id])->all();

            return [
                'id' => (int) $section['id'],
                'grid_type' => $section['grid_type'] ?? null,
                'articles' => $articles,
                'items' => $items,
            ];
        });

        $articleIds = $sectionsPayload
            ->flatMap(fn (array $section) => $section['articles'])
            ->values();

        $sectionIds = $sectionsPayload->pluck('id');

        if (HomepageSection::query()
            ->whereIn('id', $sectionIds)
            ->where('slug', 'en-portada')
            ->exists()) {
            throw ValidationException::withMessages([
                'sections' => 'La noticia principal se elige en su espacio exclusivo, no en una sección.',
            ]);
        }

        if ($articleIds->unique()->count() !== $articleIds->count()) {
            throw ValidationException::withMessages([
                'sections' => 'Cada noticia solo puede estar en una sección de la portada.',
            ]);
        }

        if ($articleIds->isNotEmpty()
            && Article::published()->whereIn('id', $articleIds)->count() !== $articleIds->count()) {
            throw ValidationException::withMessages([
                'sections' => 'Solo se pueden organizar noticias publicadas.',
            ]);
        }

        DB::transaction(function () use ($sectionsPayload, $featuredId): void {
            DB::table('homepage_section_article')->delete();

            foreach ($sectionsPayload as $section) {
                if ($section['grid_type']) {
                    HomepageSection::whereKey($section['id'])->update([
                        'grid_type' => $section['grid_type'],
                    ]);
                }

                $articlePos = 0;
                foreach ($section['items'] as $position => $item) {
                    if ($item['type'] === 'article') {
                        DB::table('homepage_section_article')->insert([
                            'homepage_section_id' => $section['id'],
                            'article_id' => $item['id'],
                            'position' => $position,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        $articlePos++;
                    } elseif ($item['type'] === 'banner') {
                        SectionBanner::whereKey($item['id'])->update([
                            'homepage_section_id' => $section['id'],
                            'position' => $position,
                        ]);
                    }
                }
            }

            Article::query()->update(['is_featured' => false]);

            if ($featuredId) {
                Article::whereKey($featuredId)->update(['is_featured' => true]);
            }
        });

        return response()->json(['message' => 'La portada se actualizó correctamente.']);
    }

    public function storeSection(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
        ]);

        HomepageSection::create([
            'name' => $validated['name'],
            'slug' => $this->generateSectionSlug($validated['name']),
        ]);

        return back()->with('success', 'La sección se creó correctamente.');
    }

    public function updateSection(Request $request, HomepageSection $section): RedirectResponse
    {
        abort_if($section->slug === 'en-portada', 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $section->update([
            'name' => $validated['name'],
            'slug' => $validated['name'] === $section->name
                ? $section->slug
                : $this->generateSectionSlug($validated['name'], $section->id),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'La sección se actualizó correctamente.');
    }

    public function destroySection(HomepageSection $section): RedirectResponse
    {
        abort_if($section->slug === 'en-portada', 404);

        $section->delete();

        return back()->with('success', 'La sección se eliminó correctamente.');
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($request, $category, $validated): void {
            $previousSlug = $category->slug;

            $category->update([
                'name' => $validated['name'],
                'slug' => $validated['name'] === $category->name
                    ? $category->slug
                    : $this->generateCategorySlug($validated['name'], $category->id),
                'description' => $validated['description'] ?? null,
                'is_active' => $request->boolean('is_active'),
            ]);

            if ($previousSlug !== $category->slug) {
                DB::table('slug_redirects')->updateOrInsert(
                    ['resource_type' => 'category', 'old_slug' => $previousSlug],
                    [
                        'article_id' => null,
                        'category_id' => $category->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                );
            }
        });

        return back()->with('success', 'La página temática se actualizó correctamente.');
    }

    public function destroyCategory(Category $category): RedirectResponse
    {
        $category->delete();

        return back()->with('success', 'La página se eliminó; las noticias se conservaron.');
    }
}
