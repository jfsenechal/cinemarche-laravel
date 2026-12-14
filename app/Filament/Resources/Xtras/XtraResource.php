<?php

declare(strict_types=1);

namespace App\Filament\Resources\Xtras;

use App\Filament\Resources\Xtras\Pages\CreateXtra;
use App\Filament\Resources\Xtras\Pages\EditXtra;
use App\Filament\Resources\Xtras\Pages\ListXtras;
use App\Filament\Resources\Xtras\Schemas\XtraForm;
use App\Filament\Resources\Xtras\Tables\XtrasTable;
use App\Models\Xtra;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

final class XtraResource extends Resource
{
    protected static ?string $model = Xtra::class;

    protected static ?string $modelLabel = 'Xtra';

    protected static ?string $pluralModelLabel = 'Xtras';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|UnitEnum|null $navigationGroup = 'Site';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return XtraForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return XtrasTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListXtras::route('/'),
            'create' => CreateXtra::route('/create'),
            'edit' => EditXtra::route('/{record}/edit'),
        ];
    }
}
