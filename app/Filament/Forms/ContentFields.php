<?php

declare(strict_types=1);

namespace App\Filament\Forms;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/**
 * Champs partagés par les contenus du site (films, articles, catégories).
 */
final class ContentFields
{
    public static function title(string $name = 'title', string $label = 'Titre'): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->required()
            ->maxLength(255);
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

    /**
     * Photos (et, si $withDocuments, documents PDF) jointes à un contenu, chacune avec sa
     * description : le texte alternatif d'une photo, le titre du lien d'un document.
     * Enregistrées en JSON : une liste de {file, description}.
     */
    public static function gallery(string $name, string $label, string $directory, bool $withDocuments = false): Repeater
    {
        $file = FileUpload::make('file')
            ->label($withDocuments ? 'Photo ou document PDF' : 'Photo')
            ->required()
            ->disk('public')
            ->directory($directory)
            ->maxSize($withDocuments ? 10240 : 5120);

        $withDocuments
            ? $file->acceptedFileTypes(['image/*', 'application/pdf'])->downloadable()
            : $file->image();

        return Repeater::make($name)
            ->label($label)
            ->schema([
                $file,
                TextInput::make('description')
                    ->label('Description')
                    ->required()
                    ->maxLength(255)
                    ->helperText($withDocuments
                        ? 'Une photo : ce qu’elle montre, pour les personnes qui ne la voient pas. Un document : son titre, écrit sur le lien de téléchargement.'
                        : 'Ce que montre la photo, pour les personnes qui ne la voient pas.'),
            ])
            ->columns(2)
            ->defaultItems(0)
            ->maxItems(20)
            ->reorderableWithButtons()
            ->collapsible()
            ->itemLabel(fn (array $state): ?string => filled($state['description'] ?? null) ? $state['description'] : null)
            ->addActionLabel($withDocuments ? 'Ajouter une photo ou un document' : 'Ajouter une photo')
            ->columnSpanFull();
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
