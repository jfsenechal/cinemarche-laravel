<?php

declare(strict_types=1);

use App\Models\Screening;
use App\Services\CinemaWeekService;
use Carbon\CarbonImmutable;

it('labels the cinema week in French', function (string $day, string $expected) {
    [$start, $end] = Screening::cinemaWeekBounds(CarbonImmutable::parse($day));

    expect(CinemaWeekService::period($start, $end))->toBe($expected);
})->with([
    'within one month' => ['2026-08-08', 'du mercredi 5 au mardi 11 août'],
    'across two months' => ['2026-12-31', 'du mercredi 30 décembre au mardi 5 janvier'],
    'starting on the first' => ['2026-04-03', 'du mercredi 1er au mardi 7 avril'],
]);
