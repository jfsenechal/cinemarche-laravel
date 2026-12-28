<?php

declare(strict_types=1);

use App\Enums\NewsletterStatus;
use App\Enums\RecipientStatus;
use App\Jobs\SendNewsletterJob;
use App\Mail\NewsletterMail;
use App\Models\Contact;
use App\Models\Newsletter;
use App\Models\NewsletterRecipient;
use App\Services\NewsletterSendingService;
use Illuminate\Bus\PendingBatch;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;

it('sends the letter to subscribed contacts only', function () {
    Mail::fake();
    $subscribers = Contact::factory()->count(2)->create();
    Contact::factory()->pending()->create();
    Contact::factory()->unsubscribed()->create();
    $newsletter = Newsletter::factory()->create();

    $queued = app(NewsletterSendingService::class)->send($newsletter);

    expect($queued)->toBe(2);
    Mail::assertSentCount(2);
    foreach ($subscribers as $subscriber) {
        Mail::assertSent(NewsletterMail::class, fn (NewsletterMail $mail): bool => $mail->hasTo($subscriber->email) && $mail->contact->is($subscriber));
    }
    expect($newsletter->fresh())
        ->status->toBe(NewsletterStatus::Sent)
        ->sent_count->toBe(2)
        ->total_count->toBe(2)
        ->sent_at->not->toBeNull();
});

it('spreads the emails over the configured window', function () {
    Bus::fake();
    config(['newsletter.throttle' => ['per_window' => 2, 'window_minutes' => 1]]);
    Contact::factory()->count(3)->create();

    app(NewsletterSendingService::class)->send(Newsletter::factory()->create());

    Bus::assertBatched(fn (PendingBatch $batch): bool => $batch->jobs
        ->map(fn (SendNewsletterJob $job): int => (int) round(now()->diffInSeconds($job->delay)))
        ->all() === [0, 30, 60]);
});

it('does not send a letter twice', function () {
    Bus::fake();
    Contact::factory()->create();

    $queued = app(NewsletterSendingService::class)->send(Newsletter::factory()->sent()->create());

    expect($queued)->toBe(0);
    Bus::assertNothingBatched();
});

it('leaves a letter in draft when nobody is subscribed', function () {
    Bus::fake();
    $newsletter = Newsletter::factory()->create();

    expect(app(NewsletterSendingService::class)->send($newsletter))->toBe(0)
        ->and($newsletter->fresh()->status)->toBe(NewsletterStatus::Draft);
    Bus::assertNothingBatched();
});

it('resends an incomplete letter to the failed recipients only', function () {
    Bus::fake();
    $newsletter = Newsletter::factory()->create(['status' => NewsletterStatus::Failed]);
    NewsletterRecipient::factory()->for($newsletter)->create(['status' => RecipientStatus::Sent]);
    $failed = NewsletterRecipient::factory()->for($newsletter)->create(['status' => RecipientStatus::Failed, 'error' => 'Connexion refusée']);
    Contact::factory()->create(); // abonné après le premier envoi : il ne reçoit pas cette lettre-ci

    $queued = app(NewsletterSendingService::class)->send($newsletter);

    expect($queued)->toBe(1)
        ->and($failed->fresh())->status->toBe(RecipientStatus::Pending)->error->toBeNull();
    Bus::assertBatched(fn (PendingBatch $batch): bool => $batch->jobs->count() === 1 && $batch->jobs->first()->recipient->is($failed));
});

it('skips a recipient who unsubscribed after the sending started', function () {
    Mail::fake();
    $recipient = NewsletterRecipient::factory()->create(['contact_id' => Contact::factory()->unsubscribed()]);

    (new SendNewsletterJob($recipient))->handle();

    Mail::assertNothingSent();
    expect($recipient->fresh()->status)->toBe(RecipientStatus::Skipped);
});

it('records a failed delivery and marks the letter incomplete', function () {
    $recipient = NewsletterRecipient::factory()->create();
    Mail::shouldReceive('to')->andThrow(new TransportException('Connexion au serveur SMTP refusée'));

    expect(fn () => (new SendNewsletterJob($recipient))->handle())->toThrow(TransportException::class);

    expect($recipient->fresh())
        ->status->toBe(RecipientStatus::Failed)
        ->error->toBe('Connexion au serveur SMTP refusée');

    NewsletterSendingService::finish($recipient->newsletter_id);
    expect($recipient->newsletter->fresh()->status)->toBe(NewsletterStatus::Failed);
});
