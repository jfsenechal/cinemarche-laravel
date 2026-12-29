<section id="rendez-vous" data-reveal class="relative scroll-mt-20 overflow-hidden bg-nuit-950 pt-14 pb-16 sm:pt-20 sm:pb-24">
    <div class="projecteur pointer-events-none absolute -top-40 left-1/2 size-192 -translate-x-1/2 rounded-full bg-brand-500/20 blur-3xl" aria-hidden="true"></div>

    <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <img src="{{ asset('images/logo-cinemarche-blue.png') }}" alt="Cinémarche asbl" class="h-12 w-auto sm:h-16" width="960" height="310" loading="lazy" decoding="async" />
        <p class="mt-8 max-w-[56ch] font-display text-lg font-medium text-brand-300 sm:text-base">
            Cinéma d'art et d'essai à Marche-en-Famenne
        </p>
        <h2 class="mt-3 max-w-[24ch] font-display text-4xl font-semibold text-balance text-white sm:text-5xl lg:text-6xl">
            La salle de ciné culturelle à Marche, au CinéXtra
        </h2>
        <p class="mt-6 max-w-[48ch] text-lg text-pretty text-zinc-300 sm:text-xl">
            Films art et essai, ciné-clubs et événements.
        </p>

        <div class="mt-10 flex flex-wrap items-center gap-x-6 gap-y-4">
            <a href="#nos-cine-clubs" class="group text-base font-medium text-brand-200 hover:text-white">Nos rendez-vous <span aria-hidden="true" class="inline-block motion-safe:transition-transform motion-safe:duration-200 motion-safe:group-hover:translate-x-1">→</span></a>
        </div>
    </div>

    @if ($cineClubs->isNotEmpty())
        {{-- Montage « pellicule » : nos rendez-vous (les ciné-clubs) --}}
        <div id="nos-cine-clubs" class="relative mt-12 scroll-mt-24 sm:mt-16">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="grid gap-y-2 rounded-2xl bg-nuit-800 p-2 ring-1 ring-white/10 sm:gap-y-3 sm:p-3">
                    <div class="film-perfs h-2.5 [--perf-color:var(--color-zinc-300)] sm:h-3"></div>
                    <ul role="list" aria-label="Nos ciné-clubs" class="grid gap-2 sm:grid-cols-2 sm:gap-3 lg:grid-cols-3">
                        @foreach ($cineClubs as $cineClub)
                            <li class="salle-cadre">
                                <a href="{{ route('cine-clubs.show', $cineClub->slug) }}" class="group flex h-full flex-col overflow-hidden rounded-[min(1vw,10px)] bg-nuit-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-300">
                                    @if ($cineClub->cover_url)
                                        <span class="block overflow-hidden">
                                            <img src="{{ $cineClub->cover_url }}" alt="{{ $cineClub->cover_alt }}" class="aspect-3/2 w-full object-cover motion-safe:transition-transform motion-safe:duration-500 motion-safe:group-hover:scale-105" loading="lazy" decoding="async" />
                                        </span>
                                    @endif
                                    <span class="block px-4 pt-4 pb-5 sm:px-5">
                                        <span class="block font-display text-2xl font-medium text-white group-hover:underline group-hover:underline-offset-4">{{ $cineClub->title }}</span>
                                        @if (filled($cineClub->excerpt))
                                            <span class="mt-2 block text-base text-pretty text-zinc-300">{{ $cineClub->excerpt }}</span>
                                        @endif
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <div class="film-perfs h-2.5 [--perf-color:var(--color-zinc-300)] sm:h-3"></div>
                </div>
            </div>
        </div>
    @endif
</section>
