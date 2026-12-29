<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Contact;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Reprend les abonnés de la lettre d'info de l'ancien site WordPress (extension Knews,
 * connexion `legacy`). Seuls les abonnés confirmés sont repris, confirmés à leur date
 * d'inscription ; une adresse déjà connue n'est pas modifiée, la commande est donc relançable.
 */
#[Signature('newsletter:import-legacy {--dry-run : Compter sans rien enregistrer}')]
#[Description("Importe les abonnés de la lettre d'info de l'ancien site (table c4589_knewsusers)")]
final class ImportLegacyContacts extends Command
{
    /** État Knews d'un abonné qui a confirmé son inscription. */
    private const string CONFIRMED_STATE = '2';

    /** Champs supplémentaires Knews : « name » (souvent le nom complet) et « surname ». */
    private const int NAME_FIELD = 1;

    private const int SURNAME_FIELD = 2;

    public function handle(): int
    {
        $legacy = DB::connection('legacy');
        $extraFields = $this->extraFieldsByUser($legacy);
        $isDryRun = (bool) $this->option('dry-run');

        $imported = 0;
        $alreadyKnown = 0;
        $skipped = 0;
        $seenEmails = [];

        foreach ($legacy->table('c4589_knewsusers')->orderBy('id')->cursor() as $user) {
            /** @var stdClass $user */
            $email = mb_strtolower(mb_trim((string) $user->email));

            if ((string) $user->state !== self::CONFIRMED_STATE || filter_var($email, FILTER_VALIDATE_EMAIL) === false || isset($seenEmails[$email])) {
                $skipped++;

                continue;
            }

            $seenEmails[$email] = true;

            if (Contact::query()->where('email', $email)->exists()) {
                $alreadyKnown++;

                continue;
            }

            if (! $isDryRun) {
                $joinedAt = Carbon::parse($user->joined);
                $contact = new Contact();
                $contact->forceFill([
                    'email' => $email,
                    'last_name' => $extraFields[(int) $user->id][self::NAME_FIELD] ?? null,
                    'first_name' => $extraFields[(int) $user->id][self::SURNAME_FIELD] ?? null,
                    'confirmed_at' => $joinedAt,
                    'created_at' => $joinedAt,
                ])->save();
            }

            $imported++;
        }

        $this->components->info(sprintf(
            '%d abonné(s) %s, %d déjà présent(s), %d écarté(s) (non confirmé, adresse invalide ou en double).',
            $imported,
            $isDryRun ? 'à importer' : 'importé(s)',
            $alreadyKnown,
            $skipped,
        ));

        return self::SUCCESS;
    }

    /**
     * @return array<int, array<int, string>> valeurs non vides, par abonné puis par champ
     */
    private function extraFieldsByUser(ConnectionInterface $legacy): array
    {
        $fields = [];

        foreach ($legacy->table('c4589_knewsusersextra')->whereIn('field_id', [self::NAME_FIELD, self::SURNAME_FIELD])->get() as $row) {
            $value = mb_trim((string) $row->value);

            if ($value !== '') {
                $fields[(int) $row->user_id][(int) $row->field_id] = $value;
            }
        }

        return $fields;
    }
}
