<section id="prochains-rendez-vous" class="scroll-mt-20 border-t border-zinc-950/10 py-16 sm:py-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <p class="font-display text-lg font-medium text-rouge-600 sm:text-base">Nos prochains rendez-vous</p>
        <h2 class="mt-2 max-w-[35ch] font-display text-3xl font-semibold text-balance text-zinc-900 sm:text-4xl">
            Les films programmés par Cinémarche
        </h2>
        <p class="mt-4 max-w-[56ch] text-lg text-pretty text-zinc-600 sm:text-base">
            Documentaires, films d'auteur, animations et comédies, souvent accompagnés d'une
            rencontre ou d'une animation.
        </p>
    </div>

    <div class="mx-auto mt-12 max-w-7xl px-4 sm:px-6 lg:px-8">
        @if ($films->isEmpty())
            <p class="max-w-[56ch] border-y border-zinc-950/10 py-6 text-base text-pretty text-zinc-800">
                Nos prochains films seront annoncés ici dès que leurs dates seront fixées.
            </p>
        @else
            <ul role="list" data-reveal class="grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($films as $film)
                    <x-film-card :film="$film" />
                @endforeach
            </ul>
        @endif
    </div>
</section>
