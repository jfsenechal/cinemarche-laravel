<x-layouts.site
    title="Archive — Cinémarche asbl"
    description="Les films projetés par Cinémarche à Marche-en-Famenne, du plus récent au plus ancien."
    :skip-to="['href' => '#archive', 'label' => 'Aller à l’archive']"
>
    <section id="archive" aria-labelledby="archive-titre" class="scroll-mt-20 pt-12 pb-16 sm:pt-16 sm:pb-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="font-display text-lg font-medium text-rouge-600 sm:text-base">Archive</p>
            <h1 id="archive-titre" class="mt-2 max-w-[35ch] font-display text-4xl font-semibold text-balance text-zinc-900 sm:text-5xl">
                Les films que nous avons projetés
            </h1>
            <p class="mt-4 max-w-[56ch] text-lg text-pretty text-zinc-600">
                Du plus récent au plus ancien, avec la date de leur dernière séance.
            </p>

            @if ($films->isEmpty())
                <p class="mt-10 max-w-[56ch] border-y border-zinc-950/10 py-6 text-base text-pretty text-zinc-800">
                    Aucun film dans l’archive pour l’instant. Les films y arrivent après leur dernière séance.
                </p>
            @else
                @foreach ($films->getCollection()->groupBy(fn ($film) => $film->last_screening_at->year) as $year => $filmsOfYear)
                    <section aria-labelledby="annee-{{ $year }}" class="mt-12 border-t border-zinc-950/10 pt-10 sm:mt-16">
                        <h2 id="annee-{{ $year }}" class="font-display text-3xl font-semibold text-zinc-900 tabular-nums">{{ $year }}</h2>
                        <ul role="list" class="mt-8 grid grid-cols-2 gap-x-6 gap-y-10 sm:grid-cols-3 lg:grid-cols-4">
                            @foreach ($filmsOfYear as $film)
                                <li class="group relative flex flex-col">
                                    @if ($film->cover_url)
                                        {{-- alt vide voulu : le titre suit, et la carte entière est un lien --}}
                                        <img src="{{ $film->cover_url }}" alt="" class="aspect-31/42 w-full rounded-2xl object-cover ring-1 ring-zinc-950/10" loading="lazy" decoding="async" />
                                    @endif
                                    <h3 @class(['font-display text-xl font-medium text-zinc-900', 'mt-4' => $film->cover_url])>
                                        <a href="{{ route('films.show', $film) }}" class="after:absolute after:inset-0 after:rounded-2xl group-hover:underline group-hover:underline-offset-4">{{ $film->display_title }}</a>
                                    </h3>
                                    @if ($film->directors->isNotEmpty())
                                        <p class="mt-1 text-base text-zinc-600">{{ $film->directors->pluck('name')->implode(', ') }}</p>
                                    @endif
                                    <p class="mt-2 text-base text-zinc-800">
                                        <time datetime="{{ $film->last_screening_at->toDateString() }}">{{ $film->last_screening_at->translatedFormat('j F') }}</time>
                                        @if ($film->cineClub)
                                            <span class="text-zinc-600">· {{ $film->cineClub->title }}</span>
                                        @endif
                                    </p>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach

                @if ($films->hasPages())
                    <nav aria-label="Pages de l’archive" class="mt-16 flex flex-wrap items-center justify-between gap-4 border-t border-zinc-950/10 pt-8">
                        @if ($films->onFirstPage())
                            <span></span>
                        @else
                            <a href="{{ $films->previousPageUrl() }}" rel="prev" class="rounded-lg px-4 py-3 text-base font-medium text-brand-800 ring-1 ring-zinc-950/10 hover:bg-brand-50">
                                <span aria-hidden="true">←</span> Plus récents
                            </a>
                        @endif
                        <p class="text-base text-zinc-600">Page {{ $films->currentPage() }} sur {{ $films->lastPage() }}</p>
                        @if ($films->hasMorePages())
                            <a href="{{ $films->nextPageUrl() }}" rel="next" class="rounded-lg px-4 py-3 text-base font-medium text-brand-800 ring-1 ring-zinc-950/10 hover:bg-brand-50">
                                Plus anciens <span aria-hidden="true">→</span>
                            </a>
                        @else
                            <span></span>
                        @endif
                    </nav>
                @endif
            @endif
        </div>
    </section>
</x-layouts.site>
