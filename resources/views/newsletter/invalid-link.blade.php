<x-message-page title="Ce lien n’est plus valable">
    <p>Le lien que vous avez suivi a expiré ou n’est pas complet. Les liens de confirmation restent valables {{ \App\Models\Contact::CONFIRMATION_DAYS }} jours.</p>
    <p>Recommencez depuis le formulaire en bas de la <a href="{{ route('home') }}#lettre" class="font-medium text-brand-800 underline underline-offset-4 hover:text-brand-900">page d’accueil</a> : nous vous enverrons un nouveau lien. Ou écrivez-nous à <a href="mailto:info@cinemarche.be" class="font-medium text-brand-800 underline underline-offset-4 hover:text-brand-900">info@cinemarche.be</a>.</p>
</x-message-page>
