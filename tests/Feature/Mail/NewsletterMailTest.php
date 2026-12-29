<?php

declare(strict_types=1);

use App\Mail\NewsletterMail;
use App\Models\Contact;
use App\Models\Film;
use App\Models\Newsletter;
use App\Models\Screening;
use App\Models\Venue;
use Carbon\CarbonImmutable;

use function Pest\Laravel\travelTo;

it('gives each subscriber their own unsubscribe link, also for one-click unsubscribing', function () {
    $contact = Contact::factory()->create();
    $mail = new NewsletterMail(Newsletter::factory()->create(['subject' => 'La semaine du 30 décembre', 'body' => '<p>Bonne année&nbsp;!</p>']), $contact);

    $mail->assertHasSubject('La semaine du 30 décembre');
    $mail->assertSeeInHtml('Bonne année');
    $mail->assertSeeInHtml(e($contact->unsubscribeUrl()), false);

    expect($mail->headers()->text)->toBe([
        'List-Unsubscribe' => '<'.$contact->oneClickUnsubscribeUrl().'>',
        'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
    ]);
});

it('marks a preview and gives it no personal unsubscribe link', function () {
    $mail = new NewsletterMail(Newsletter::factory()->create(['subject' => 'La semaine du 30 décembre']));

    $mail->assertHasSubject('[Aperçu] La semaine du 30 décembre');
    expect($mail->headers()->text)->toBe([]);
});

it('strips unsafe markup from the letter body', function () {
    $mail = new NewsletterMail(Newsletter::factory()->create(['body' => '<p>Programme</p><script>alert(1)</script>']));

    $mail->assertSeeInHtml('Programme');
    $mail->assertDontSeeInHtml('<script>', false);
});

it('adds the programme of the chosen week below the text, day by day', function () {
    travelTo(CarbonImmutable::parse('2026-12-28 10:00'));
    $venue = Venue::factory()->create(['name' => 'CinéXtra']);
    $film = Film::factory()->create(['title' => 'The Brutalist', 'french_title' => 'Le Brutaliste', 'cover' => 'films/brutalist.jpg', 'cover_alt' => 'Un homme devant un bâtiment de béton', 'production_year' => 2024, 'duration_minutes' => 215]);
    $other = Film::factory()->create(['title' => 'Flow']);
    Screening::factory()->for($film)->for($venue)->create(['starts_at' => '2026-12-30 20:00']);
    Screening::factory()->for($film)->for($venue)->create(['starts_at' => '2027-01-02 17:30']);
    Screening::factory()->for($other)->for(Venue::factory()->create(['name' => 'Tiroir des Saveurs']))->create(['starts_at' => '2027-01-04 12:15', 'label' => 'Midi-doc']);
    Screening::factory()->for($other)->for($venue)->create(['starts_at' => '2027-01-06 20:00']); // semaine suivante

    $mail = new NewsletterMail(Newsletter::factory()->create(['body' => '<p>Bonne année&nbsp;!</p>', 'programme_week' => '2026-12-30']));

    $mail->assertSeeInOrderInHtml([
        'Bonne année',
        'La semaine du mercredi 30 décembre au mardi 5 janvier',
        'Mercredi 30 décembre', '20h00', 'Le Brutaliste',
        'Samedi 2 janvier', '17h30', 'Le Brutaliste',
        'Lundi 4 janvier', '12h15', 'Flow', 'Midi-doc · Tiroir des Saveurs',
        'Sauf mention contraire, les séances ont lieu au CinéXtra.',
        'Les films de la semaine',
        'Un homme devant un bâtiment de béton', 'Le Brutaliste', 'The Brutalist', "2024 · 3\u{00A0}h\u{00A0}35",
        'Flow',
    ]);
    $mail->assertSeeInHtml(route('films.show', $film), false);
    $mail->assertSeeInHtml($film->cover_url, false);
    $mail->assertDontSeeInHtml('Jeudi 31 décembre');
    expect(mb_substr_count($mail->render(), '20h00'))->toBe(1);
});

it('adds no programme unless a week is chosen', function () {
    Screening::factory()->create(['starts_at' => now()->addDay()]);

    (new NewsletterMail(Newsletter::factory()->create()))->assertDontSeeInHtml('La semaine du');
});
