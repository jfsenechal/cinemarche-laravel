<?php

declare(strict_types=1);

use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Filament\Resources\Films\Pages\EditFilm;
use App\Models\Article;
use App\Models\Film;
use Filament\Forms\Components\Repeater;
use Illuminate\Support\Facades\Storage;

use function Pest\Livewire\livewire;

beforeEach(function () {
    Storage::fake('public');
    $this->undoRepeaterFake = Repeater::fake();
});

afterEach(function () {
    ($this->undoRepeaterFake)();
});

it('asks for a description of every photo and document before saving', function (string $page, string $model, string $field, string $file) {
    Storage::disk('public')->put($file, 'contenu');
    $record = $model::factory()->create([$field => [['file' => $file, 'description' => null]]]);

    livewire($page, ['record' => $record->getRouteKey()])
        ->call('save')
        ->assertHasFormErrors(["{$field}.0.description" => 'required']);

    livewire($page, ['record' => $record->getRouteKey()])
        ->fillForm(["{$field}.0.description" => 'La salle pendant la rencontre'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($record->fresh()->{$field})->toBe([['file' => $file, 'description' => 'La salle pendant la rencontre']]);
})->with([
    'film photos' => [EditFilm::class, Film::class, 'photos', 'films/photos/01J8X.jpg'],
    'article documents' => [EditArticle::class, Article::class, 'medias', 'articles/medias/01J8X.pdf'],
]);
