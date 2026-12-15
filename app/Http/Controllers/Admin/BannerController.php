<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HomepageSection;
use App\Models\SectionBanner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BannerController extends Controller
{
    public function index(Request $request): View
    {
        SectionBanner::deactivateExpired();

        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:180'],
        ]);
        $search = trim($validated['q'] ?? '');

        $banners = SectionBanner::query()
            ->with('section')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($matches) use ($search): void {
                    $matches->where('title', 'like', "%{$search}%")
                        ->orWhere('target_url', 'like', "%{$search}%")
                        ->orWhereHas('section', fn ($section) => $section->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('updated_at')
            ->paginate(12)
            ->withQueryString();

        $sections = HomepageSection::query()
            ->where('slug', '!=', 'en-portada')
            ->with([
                'articles' => fn ($query) => $query->published()
                    ->where('articles.is_featured', false)
                    ->select('articles.id'),
                'banners' => fn ($query) => $query->where('placement', 'section_grid'),
            ])
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        $trayBanners = SectionBanner::query()
            ->where('placement', 'section_grid')
            ->where('is_active', true)
            ->orderBy('title')
            ->get();

        $gridTypes = HomepageSection::GRID_TYPES;

        return view('admin.banners.index', compact('banners', 'sections', 'trayBanners', 'gridTypes', 'search'));
    }

    public function create(): View
    {
        $banner = new SectionBanner([
            'placement' => 'section_grid',
            'is_active' => true,
        ]);

        return $this->bannerForm($banner);
    }

    public function edit(SectionBanner $banner): View
    {
        return $this->bannerForm($banner);
    }

    private function bannerForm(SectionBanner $banner): View
    {
        $sections = HomepageSection::query()
            ->where('slug', '!=', 'en-portada')
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        $placements = SectionBanner::PLACEMENTS;

        return view('admin.banners.form', compact('banner', 'sections', 'placements'));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->saveBanner($request, new SectionBanner());
    }

    public function update(Request $request, SectionBanner $banner): RedirectResponse
    {
        return $this->saveBanner($request, $banner);
    }

    private function saveBanner(Request $request, SectionBanner $banner): RedirectResponse
    {
        $placement = $request->input('placement', 'section_grid');

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'placement' => ['required', Rule::in(array_keys(SectionBanner::PLACEMENTS))],
            'homepage_section_id' => [
                $placement === 'section_grid' ? 'required' : 'nullable',
                'integer',
                'exists:homepage_sections,id',
            ],
            'target_url' => ['nullable', 'url', 'max:500'],
            'image' => [
                $banner->exists ? 'nullable' : 'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'is_active' => ['nullable', 'boolean'],
            'no_expiration' => ['nullable', 'boolean'],
            'expires_at' => ['nullable', 'date'],
        ], [
            'title.required' => 'Escribe el nombre o anunciante del banner.',
            'homepage_section_id.required' => 'Elige la sección donde se mostrará el banner.',
            'image.required' => 'Sube una imagen para el banner.',
        ]);

        $sectionId = $validated['placement'] === 'section_grid'
            ? (int) $validated['homepage_section_id']
            : null;

        if ($sectionId) {
            $section = HomepageSection::findOrFail($sectionId);
            abort_if($section->slug === 'en-portada', 404);
        }

        if ($request->hasFile('image')) {
            if ($banner->image_path && ! str_starts_with($banner->image_path, 'http')) {
                Storage::disk('public')->delete($banner->image_path);
            }
            $banner->image_path = $request->file('image')->store('banners', 'public');
        }

        $position = $banner->exists ? $banner->position : 0;
        if (! $banner->exists && $sectionId) {
            $maxArticlePos = (int) DB::table('homepage_section_article')
                ->where('homepage_section_id', $sectionId)
                ->max('position');
            $maxBannerPos = (int) SectionBanner::where('homepage_section_id', $sectionId)->max('position');
            $position = max($maxArticlePos, $maxBannerPos) + 1;
        }

        $expiresAt = $request->boolean('no_expiration') || empty($validated['expires_at'])
            ? null
            : \Illuminate\Support\Carbon::parse($validated['expires_at']);
        $isActive = $request->boolean('is_active');

        if ($isActive && $expiresAt && $expiresAt->isPast()) {
            return back()
                ->withInput()
                ->withErrors(['expires_at' => 'La fecha de vigencia ya venció; elige una fecha futura para mantenerlo visible.']);
        }

        $banner->fill([
            'title' => $validated['title'],
            'placement' => $validated['placement'],
            'homepage_section_id' => $sectionId,
            'target_url' => $validated['target_url'] ?? null,
            'position' => $position,
            'is_active' => $isActive,
            'expires_at' => $expiresAt,
        ]);
        $banner->save();

        return redirect()
            ->route('admin.banners.index')
            ->with('success', 'El banner publicitario se guardó correctamente.');
    }

    public function toggleStatus(SectionBanner $banner): RedirectResponse
    {
        if (! $banner->is_active && $banner->isExpired()) {
            return back()->withErrors([
                'expires_at' => 'No se puede activar un banner con vigencia vencida. Actualiza su fecha de vigencia primero.',
            ]);
        }

        $banner->update(['is_active' => ! $banner->is_active]);

        return back()->with(
            'success',
            $banner->is_active ? 'El banner ahora está visible.' : 'El banner se ocultó del sitio.',
        );
    }

    public function savePositions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'sections' => ['required', 'array'],
            'sections.*.id' => ['required', 'integer', 'exists:homepage_sections,id'],
            'sections.*.items' => ['present', 'array'],
            'sections.*.items.*.type' => ['required', Rule::in(['article', 'banner'])],
            'sections.*.items.*.id' => ['required', 'integer'],
        ]);

        DB::transaction(function () use ($validated): void {
            foreach ($validated['sections'] as $section) {
                $sectionId = (int) $section['id'];

                // Shift existing positions first to avoid unique (homepage_section_id, position) collisions.
                DB::table('homepage_section_article')
                    ->where('homepage_section_id', $sectionId)
                    ->increment('position', 10000);

                foreach ($section['items'] as $position => $item) {
                    if ($item['type'] === 'article') {
                        DB::table('homepage_section_article')
                            ->where('homepage_section_id', $sectionId)
                            ->where('article_id', (int) $item['id'])
                            ->update(['position' => $position, 'updated_at' => now()]);
                    } else {
                        SectionBanner::whereKey((int) $item['id'])->update([
                            'homepage_section_id' => $sectionId,
                            'placement' => 'section_grid',
                            'position' => $position,
                        ]);
                    }
                }
            }
        });

        return response()->json([
            'message' => 'La ubicación de los banners en el grid se guardó correctamente.',
        ]);
    }

    public function destroy(SectionBanner $banner): RedirectResponse
    {
        if ($banner->image_path && ! str_starts_with($banner->image_path, 'http')) {
            Storage::disk('public')->delete($banner->image_path);
        }

        $banner->delete();

        return back()->with('success', 'El banner publicitario se eliminó.');
    }
}
