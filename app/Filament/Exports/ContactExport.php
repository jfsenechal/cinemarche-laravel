<?php

declare(strict_types=1);

namespace App\Filament\Exports;

use App\Models\Contact;
use Illuminate\Database\Eloquent\Builder;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export XLSX des contacts de la lettre d'info (repris du module Mailing list), pour les importer
 * dans l'outil qui envoie la lettre.
 */
final readonly class ContactExport
{
    /**
     * @param  Builder<Contact>  $query  En général la requête du tableau, filtres et recherche compris.
     */
    public function __construct(private Builder $query) {}

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ['Email', 'Nom', 'Prénom', 'Statut', 'Confirmé le', 'Désinscrit le'];
    }

    /**
     * @return list<?string>
     */
    public function map(Contact $contact): array
    {
        return [
            $contact->email,
            $contact->last_name,
            $contact->first_name,
            $contact->status()->getLabel(),
            $contact->confirmed_at?->format('d/m/Y H:i'),
            $contact->unsubscribed_at?->format('d/m/Y H:i'),
        ];
    }

    public function downloadXlsx(string $filename): StreamedResponse
    {
        return new StreamedResponse(function (): void {
            $writer = new Writer();
            $writer->openToFile('php://output');
            $writer->addRow(Row::fromValues($this->headings(), (new Style())->setFontBold()));

            // La clé primaire en dernier tri : les morceaux que parcourt lazy() restent stables.
            (clone $this->query)
                ->orderBy((new Contact())->getQualifiedKeyName())
                ->lazy()
                ->each(fn (Contact $contact) => $writer->addRow(Row::fromValues($this->map($contact))));

            $writer->close();
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
