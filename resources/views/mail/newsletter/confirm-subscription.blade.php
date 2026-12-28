<x-mail::message>
# Bienvenue à la lettre d’info

Bonjour,

Vous avez demandé à recevoir la lettre d’info de Cinémarche avec l’adresse **{{ $contact->email }}**.
Pour confirmer votre inscription, cliquez sur le bouton ci-dessous.

<x-mail::button :url="$url">
Confirmer mon inscription
</x-mail::button>

Ce lien reste valable {{ \App\Models\Contact::CONFIRMATION_DAYS }} jours. Si vous n’avez rien demandé, ignorez ce message : sans confirmation, nous ne vous écrirons pas.

À bientôt dans la salle,<br>
L’équipe de Cinémarche
</x-mail::message>
