<?php

declare(strict_types=1);

namespace App\Filament\Resources\Newsletters\Tables;

use App\Enums\NewsletterStatus;
use App\Models\Newsletter;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class NewslettersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            // Suit la progression d'un envoi en cours.
            ->poll('10s')
            ->columns([
                TextColumn::make('subject')
                    ->label('Sujet')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('status')
                    ->label('Statut')
                    ->badge(),
                TextColumn::make('sent_count')
                    ->label('Envoyées')
                    ->state(fn (Newsletter $record): string => $record->total_count > 0
                        ? "{$record->sent_count} / {$record->total_count}"
                        : '—'),
                TextColumn::make('sent_at')
                    ->label('Envoyée le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label('Créée le')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Statut')
                    ->options(NewsletterStatus::class),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
