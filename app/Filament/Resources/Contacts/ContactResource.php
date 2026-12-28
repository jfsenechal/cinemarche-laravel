<?php

declare(strict_types=1);

namespace App\Filament\Resources\Contacts;

use App\Enums\ContactStatus;
use App\Filament\Resources\Contacts\Pages\ManageContacts;
use App\Models\Contact;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Les contacts de la lettre d'info : inscrits depuis le site (confirmés par e-mail) ou ajoutés ici.
 */
final class ContactResource extends Resource
{
    protected static ?string $model = Contact::class;

    protected static ?string $modelLabel = 'contact';

    protected static ?string $pluralModelLabel = 'contacts';

    protected static ?string $navigationLabel = 'Abonnés';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|UnitEnum|null $navigationGroup = 'Lettre d’info';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?string $recordTitleAttribute = 'email';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('email')
                    ->label('Adresse e-mail')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->dehydrateStateUsing(fn (string $state): string => mb_strtolower(mb_trim($state)))
                    ->columnSpanFull(),
                TextInput::make('last_name')
                    ->label('Nom')
                    ->maxLength(255),
                TextInput::make('first_name')
                    ->label('Prénom')
                    ->maxLength(255),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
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
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageContacts::route('/'),
        ];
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
