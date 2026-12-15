<?php

declare(strict_types=1);

namespace App\Filament\Forms;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Str;

/**
 * Champs partagés par les contenus du site (films, articles, catégories).
 */
final class ContentFields
{
    /**
     * Titre qui remplit le slug à la création uniquement : en édition, changer le titre
     * ne casse pas les adresses déjà publiées.
     */
    public static function title(string $name = 'title', string $label = 'Titre'): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->required()
            ->maxLength(255)
            ->live(onBlur: true)
            ->afterStateUpdated(function (Set $set, ?string $state, string $operation): void {
                if ($operation === 'create') {
                    $set('slug', Str::slug((string) $state));
                }
            });
    }

    public static function slug(): TextInput
    {
        return TextInput::make('slug')
            ->label('Adresse (slug)')
            ->required()
            ->maxLength(255)
            ->alphaDash()
            ->unique(ignoreRecord: true)
            ->helperText('Partie de l’adresse de la page. Remplie depuis le titre, modifiable.');
    }

    public static function category(): Select
    {
        return Select::make('category_id')
            ->label('Catégorie')
            ->relationship('category', 'name')
            ->searchable()
            ->preload()
            ->placeholder('Aucune')
            ->helperText('Rubrique du site où le contenu apparaît.');
    }

    public static function excerpt(): Textarea
    {
        return Textarea::make('excerpt')
            ->label('Extrait')
            ->rows(3)
            ->maxLength(500)
            ->helperText('Une ou deux phrases, reprises dans les listes et les cartes.')
            ->columnSpanFull();
    }

    public static function description(string $directory): RichEditor
    {
        return RichEditor::make('description')
            ->label('Description')
            ->fileAttachmentsDisk('public')
            ->fileAttachmentsDirectory($directory.'/contenu')
            ->columnSpanFull();
    }

    public static function cover(string $directory, string $label = 'Image de couverture'): FileUpload
    {
        return FileUpload::make('cover')
            ->label($label)
            ->image()
            ->imageEditor()
            ->disk('public')
            ->directory($directory)
            ->maxSize(5120);
    }

    public static function coverAlt(): TextInput
    {
        return TextInput::make('cover_alt')
            ->label('Texte alternatif de l’image')
            ->requiredWith('cover')
            ->maxLength(255)
            ->helperText('Décrivez l’image pour les personnes qui ne la voient pas.');
    }
}
