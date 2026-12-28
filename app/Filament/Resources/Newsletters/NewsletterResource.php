<?php

declare(strict_types=1);

namespace App\Filament\Resources\Newsletters;

use App\Enums\NewsletterStatus;
use App\Filament\Resources\Newsletters\Pages\CreateNewsletter;
use App\Filament\Resources\Newsletters\Pages\EditNewsletter;
use App\Filament\Resources\Newsletters\Pages\ListNewsletters;
use App\Filament\Resources\Newsletters\Pages\ViewNewsletter;
use App\Filament\Resources\Newsletters\RelationManagers\RecipientsRelationManager;
use App\Filament\Resources\Newsletters\Schemas\NewsletterForm;
use App\Filament\Resources\Newsletters\Schemas\NewsletterInfolist;
use App\Filament\Resources\Newsletters\Tables\NewslettersTable;
use App\Models\Newsletter;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

/**
 * Les lettres d'info : rédigées ici, essayées par un aperçu, puis envoyées à tous les abonnés.
 */
final class NewsletterResource extends Resource
{
    protected static ?string $model = Newsletter::class;

    protected static ?string $modelLabel = 'lettre';

    protected static ?string $pluralModelLabel = 'lettres';

    protected static ?string $navigationLabel = 'Envois';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|UnitEnum|null $navigationGroup = 'Lettre d’info';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'subject';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperAirplane;

    public static function form(Schema $schema): Schema
    {
        return NewsletterForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return NewsletterInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return NewslettersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            RecipientsRelationManager::class,
        ];
    }

    /**
     * Une lettre partie ne se modifie plus : ce qui a été envoyé doit rester lisible tel quel.
     */
    public static function canEdit(Model $record): bool
    {
        return $record instanceof Newsletter && $record->status === NewsletterStatus::Draft && parent::canEdit($record);
    }

    public static function canDelete(Model $record): bool
    {
        return $record instanceof Newsletter && $record->status !== NewsletterStatus::Sending && parent::canDelete($record);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNewsletters::route('/'),
            'create' => CreateNewsletter::route('/create'),
            'view' => ViewNewsletter::route('/{record}'),
            'edit' => EditNewsletter::route('/{record}/edit'),
        ];
    }
}
