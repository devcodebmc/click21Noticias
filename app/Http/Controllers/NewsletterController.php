<?php

namespace App\Http\Controllers;

use App\Mail\NewsletterBroadcastMail;
use App\Mail\NewsletterConfirmationMail;
use App\Models\Article;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class NewsletterController extends Controller
{
    private const CONFIRMATION_RESEND_COOLDOWN_MINUTES = 15;

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'website' => ['prohibited'],
            'email' => ['required', 'email:rfc', 'max:254'],
            'consent' => ['accepted'],
        ], [
            'email.required' => 'Escribe tu correo para apuntarte.',
            'email.email' => 'Escribe un correo electrónico válido.',
            'consent.accepted' => 'Confirma que quieres recibir el boletín.',
        ]);

        $now = now();
        $subscriber = NewsletterSubscriber::firstOrCreate(
            ['email' => mb_strtolower(trim($validated['email']))],
            [
                'consented_at' => $now,
                'subscribed_at' => $now,
                'confirmation_sent_at' => $now,
            ],
        );

        $isNewSubscriber = $subscriber->wasRecentlyCreated;
        $alreadyConfirmed = ! $isNewSubscriber && $subscriber->confirmed_at !== null;
        $shouldSendConfirmation = $isNewSubscriber;

        if (! $isNewSubscriber && $subscriber->confirmed_at === null) {
            $cutoff = now()->subMinutes(self::CONFIRMATION_RESEND_COOLDOWN_MINUTES);
            $shouldSendConfirmation = NewsletterSubscriber::query()
                ->whereKey($subscriber->getKey())
                ->whereNull('confirmed_at')
                ->where(function ($query) use ($cutoff) {
                    $query->whereNull('confirmation_sent_at')
                        ->orWhere('confirmation_sent_at', '<=', $cutoff);
                })
                ->update([
                    'confirmation_sent_at' => now(),
                    'updated_at' => now(),
                ]) === 1;
        }

        if ($shouldSendConfirmation) {
            try {
                Mail::to($subscriber->email)->send(new NewsletterConfirmationMail($subscriber));
            } catch (TransportExceptionInterface $exception) {
                report($exception);

                if ($isNewSubscriber) {
                    $subscriber->delete();
                } else {
                    NewsletterSubscriber::query()
                        ->whereKey($subscriber->getKey())
                        ->whereNull('confirmed_at')
                        ->update([
                            'confirmation_sent_at' => null,
                            'updated_at' => now(),
                        ]);
                }

                return back()
                    ->withInput()
                    ->withErrors(['newsletter' => 'No pudimos enviar el enlace de confirmación. Inténtalo más tarde.']);
            }
        }

        if ($alreadyConfirmed) {
            $status = 'Este correo ya está suscrito al boletín.';
        } elseif ($shouldSendConfirmation) {
            $status = $isNewSubscriber
                    ? 'Te enviamos un enlace para confirmar tu correo. Al abrirlo, tu suscripción quedará activa.'
                    : 'Te reenviamos el enlace de confirmación. Revisa también la carpeta de spam.';
        } else {
            $status = 'Ya te enviamos un enlace de confirmación. Revisa tu correo o la carpeta de spam.';
        }

        return back()->with(
            'newsletter_status',
            $status,
        );
    }

    public function confirm(NewsletterSubscriber $subscriber): View
    {
        $alreadyConfirmed = $subscriber->confirmed_at !== null;
        $welcomeMailSent = false;

        if (! $alreadyConfirmed) {
            $subscriber->forceFill([
                'confirmed_at' => now(),
                'subscribed_at' => now(),
            ])->save();

            $articles = Article::published()
                ->with('category')
                ->latest('published_at')
                ->take(3)
                ->get();

            try {
                Mail::to($subscriber->email)->send(new NewsletterBroadcastMail(
                    newsletterSubject: '¡Bienvenido al boletín de Click 21 Noticias!',
                    introMessage: 'Tu correo quedó confirmado. Te compartimos algunas historias recientes; a partir de ahora recibirás nuestras próximas ediciones.',
                    articles: $articles,
                    unsubscribeUrl: URL::signedRoute('newsletter.unsubscribe', [
                        'subscriber' => $subscriber->id,
                    ]),
                ));
                $welcomeMailSent = true;
            } catch (TransportExceptionInterface $exception) {
                report($exception);
            }
        }

        return view('news.newsletter-confirm', compact('subscriber', 'alreadyConfirmed', 'welcomeMailSent'));
    }

    public function unsubscribe(int $subscriber): RedirectResponse
    {
        NewsletterSubscriber::find($subscriber)?->delete();

        return redirect()->route('home')->with(
            'newsletter_status',
            'Tu correo fue dado de baja del boletín. ¡Gracias por habernos leído!',
        );
    }
}
