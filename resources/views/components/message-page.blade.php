@props(['title', 'kicker' => 'Lettre d’info'])

{{-- Page courte d'un seul message (confirmation, lien expiré…), sur fond clair --}}
<x-layouts.site :title="$title.' — Cinémarche asbl'">
    <section aria-labelledby="message-titre" class="py-16 sm:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-[60ch]">
                <p class="font-display text-lg font-medium text-rouge-600 sm:text-base">{{ $kicker }}</p>
                <h1 id="message-titre" class="mt-2 font-display text-4xl font-semibold text-balance text-zinc-900 sm:text-5xl">{{ $title }}</h1>
                <div class="mt-6 grid gap-y-4 text-lg text-pretty text-zinc-800">
                    {{ $slot }}
                </div>
                <p class="mt-10">
                    <a href="{{ route('home') }}" class="text-base font-medium text-brand-800 hover:text-brand-900"><span aria-hidden="true">←</span> Retour à l’accueil</a>
                </p>
            </div>
        </div>
    </section>
</x-layouts.site>
