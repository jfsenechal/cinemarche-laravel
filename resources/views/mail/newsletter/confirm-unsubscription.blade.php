<x-mail::message>
# Désinscription de la lettre d’info

Bonjour,

Vous avez demandé à ne plus recevoir la lettre d’info de Cinémarche à l’adresse **{{ $contact->email }}**.
Pour confirmer votre désinscription, cliquez sur le bouton ci-dessous.

<x-mail::button :url="$url">
Me désinscrire
</x-mail::button>

Si vous n’avez rien demandé, ignorez ce message : vous continuerez à recevoir la lettre.

L’équipe de Cinémarche
</x-mail::message>
