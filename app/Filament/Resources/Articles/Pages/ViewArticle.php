<?php

declare(strict_types=1);

namespace App\Filament\Resources\Articles\Pages;

use App\Filament\Actions\BackToListAction;
use App\Filament\Actions\ViewOnSiteAction;
use App\Filament\Resources\Articles\ArticleResource;
use App\Models\Article;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

final class ViewArticle extends ViewRecord
{
    protected static string $resource = ArticleResource::class;

    public function getTitle(): string|Htmlable
    {
        return $this->record->title;
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewOnSiteAction::make(fn (Article $record): ?string => $record->publicUrl()),
            BackToListAction::make(ArticleResource::class),
            EditAction::make(),
            DeleteAction::make(),
        ];
    }
}
