<?php

declare(strict_types=1);

use App\Enums\NewsletterStatus;
use App\Filament\Resources\Newsletters\NewsletterResource;
use App\Filament\Resources\Newsletters\Pages\CreateNewsletter;
use App\Filament\Resources\Newsletters\Pages\EditNewsletter;
use App\Filament\Resources\Newsletters\Pages\ListNewsletters;
use App\Filament\Resources\Newsletters\Pages\ViewNewsletter;
use App\Filament\Resources\Newsletters\Schemas\NewsletterForm;
use App\Mail\NewsletterMail;
use App\Models\Contact;
use App\Models\Newsletter;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;

use function Pest\Laravel\get;
use function Pest\Laravel\travelTo;
use function Pest\Livewire\livewire;

it('lists the letters', function () {
    $newsletters = Newsletter::factory()->count(2)->create();

    livewire(ListNewsletters::class)
        ->loadTable()
        ->assertCanSeeTableRecords($newsletters);
});

it('opens a new letter on its page, where it is tried and sent', function () {
    livewire(CreateNewsletter::class)
        ->fillForm(['subject' => 'La semaine du 30 décembre', 'body' => '<p>Au programme</p>'])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertRedirect(NewsletterResource::getUrl('view', ['record' => Newsletter::query()->sole()]));

    expect(Newsletter::query()->sole()->status)->toBe(NewsletterStatus::Draft);
});

it('sends the letter to the subscribers', function () {
    Mail::fake();
    Contact::factory()->count(2)->create();
    $newsletter = Newsletter::factory()->create();

    livewire(ViewNewsletter::class, ['record' => $newsletter->getRouteKey()])
        ->callAction('send')
        ->assertNotified('Envoi lancé');

    Mail::assertSentCount(2);
    expect($newsletter->fresh()->status)->toBe(NewsletterStatus::Sent);
});

it('cannot send a letter when nobody is subscribed', function () {
    livewire(ViewNewsletter::class, ['record' => Newsletter::factory()->create()->getRouteKey()])
        ->assertActionDisabled('send');
});

it('sends a preview to one address only', function () {
    Mail::fake();
    Contact::factory()->create();
    $newsletter = Newsletter::factory()->create();

    livewire(ViewNewsletter::class, ['record' => $newsletter->getRouteKey()])
        ->callAction('preview', data: ['email' => 'redaction@exemple.be'])
        ->assertHasNoFormErrors();

    Mail::assertSent(NewsletterMail::class, fn (NewsletterMail $mail): bool => $mail->hasTo('redaction@exemple.be') && $mail->contact === null);
    Mail::assertSentCount(1);
    expect($newsletter->fresh()->status)->toBe(NewsletterStatus::Draft)
        ->and($newsletter->recipients()->count())->toBe(0);
});

it('no longer lets a sent letter be edited, but lets it be duplicated as a draft', function () {
    $newsletter = Newsletter::factory()->sent()->create(['subject' => 'La semaine du 23 décembre', 'total_count' => 5, 'sent_count' => 5, 'programme_week' => '2026-12-23']);

    get(NewsletterResource::getUrl('edit', ['record' => $newsletter]))->assertForbidden();

    livewire(ViewNewsletter::class, ['record' => $newsletter->getRouteKey()])
        ->assertActionHidden('send')
        ->callAction('replicate');

    expect(Newsletter::query()->whereKeyNot($newsletter->getKey())->sole())
        ->subject->toBe('La semaine du 23 décembre')
        ->status->toBe(NewsletterStatus::Draft)
        ->total_count->toBe(0)
        ->sent_at->toBeNull()
        ->programme_week->toBeNull();
});

it('offers the programme of this week and the next three', function () {
    travelTo(CarbonImmutable::parse('2026-12-28 10:00'));

    expect(NewsletterForm::weekOptions())->toBe([
        '2026-12-23' => 'Du mercredi 23 au mardi 29 décembre',
        '2026-12-30' => 'Du mercredi 30 décembre au mardi 5 janvier',
        '2027-01-06' => 'Du mercredi 6 au mardi 12 janvier',
        '2027-01-13' => 'Du mercredi 13 au mardi 19 janvier',
    ]);
});

it('saves the chosen week, and keeps offering it once it is past', function () {
    travelTo(CarbonImmutable::parse('2026-12-28 10:00'));
    $newsletter = Newsletter::factory()->create(['programme_week' => '2026-12-02']);

    livewire(EditNewsletter::class, ['record' => $newsletter->getRouteKey()])
        ->assertSchemaStateSet(['programme_week' => '2026-12-02'])
        ->call('save')
        ->assertHasNoFormErrors()
        ->fillForm(['programme_week' => '2026-12-30'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($newsletter->fresh()->programme_week->toDateString())->toBe('2026-12-30');

    livewire(EditNewsletter::class, ['record' => $newsletter->getRouteKey()])
        ->fillForm(['programme_week' => '2027-03-03'])
        ->call('save')
        ->assertHasFormErrors(['programme_week' => 'in']);
});
