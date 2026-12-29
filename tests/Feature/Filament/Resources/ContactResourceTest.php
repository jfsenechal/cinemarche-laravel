<?php

declare(strict_types=1);

use App\Enums\ContactStatus;
use App\Filament\Resources\Contacts\Pages\ManageContacts;
use App\Models\Contact;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;

use function Pest\Livewire\livewire;

it('filters contacts by status', function (ContactStatus $status) {
    $contacts = [
        ContactStatus::Subscribed->value => Contact::factory()->create(),
        ContactStatus::Pending->value => Contact::factory()->pending()->create(),
        ContactStatus::Unsubscribed->value => Contact::factory()->unsubscribed()->create(),
    ];

    livewire(ManageContacts::class)
        ->loadTable()
        ->filterTable('status', $status->value)
        ->assertCanSeeTableRecords([$contacts[$status->value]])
        ->assertCanNotSeeTableRecords(array_values(array_diff_key($contacts, [$status->value => true])));
})->with(ContactStatus::cases());

it('subscribes a contact added in the admin without a confirmation email', function () {
    livewire(ManageContacts::class)
        ->callAction(CreateAction::class, data: ['email' => 'Paul.Martin@Exemple.be', 'last_name' => 'Martin'])
        ->assertHasNoFormErrors();

    expect(Contact::query()->sole())
        ->email->toBe('paul.martin@exemple.be')
        ->isSubscribed()->toBeTrue();
});

it('rejects an address already in the list', function () {
    Contact::factory()->create(['email' => 'paul.martin@exemple.be']);

    livewire(ManageContacts::class)
        ->callAction(CreateAction::class, data: ['email' => 'paul.martin@exemple.be'])
        ->assertHasFormErrors(['email' => 'unique']);
});

it('unsubscribes a contact from the list', function () {
    $contact = Contact::factory()->create();

    livewire(ManageContacts::class)
        ->loadTable()
        ->callAction(TestAction::make('unsubscribe')->table($contact));

    expect($contact->fresh()->isSubscribed())->toBeFalse();
});

it('exports the contacts as a spreadsheet', function () {
    Contact::factory()->count(2)->create();

    livewire(ManageContacts::class)
        ->callAction('export')
        ->assertFileDownloaded('lettre-d-info-'.now()->format('Y-m-d').'.xlsx');
});

it('shows a contact with its status', function () {
    $contact = Contact::factory()->unsubscribed()->create();

    livewire(ManageContacts::class)
        ->loadTable()
        ->mountAction(TestAction::make('view')->table($contact))
        ->assertSchemaStateSet([
            'email' => $contact->email,
            'status' => ContactStatus::Unsubscribed,
        ], 'mountedActionSchema0');
});
