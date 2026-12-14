<?php

declare(strict_types=1);

namespace App\Filament\Resources\CineClubs\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

final class CineClubsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderable('position')
            ->defaultSort('position')
            ->columns([
                ImageColumn::make('cover')
                    ->label('Image')
                    ->disk('public')
                    ->imageHeight(48),
                TextColumn::make('name')
                    ->label('Nom')
                    ->searchable(),
                TextColumn::make('excerpt')
                    ->label('Extrait')
                    ->limit(80)
                    ->toggleable(),
                ToggleColumn::make('is_active')
                    ->label('Affiché'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
