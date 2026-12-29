<?php

declare(strict_types=1);

namespace App\Filament\Resources\Films\Pages;

use App\Filament\Actions\BackToListAction;
use App\Filament\Actions\ViewOnSiteAction;
use App\Filament\Resources\Films\FilmResource;
use App\Models\Film;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

final class ViewFilm extends ViewRecord
{
    protected static string $resource = FilmResource::class;

    public function getTitle(): string|Htmlable
    {
        return $this->record->title;
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewOnSiteAction::make(fn (Film $record): string => route('films.show', $record)),
            BackToListAction::make(FilmResource::class),
            EditAction::make(),
            DeleteAction::make(),
        ];
    }
}
