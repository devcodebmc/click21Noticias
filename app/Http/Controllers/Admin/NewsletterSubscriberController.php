<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\NewsletterBroadcastMail;
use App\Models\Article;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class NewsletterSubscriberController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:254'],
        ]);
        $search = trim($validated['q'] ?? '');
        $subscriberCount = NewsletterSubscriber::query()->whereNotNull('confirmed_at')->count();

        $subscribers = NewsletterSubscriber::query()
            ->whereNotNull('confirmed_at')
            ->when($search !== '', fn ($query) => $query->where('email', 'like', "%{$search}%"))
            ->latest('subscribed_at')
            ->paginate(15)
            ->withQueryString();

        $recentArticles = Article::published()
            ->with('category')
            ->latest('published_at')
            ->take(12)
            ->get();

        return view('admin.newsletter.index', compact('subscribers', 'recentArticles', 'subscriberCount', 'search'));
    }

    public function articles(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));

        $articles = Article::published()
            ->with('category')
            ->when($query !== '', function ($builder) use ($query) {
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query);
                $builder->where('title', 'like', "%{$escaped}%");
            })
            ->latest('published_at')
            ->take(15)
            ->get()
            ->map(fn (Article $article) => [
                'id' => $article->id,
                'title' => $article->title,
                'category' => $article->category?->name ?? 'General',
                'published_at' => $article->published_at?->translatedFormat('d M Y'),
            ]);

        return response()->json(['articles' => $articles]);
    }

    public function send(Request $request): RedirectResponse
    {
        $sendMode = $request->input('send_mode', 'all');

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:5000'],
            'article_ids' => ['nullable', 'array'],
            'article_ids.*' => ['integer', 'exists:articles,id'],
            'send_mode' => ['nullable', 'in:test,all'],
        ], [
            'subject.required' => 'Escribe un asunto para el boletín.',
            'message.required' => 'Escribe el mensaje principal del boletín.',
        ]);

        $articleIds = $validated['article_ids'] ?? [];
        $articles = empty($articleIds)
            ? collect()
            : Article::published()
                ->with('category')
                ->whereIn('id', $articleIds)
                ->latest('published_at')
                ->get();

        if ($sendMode === 'test') {
            $fromEmail = (string) config('mail.from.address');
            if ($fromEmail === '') {
                return back()
                    ->withInput()
                    ->withErrors(['mail' => 'No hay un correo remitente configurado en MAIL_FROM_ADDRESS.']);
            }

            try {
                Mail::to($fromEmail)->send(new NewsletterBroadcastMail(
                    newsletterSubject: $validated['subject'],
                    introMessage: $validated['message'],
                    articles: $articles,
                ));
            } catch (\Throwable $exception) {
                report($exception);

                return back()
                    ->withInput()
                    ->withErrors(['mail' => 'No se pudo enviar el correo de prueba: '.$exception->getMessage()]);
            }

            return back()->with('success', 'Se envió la prueba del boletín a '.$fromEmail.'.');
        }

        $subscribers = NewsletterSubscriber::query()
            ->whereNotNull('confirmed_at')
            ->orderBy('id')
            ->get();

        if ($subscribers->isEmpty()) {
            return back()
                ->withInput()
                ->withErrors(['mail' => 'Aún no hay suscriptores registrados para enviar el boletín.']);
        }

        $sentCount = 0;
        $lastError = null;

        foreach ($subscribers as $subscriber) {
            try {
                $unsubscribeUrl = URL::signedRoute('newsletter.unsubscribe', [
                    'subscriber' => $subscriber->id,
                ]);

                Mail::to($subscriber->email)->send(new NewsletterBroadcastMail(
                    newsletterSubject: $validated['subject'],
                    introMessage: $validated['message'],
                    articles: $articles,
                    unsubscribeUrl: $unsubscribeUrl,
                ));

                $sentCount++;
            } catch (\Throwable $exception) {
                report($exception);
                $lastError = $exception->getMessage();
            }
        }

        if ($sentCount === 0) {
            return back()
                ->withInput()
                ->withErrors(['mail' => 'No se pudo enviar el boletín: '.$lastError]);
        }

        $label = $sentCount === 1 ? 'suscriptor' : 'suscriptores';

        return back()->with('success', "Boletín enviado a {$sentCount} {$label}.");
    }

    public function destroy(NewsletterSubscriber $subscriber): RedirectResponse
    {
        $subscriber->delete();

        return back()->with('success', 'Se eliminó el correo del boletín.');
    }
}
