<?php

declare(strict_types=1);

namespace App\Filament\Resources\Articles\Schemas;

use App\Filament\Forms\ContentFields;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

final class ArticleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Contenu')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        ContentFields::title(),
                        ContentFields::category(),
                        ContentFields::excerpt(),
                        ContentFields::description('articles'),
                    ]),
                Section::make('Images et documents')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        ContentFields::cover('articles/couvertures'),
                        ContentFields::coverAlt(),
                        ContentFields::gallery('medias', 'Photos et documents', 'articles/medias', withDocuments: true),
                    ]),
            ]);
    }
}
