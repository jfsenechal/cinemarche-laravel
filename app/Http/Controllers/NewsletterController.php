<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\NewsletterRequest;
use App\Mail\ConfirmSubscriptionMail;
use App\Mail\ConfirmUnsubscriptionMail;
use App\Models\Contact;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;

/**
 * Lettre d'info : inscription et désinscription depuis le site, toutes deux confirmées par un
 * lien envoyé à l'adresse donnée. La réponse du formulaire est la même que l'adresse soit
 * connue ou non : elle ne révèle pas qui est abonné.
 */
final class NewsletterController extends Controller
{
    public function store(NewsletterRequest $request): RedirectResponse
    {
        $email = $request->email();

        if ($request->isSubscribing()) {
            $contact = Contact::query()->firstOrCreate(['email' => $email]);

            if (! $contact->isSubscribed()) {
                Mail::to($email)->queue(new ConfirmSubscriptionMail($contact));
            }

            $message = "C'est noté. Si l'adresse {$email} n'est pas encore abonnée, un e-mail vient d'y partir : cliquez sur le lien qu'il contient pour confirmer votre inscription.";
        } else {
            $contact = Contact::query()->where('email', $email)->first();

            if ($contact?->isSubscribed()) {
                Mail::to($email)->queue(new ConfirmUnsubscriptionMail($contact));
            }

            $message = "C'est noté. Si l'adresse {$email} est abonnée, un e-mail vient d'y partir : cliquez sur le lien qu'il contient pour confirmer votre désinscription.";
        }

        return redirect()->to(route('home').'#lettre')->with('newsletter_status', $message);
    }

    public function confirm(Request $request, Contact $contact): View|Response
    {
        if (! $request->hasValidSignature()) {
            return $this->invalidLink();
        }

        $contact->confirm();

        return view('newsletter.confirmed', ['contact' => $contact]);
    }

    public function showUnsubscribe(Request $request, Contact $contact): View|Response
    {
        if (! $request->hasValidSignature()) {
            return $this->invalidLink();
        }

        return view('newsletter.unsubscribe', [
            'contact' => $contact,
            'confirmUrl' => $request->fullUrl(),
        ]);
    }

    /**
     * Aussi appelée sans jeton CSRF par les messageries (en-tête List-Unsubscribe-Post) : la
     * signature du lien suffit à authentifier la demande.
     */
    public function unsubscribe(Request $request, Contact $contact): View|Response
    {
        if (! $request->hasValidSignature()) {
            return $this->invalidLink();
        }

        $contact->unsubscribe();

        return view('newsletter.unsubscribed', ['contact' => $contact]);
    }

    private function invalidLink(): Response
    {
        return response()->view('newsletter.invalid-link', status: 403);
    }
}
