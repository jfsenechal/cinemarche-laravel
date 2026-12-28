<x-message-page title="Se désinscrire">
    <p>Vous êtes sur le point de désinscrire l’adresse <strong class="font-semibold">{{ $contact->email }}</strong> de notre lettre d’info.</p>
    <p>Vous ne recevrez plus de messages de notre part. Confirmez-vous&nbsp;?</p>
    <form method="POST" action="{{ $confirmUrl }}">
        @csrf
        <button type="submit" class="rounded-lg bg-brand-600 px-4 py-3 text-base font-medium text-white hover:bg-brand-700">
            Confirmer la désinscription
        </button>
    </form>
</x-message-page>
