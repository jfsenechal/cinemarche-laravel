<?php

declare(strict_types=1);

namespace App\Filament\Resources\Articles\Schemas;

use App\Filament\Forms\ContentFields;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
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
                        ContentFields::slug(),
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
                        FileUpload::make('medias')
                            ->label('Médias')
                            ->helperText('Photos ou documents PDF joints à l’article.')
                            ->multiple()
                            ->reorderable()
                            ->appendFiles()
                            ->downloadable()
                            ->disk('public')
                            ->directory('articles/medias')
                            ->acceptedFileTypes(['image/*', 'application/pdf'])
                            ->maxSize(10240)
                            ->maxFiles(20)
                            ->columnSpanFull(),
                    ]),
                Section::make('Publication')
                    ->columnSpanFull()
                    ->schema([
                        DateTimePicker::make('published_at')
                            ->label('Publié le')
                            ->seconds(false)
                            ->helperText('Laisser vide pour garder l’article en brouillon.'),
                    ]),
            ]);
    }
}
