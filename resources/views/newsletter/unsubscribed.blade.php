<x-message-page title="Désinscription confirmée">
    <p>L’adresse <strong class="font-semibold">{{ $contact->email }}</strong> a bien été désinscrite. Vous ne recevrez plus notre lettre d’info.</p>
    <p class="text-base text-zinc-600">Vous changez d’avis&nbsp;? Réinscrivez-vous quand vous voulez, en bas de la <a href="{{ route('home') }}#lettre" class="font-medium text-brand-800 underline underline-offset-4 hover:text-brand-900">page d’accueil</a>.</p>
</x-message-page>
