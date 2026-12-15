<?php

declare(strict_types=1);

namespace App\Filament\Resources\Categories;

use App\Filament\Forms\ContentFields;
use App\Filament\Resources\Categories\Pages\ManageCategories;
use App\Models\Category;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

final class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static ?string $modelLabel = 'catégorie';

    protected static ?string $pluralModelLabel = 'catégories';

    protected static ?string $navigationLabel = 'Catégories';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|UnitEnum|null $navigationGroup = 'Site';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolder;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                ContentFields::title('name', 'Nom'),
                // Le site retrouve ses rubriques par leur slug : celui des rubriques d'origine est figé.
                ContentFields::slug()
                    ->disabled(fn (?Category $record): bool => $record?->isBuiltIn() ?? false),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Nom')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('articles_count')
                    ->label('Articles')
                    ->counts('articles')
                    ->sortable(),
                TextColumn::make('films_count')
                    ->label('Films')
                    ->counts('films')
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                // Clé étrangère « restrict » : une catégorie utilisée ne se supprime pas.
                DeleteAction::make()
                    ->hidden(fn (Category $record): bool => $record->isBuiltIn()
                        || $record->articles()->exists()
                        || $record->films()->exists()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCategories::route('/'),
        ];
    }
}
