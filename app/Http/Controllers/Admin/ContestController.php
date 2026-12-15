<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ContestWinnerMail;
use App\Models\Contest;
use App\Models\ContestEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ContestController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:180'],
        ]);
        $search = trim($validated['q'] ?? '');

        $contests = Contest::query()
            ->withCount('entries')
            ->with('winner')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($matches) use ($search): void {
                    $matches->where('title', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('sponsor_name', 'like', "%{$search}%")
                        ->orWhere('prize', 'like', "%{$search}%");
                });
            })
            ->latest('created_at')
            ->paginate(12)
            ->withQueryString();

        return view('admin.contests.index', compact('contests', 'search'));
    }

    public function create(): View
    {
        return $this->contestForm(new Contest(['is_active' => true]));
    }

    public function edit(Contest $contest): View|RedirectResponse
    {
        if ($contest->is_closed) {
            return redirect()
                ->route('admin.contests.index')
                ->withErrors(['contest' => 'Este concurso ya fue cerrado y no puede editarse.']);
        }

        return $this->contestForm($contest);
    }

    private function contestForm(Contest $contest): View
    {
        return view('admin.contests.form', compact('contest'));
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->saveContest($request, new Contest());
    }

    public function update(Request $request, Contest $contest): RedirectResponse
    {
        if ($contest->is_closed) {
            return redirect()
                ->route('admin.contests.index')
                ->withErrors(['contest' => 'Este concurso ya fue cerrado y no puede editarse.']);
        }

        return $this->saveContest($request, $contest);
    }

    private function saveContest(Request $request, Contest $contest): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'sponsor_name' => ['required', 'string', 'max:120'],
            'sponsor_url' => ['nullable', 'url', 'max:500'],
            'prize' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:3000'],
            'max_entries' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
            'no_limit' => ['nullable', 'boolean'],
            'no_expiration' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'title.required' => 'Escribe el título de la dinámica o concurso.',
            'sponsor_name.required' => 'Indica el nombre del negocio local patrocinador.',
            'prize.required' => 'Describe el premio que se rifa.',
        ]);

        $startsAt = ! empty($validated['starts_at']) ? Carbon::parse($validated['starts_at']) : null;
        $endsAt = $request->boolean('no_expiration') || empty($validated['ends_at'])
            ? null
            : Carbon::parse($validated['ends_at']);

        if ($startsAt && $endsAt && $endsAt->lessThanOrEqualTo($startsAt)) {
            return back()
                ->withInput()
                ->withErrors(['ends_at' => 'La fecha de cierre debe ser posterior a la fecha de inicio.']);
        }

        $maxEntries = $request->boolean('no_limit') || empty($validated['max_entries'])
            ? null
            : (int) $validated['max_entries'];

        if ($request->hasFile('image')) {
            if ($contest->image_path && ! str_starts_with($contest->image_path, 'http')) {
                Storage::disk('public')->delete($contest->image_path);
            }
            $contest->image_path = $request->file('image')->store('contests', 'public');
        }

        $slug = $contest->exists && $contest->title === $validated['title']
            ? $contest->slug
            : $this->generateSlug($validated['title'], $contest->id);

        $contest->fill([
            'title' => $validated['title'],
            'slug' => $slug,
            'sponsor_name' => $validated['sponsor_name'],
            'sponsor_url' => $validated['sponsor_url'] ?? null,
            'prize' => $validated['prize'],
            'description' => $validated['description'] ?? null,
            'max_entries' => $maxEntries,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'is_active' => $request->boolean('is_active'),
        ]);
        $contest->save();

        return redirect()
            ->route('admin.contests.index')
            ->with('success', 'La dinámica se guardó correctamente.');
    }

    public function toggleStatus(Contest $contest): RedirectResponse
    {
        if ($contest->is_closed) {
            return back()->withErrors(['contest' => 'Este concurso ya está cerrado definitivamente.']);
        }

        $contest->update(['is_active' => ! $contest->is_active]);

        return back()->with(
            'success',
            $contest->is_active ? 'La dinámica ahora está activa.' : 'La dinámica se pausó.',
        );
    }

    public function draw(Contest $contest): View
    {
        $contest->load(['entries', 'winner']);

        return view('admin.contests.draw', compact('contest'));
    }

    public function storeWinner(Request $request, Contest $contest): JsonResponse
    {
        if ($contest->is_closed) {
            return response()->json([
                'message' => 'Este concurso ya está cerrado y su ganador es definitivo.',
            ], 422);
        }

        $validated = $request->validate([
            'winner_entry_id' => ['required', 'integer', 'exists:contest_entries,id'],
        ]);

        $entry = $contest->entries()->whereKey($validated['winner_entry_id'])->firstOrFail();

        $contest->update([
            'winner_entry_id' => $entry->id,
            'drawn_at' => now(),
        ]);

        return response()->json([
            'message' => '¡Ganador registrado! Recuerda cerrar el concurso para confirmarlo definitivamente.',
            'winner' => [
                'id' => $entry->id,
                'name' => $entry->participant_name,
                'ticket_code' => $entry->ticket_code,
                'email' => $entry->email,
                'phone' => $entry->phone,
                'facebook_handle' => $entry->facebook_handle,
                'social_network' => $entry->social_network,
                'social_network_label' => $entry->socialNetworkLabel(),
            ],
        ]);
    }

    public function closeContest(Contest $contest): RedirectResponse
    {
        if (! $contest->is_closed && ! $contest->winner_entry_id) {
            return back()->withErrors([
                'contest' => 'Primero debes realizar el sorteo y obtener un ganador antes de cerrar el concurso.',
            ]);
        }

        if (! $contest->is_closed) {
            $contest->update([
                'is_closed' => true,
                'is_active' => false,
                'closed_at' => now(),
            ]);
        }

        $contest->refresh();
        $contest->load('winner');

        if (! $contest->winner) {
            return back()->withErrors(['contest' => 'No se encontró el ganador para enviar la notificación.']);
        }

        if ($contest->winner_notified_at) {
            return back()->with('success', 'El concurso ya estaba cerrado y el ganador ya fue notificado.');
        }

        try {
            Mail::to($contest->winner->email)->send(new ContestWinnerMail($contest, $contest->winner));
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return back()->withErrors([
                'contest' => 'El concurso quedó cerrado, pero no se pudo enviar el aviso al ganador. Puedes reintentarlo desde la ruleta.',
            ]);
        }

        $contest->update(['winner_notified_at' => now()]);

        return back()->with('success', 'Concurso cerrado y ganador notificado por correo.');
    }

    public function resetWinner(Contest $contest): RedirectResponse
    {
        if ($contest->is_closed) {
            return back()->withErrors(['contest' => 'Este concurso ya está cerrado y no se puede reiniciar.']);
        }

        $contest->update([
            'winner_entry_id' => null,
            'drawn_at' => null,
        ]);

        return back()->with('success', 'El sorteo se reinició. Ya puedes girar la ruleta de nuevo.');
    }

    public function destroyEntry(Contest $contest, ContestEntry $entry): RedirectResponse
    {
        abort_if($entry->contest_id !== $contest->id, 404);

        if ($contest->is_closed) {
            return back()->withErrors(['contest' => 'Este concurso ya está cerrado; no se pueden eliminar participantes.']);
        }

        if ($contest->winner_entry_id === $entry->id) {
            $contest->update(['winner_entry_id' => null, 'drawn_at' => null]);
        }

        $entry->delete();

        return back()->with('success', 'Participante eliminado de la dinámica.');
    }

    public function destroy(Contest $contest): RedirectResponse
    {
        if ($contest->image_path && ! str_starts_with($contest->image_path, 'http')) {
            Storage::disk('public')->delete($contest->image_path);
        }

        $contest->delete();

        return back()->with('success', 'La dinámica se eliminó correctamente.');
    }

    private function generateSlug(string $title, ?int $contestId = null): string
    {
        $base = Str::limit(Str::slug($title) ?: 'dinamica', 160, '');
        $slug = $base;
        $suffix = 2;

        while (Contest::query()
            ->where('slug', $slug)
            ->when($contestId, fn ($query) => $query->whereKeyNot($contestId))
            ->exists()) {
            $ending = '-'.$suffix++;
            $slug = Str::limit($base, 160 - strlen($ending), '').$ending;
        }

        return $slug;
    }
}
