<?php

declare(strict_types=1);

use App\Filament\Resources\Screenings\Pages\CreateScreening;
use App\Filament\Resources\Screenings\Pages\ListScreenings;
use App\Models\Film;
use App\Models\Screening;
use App\Models\Venue;
use Filament\Actions\Testing\TestAction;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\travelTo;
use function Pest\Livewire\livewire;

it('creates a screening', function () {
    $film = Film::factory()->create();
    $venue = Venue::factory()->create();

    livewire(CreateScreening::class)
        ->fillForm([
            'film_id' => $film->id,
            'venue_id' => $venue->id,
            'starts_at' => '2026-08-05 14:00:00',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas('screenings', ['film_id' => $film->id, 'venue_id' => $venue->id]);
});

it('validates the screening form', function (string $field) {
    livewire(CreateScreening::class)
        ->fillForm([
            'film_id' => Film::factory()->create()->id,
            'venue_id' => Venue::factory()->create()->id,
            'starts_at' => '2026-08-05 14:00:00',
            $field => null,
        ])
        ->call('create')
        ->assertHasFormErrors([$field => 'required']);
})->with(['film_id', 'venue_id', 'starts_at']);

it('filters a cinema week from Wednesday to Tuesday', function () {
    travelTo('2026-08-01 10:00:00');

    $tuesdayBefore = Screening::factory()->create(['starts_at' => '2026-08-04 23:00:00']);
    $wednesdayStart = Screening::factory()->create(['starts_at' => '2026-08-05 00:00:00']);
    $tuesdayEnd = Screening::factory()->create(['starts_at' => '2026-08-11 20:00:00']);
    $nextWednesday = Screening::factory()->create(['starts_at' => '2026-08-12 00:00:00']);

    livewire(ListScreenings::class)
        ->loadTable()
        ->filterTable('week', ['day' => '2026-08-08'])
        ->assertCanSeeTableRecords([$wednesdayStart, $tuesdayEnd])
        ->assertCanNotSeeTableRecords([$tuesdayBefore, $nextWednesday]);
});

it('treats a Wednesday as the first day of its own week', function () {
    [$start, $end] = Screening::cinemaWeekBounds(new DateTimeImmutable('2026-08-12 15:00:00'));

    expect($start->toDateTimeString())->toBe('2026-08-12 00:00:00')
        ->and($end->toDateTimeString())->toBe('2026-08-18 23:59:59');
});

it('hides past screenings by default', function () {
    travelTo('2026-08-10 12:00:00');

    $yesterday = Screening::factory()->create(['starts_at' => '2026-08-09 20:00:00']);
    $earlierToday = Screening::factory()->create(['starts_at' => '2026-08-10 10:00:00']);
    $tomorrow = Screening::factory()->create(['starts_at' => '2026-08-11 20:00:00']);

    livewire(ListScreenings::class)
        ->loadTable()
        ->assertCanSeeTableRecords([$earlierToday, $tomorrow])
        ->assertCanNotSeeTableRecords([$yesterday])
        ->filterTable('upcoming', false)
        ->assertCanSeeTableRecords([$yesterday, $earlierToday, $tomorrow]);
});

it('duplicates a screening at a new date', function () {
    travelTo('2026-08-01 10:00:00');
    $screening = Screening::factory()->create(['starts_at' => '2026-08-05 20:00:00', 'label' => 'Rencontre']);

    livewire(ListScreenings::class)
        ->loadTable()
        ->callAction(TestAction::make('replicate')->table($screening), data: [
            'starts_at' => '2026-08-07 17:30:00',
        ])
        ->assertHasNoFormErrors();

    expect(Screening::query()->count())->toBe(2);
    assertDatabaseHas('screenings', [
        'film_id' => $screening->film_id,
        'venue_id' => $screening->venue_id,
        'label' => 'Rencontre',
        'starts_at' => '2026-08-07 17:30:00',
    ]);
});
