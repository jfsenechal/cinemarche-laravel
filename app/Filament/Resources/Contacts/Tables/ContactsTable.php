<?php

declare(strict_types=1);

namespace App\Filament\Resources\Contacts\Tables;

use App\Enums\ContactStatus;
use App\Models\Contact;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class ContactsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->defaultPaginationPageOption(50)
            ->columns([
                TextColumn::make('email')
                    ->label('Adresse e-mail')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('last_name')
                    ->label('Nom')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('first_name')
                    ->label('Prénom')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->label('Statut')
                    ->state(fn (Contact $record): ContactStatus => $record->status())
                    ->badge(),
                TextColumn::make('created_at')
                    ->label('Inscrit le')
                    ->dateTime('d/m/Y')
                    ->sortable(),
                TextColumn::make('unsubscribed_at')
                    ->label('Désinscrit le')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Statut')
                    ->options(ContactStatus::class)
                    ->query(self::filterByStatus(...)),
            ])
            ->recordActions([
                Action::make('unsubscribe')
                    ->label('Désinscrire')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalDescription('Le contact ne recevra plus la lettre d’info. Il pourra se réinscrire depuis le site.')
                    ->visible(fn (Contact $record): bool => $record->unsubscribed_at === null)
                    ->action(fn (Contact $record) => $record->unsubscribe()),
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    /**
     * @param  Builder<Contact>  $query
     * @param  array{value?: ?string}  $data
     * @return Builder<Contact>
     */
    private static function filterByStatus(Builder $query, array $data): Builder
    {
        return filled($data['value'] ?? null)
            ? $query->withStatus(ContactStatus::from($data['value']))
            : $query;
    }
}
