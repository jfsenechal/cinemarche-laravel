<?php

declare(strict_types=1);

namespace App\Filament\Resources\Newsletters\Schemas;

use App\Models\Newsletter;
use App\Services\CinemaWeekService;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

final class NewsletterInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Envoi')
                    ->columns(4)
                    ->components([
                        TextEntry::make('status')
                            ->label('Statut')
                            ->badge(),
                        TextEntry::make('sent_count')
                            ->label('Envoyées')
                            ->state(fn (Newsletter $record): string => $record->total_count > 0
                                ? "{$record->sent_count} sur {$record->total_count}"
                                : '—'),
                        TextEntry::make('sent_at')
                            ->label('Envoi commencé le')
                            ->dateTime('d/m/Y à H:i')
                            ->placeholder('—'),
                        TextEntry::make('updated_at')
                            ->label('Modifiée le')
                            ->dateTime('d/m/Y à H:i'),
                    ]),
                Section::make(fn (Newsletter $record): string => $record->subject)
                    ->components([
                        TextEntry::make('body')
                            ->hiddenLabel()
                            ->formatStateUsing(fn (string $state): string => RichContentRenderer::make($state)->toHtml())
                            ->html()
                            ->prose(),
                        TextEntry::make('programme_week')
                            ->label('Programme ajouté sous le texte')
                            ->formatStateUsing(fn (Newsletter $record): string => 'La semaine '.CinemaWeekService::period($record->programme_week, $record->programme_week->addDays(6)))
                            ->helperText('Il est lu au moment de l’envoi. L’aperçu montre la lettre complète.')
                            ->placeholder('Pas de programme'),
                    ]),
            ]);
    }
}
