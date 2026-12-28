<?php

declare(strict_types=1);

use App\Mail\ConfirmSubscriptionMail;
use App\Mail\ConfirmUnsubscriptionMail;
use App\Models\Contact;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

use function Pest\Laravel\assertDatabaseMissing;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\travel;

it('sends a confirmation link and keeps the address pending until it is clicked', function () {
    Mail::fake();

    post(route('newsletter.store'), ['action' => 'inscription', 'email' => ' Marie.Dupont@Exemple.be '])
        ->assertRedirect(route('home').'#lettre')
        ->assertSessionHas('newsletter_status', fn (string $status): bool => str_contains($status, 'marie.dupont@exemple.be'));

    $contact = Contact::query()->sole();
    expect($contact->email)->toBe('marie.dupont@exemple.be')
        ->and($contact->isSubscribed())->toBeFalse();
    Mail::assertQueued(ConfirmSubscriptionMail::class, fn (ConfirmSubscriptionMail $mail): bool => $mail->hasTo('marie.dupont@exemple.be') && $mail->contact->is($contact));
});

it('confirms the subscription from the emailed link', function () {
    $contact = Contact::factory()->pending()->create();

    get($contact->confirmationUrl())
        ->assertOk()
        ->assertSeeText('Inscription confirmée')
        ->assertSeeText($contact->email);

    expect($contact->fresh()->isSubscribed())->toBeTrue();
});

it('refuses a confirmation link once it has expired or been tampered with', function () {
    $contact = Contact::factory()->pending()->create();
    $url = $contact->confirmationUrl();

    get(route('newsletter.confirm', $contact))->assertForbidden()->assertSeeText('Ce lien n’est plus valable');

    travel(Contact::CONFIRMATION_DAYS + 1)->days();
    get($url)->assertForbidden();

    expect($contact->fresh()->isSubscribed())->toBeFalse();
});

it('gives the same answer for an address already subscribed, without writing to it', function () {
    Mail::fake();
    $contact = Contact::factory()->create();

    post(route('newsletter.store'), ['action' => 'inscription', 'email' => $contact->email])
        ->assertRedirect(route('home').'#lettre')
        ->assertSessionHas('newsletter_status');

    Mail::assertNothingQueued();
    expect(Contact::query()->count())->toBe(1);
});

it('asks a former subscriber to confirm again before writing to them', function () {
    Mail::fake();
    $contact = Contact::factory()->unsubscribed()->create();

    post(route('newsletter.store'), ['action' => 'inscription', 'email' => $contact->email]);

    Mail::assertQueued(ConfirmSubscriptionMail::class);
    expect($contact->fresh()->isSubscribed())->toBeFalse();

    get($contact->confirmationUrl())->assertOk();
    expect($contact->fresh()->isSubscribed())->toBeTrue();
});

it('sends an unsubscribe link to a subscribed address only', function (string $email, bool $isSent) {
    Mail::fake();
    Contact::factory()->create(['email' => 'abonne@exemple.be']);
    Contact::factory()->pending()->create(['email' => 'en-attente@exemple.be']);

    post(route('newsletter.store'), ['action' => 'desinscription', 'email' => $email])
        ->assertRedirect(route('home').'#lettre')
        ->assertSessionHas('newsletter_status');

    $isSent
        ? Mail::assertQueued(ConfirmUnsubscriptionMail::class, fn (ConfirmUnsubscriptionMail $mail): bool => $mail->hasTo($email))
        : Mail::assertNothingQueued();
    assertDatabaseMissing('contacts', ['email' => 'inconnu@exemple.be']);
})->with([
    'subscribed' => ['abonne@exemple.be', true],
    'pending' => ['en-attente@exemple.be', false],
    'unknown' => ['inconnu@exemple.be', false],
]);

it('unsubscribes after the confirmation page, and in one click from a mail client', function () {
    $contact = Contact::factory()->create();

    get($contact->unsubscribeUrl())
        ->assertOk()
        ->assertSeeText('Se désinscrire')
        ->assertSeeText($contact->email);
    expect($contact->fresh()->isSubscribed())->toBeTrue();

    post($contact->unsubscribeUrl())
        ->assertOk()
        ->assertSeeText('Désinscription confirmée');
    expect($contact->fresh()->isSubscribed())->toBeFalse();
});

it('refuses an unsigned unsubscribe request', function () {
    $contact = Contact::factory()->create();

    post(route('newsletter.unsubscribe', $contact))->assertForbidden();

    expect($contact->fresh()->isSubscribed())->toBeTrue();
});

it('explains an invalid address in French', function () {
    Mail::fake();

    post(route('newsletter.store'), ['action' => 'inscription', 'email' => 'marie.dupont'])
        ->assertRedirect(route('home').'#lettre')
        ->assertSessionHasErrors(['email' => 'Cette adresse e-mail ne semble pas complète : vérifiez-la (par exemple : vous@exemple.be).']);

    Mail::assertNothingQueued();
    assertDatabaseMissing('contacts', ['email' => 'marie.dupont']);
});

it('shows the result of the form on the home page', function () {
    $this->withSession(['newsletter_status' => 'C’est noté.'])
        ->get(route('home'))
        ->assertOk()
        ->assertSeeInOrder(['id="lettre-statut"', 'role="status"', '>C’est noté.</p>'], false);
});

it('puts the address in the confirmation email', function () {
    $contact = Contact::factory()->pending()->create(['email' => 'marie.dupont@exemple.be']);

    $rendered = (new ConfirmSubscriptionMail($contact))->render();

    expect($rendered)
        ->toContain('marie.dupont@exemple.be')
        ->toContain('Confirmer mon inscription')
        ->toContain(e(URL::to('/lettre-d-info/confirmer/'.$contact->id)));
});
