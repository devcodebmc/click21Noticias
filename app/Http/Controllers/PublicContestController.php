<?php

namespace App\Http\Controllers;

use App\Models\Contest;
use App\Models\ContestEntry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicContestController extends Controller
{
    public function index(): View
    {
        $contests = Contest::query()
            ->visible()
            ->where(function ($query): void {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>', now());
            })
            ->withCount('entries')
            ->with('winner')
            ->latest('created_at')
            ->paginate(6);

        $finishedContests = $this->finishedContestsQuery()
            ->limit(8)
            ->get();

        return view('news.contests.index', compact('contests', 'finishedContests'));
    }

    public function history(): View
    {
        $finishedContests = $this->finishedContestsQuery()
            ->paginate(12);

        return view('news.contests.history', compact('finishedContests'));
    }

    private function finishedContestsQuery(): Builder
    {
        return Contest::query()
            ->where(function ($query): void {
                $query->where('is_closed', true)
                    ->orWhere(function ($query): void {
                        $query->whereNotNull('ends_at')
                            ->where('ends_at', '<=', now());
                    });
            })
            ->where(function ($query): void {
                $query->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now());
            })
            ->withCount('entries')
            ->with('winner')
            ->orderByDesc('closed_at')
            ->orderByDesc('ends_at')
            ->orderByDesc('created_at');
    }

    public function show(string $slug): View
    {
        $contest = Contest::query()
            ->where('slug', $slug)
            ->withCount('entries')
            ->with('winner')
            ->firstOrFail();

        return view('news.contests.show', compact('contest'));
    }

    public function register(Request $request, string $slug): RedirectResponse
    {
        $validated = $request->validate([
            'participant_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:254'],
            'social_handle' => ['required', 'string', 'max:120'],
            'terms' => ['accepted'],
        ], [
            'participant_name.required' => 'Escribe tu nombre completo.',
            'email.required' => 'Escribe tu correo electrónico.',
            'email.email' => 'Escribe un correo electrónico válido.',
            'social_handle.required' => 'Escribe el usuario o enlace de tu perfil de Facebook o Instagram.',
            'terms.accepted' => 'Acepta las bases de participación para continuar.',
        ]);

        $email = mb_strtolower(trim($validated['email']));
        $socialHandle = trim($validated['social_handle']);
        $socialNetwork = $this->socialNetworkFromHandle($socialHandle);

        $result = DB::transaction(function () use ($slug, $validated, $email, $socialHandle, $socialNetwork): array {
            $contest = Contest::query()
                ->where('slug', $slug)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $contest->isOpenForRegistration()) {
                return ['error' => 'Esta dinámica ya cerró su registro o alcanzó su límite de participantes.'];
            }

            $existing = $contest->entries()->where('email', $email)->first();
            if ($existing) {
                return [
                    'already' => true,
                    'ticket' => $existing->ticket_code,
                    'participant_name' => $existing->participant_name,
                    'social_handle' => $existing->facebook_handle,
                    'social_network' => $existing->social_network,
                    'social_network_label' => $existing->socialNetworkLabel(),
                    'contest_title' => $contest->title,
                    'prize' => $contest->prize,
                ];
            }

            do {
                $ticketCode = 'C21-'.strtoupper(Str::random(5));
            } while ($contest->entries()->where('ticket_code', $ticketCode)->exists());

            ContestEntry::create([
                'contest_id' => $contest->id,
                'participant_name' => trim($validated['participant_name']),
                'email' => $email,
                'facebook_handle' => $socialHandle,
                'social_network' => $socialNetwork,
                'ticket_code' => $ticketCode,
            ]);

            return [
                'already' => false,
                'ticket' => $ticketCode,
                'participant_name' => trim($validated['participant_name']),
                'social_handle' => $socialHandle,
                'social_network' => $socialNetwork,
                'social_network_label' => $socialNetwork === 'instagram' ? 'Instagram' : ($socialNetwork === 'facebook' ? 'Facebook' : 'Perfil social'),
                'contest_title' => $contest->title,
                'prize' => $contest->prize,
            ];
        });

        if (! empty($result['error'])) {
            return back()->withErrors(['contest' => $result['error']]);
        }

        return back()->with('contest_ticket', [
            'code' => $result['ticket'],
            'already' => $result['already'],
            'participant_name' => $result['participant_name'],
            'social_handle' => $result['social_handle'],
            'social_network' => $result['social_network'],
            'social_network_label' => $result['social_network_label'],
            'contest_title' => $result['contest_title'],
            'prize' => $result['prize'],
        ]);
    }

    private function socialNetworkFromHandle(string $handle): string
    {
        $url = preg_match('/^https?:\/\//i', $handle) ? $handle : 'https://'.ltrim($handle, '/');
        $host = parse_url($url, PHP_URL_HOST);
        $host = is_string($host) ? strtolower(preg_replace('/^www\./', '', $host) ?? '') : '';

        if (in_array($host, ['instagram.com', 'm.instagram.com'], true)) {
            return 'instagram';
        }

        if (in_array($host, ['facebook.com', 'm.facebook.com', 'fb.com'], true)) {
            return 'facebook';
        }

        return 'social';
    }
}
