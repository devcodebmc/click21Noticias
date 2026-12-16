<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:180'],
            'tipo' => ['nullable', Rule::in(['noticias', 'perfiles', 'configuracion'])],
        ]);
        $search = trim($validated['q'] ?? '');
        $type = $validated['tipo'] ?? '';

        $activityLogs = ActivityLog::query()
            ->with('user')
            ->when($type === 'noticias', fn ($query) => $query->where('subject_type', 'Article'))
            ->when($type === 'perfiles', fn ($query) => $query->where('subject_type', 'User'))
            ->when($type === 'configuracion', fn ($query) => $query->where('event', 'like', 'site.%'))
            ->when($search !== '', function ($query) use ($search): void {
                $escapedSearch = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
                $pattern = '%'.$escapedSearch.'%';

                $query->where(function ($matches) use ($pattern): void {
                    $matches->whereRaw("event LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereRaw("subject_label LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereRaw("ip_address LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereHas('user', fn ($user) => $user->whereRaw("name LIKE ? ESCAPE '!'", [$pattern]));
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.activity-logs.index', compact('activityLogs', 'search', 'type'));
    }
}
