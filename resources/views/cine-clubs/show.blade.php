<x-layouts.site
    :title="$cineClub->title.' — Cinémarche asbl'"
    :description="filled($cineClub->excerpt) ? $cineClub->excerpt : null"
    :skip-to="['href' => '#cine-club', 'label' => 'Aller au ciné-club']"
>
    <article id="cine-club" aria-labelledby="article-titre" class="scroll-mt-20">
        <x-article-header
            :article="$cineClub"
            kicker="Nos rendez-vous"
            :back-href="route('home').'#rendez-vous'"
            back-label="Nos rendez-vous"
        />

        <section aria-labelledby="seances-titre" class="border-t border-zinc-950/10 py-16 sm:py-24">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <h2 id="seances-titre" class="font-display text-3xl font-semibold text-zinc-900 sm:text-4xl">Les prochaines séances</h2>
                @if ($screenings->isEmpty())
                    <p class="mt-6 max-w-[60ch] border-y border-zinc-950/10 py-5 text-base text-pretty text-zinc-800">
                        Pas de séance annoncée pour le moment. Les dates paraissent dans
                        <a href="{{ route('home') }}#semaine" class="font-medium text-brand-800 underline underline-offset-4 hover:text-brand-900">la programmation de la semaine</a>
                        et dans notre lettre d'info.
                    </p>
                @else
                    <ul role="list" data-reveal class="mt-8 grid max-w-4xl">
                        @foreach ($screenings as $screening)
                            <li class="ligne-entree grid grid-cols-[auto_minmax(0,1fr)] items-baseline gap-x-4 gap-y-1 border-t border-zinc-950/10 py-4 last:border-b sm:grid-cols-[14rem_5rem_minmax(0,1fr)] sm:gap-x-6">
                                <p class="font-display text-xl font-medium text-zinc-900">
                                    {{ ucfirst($screening->starts_at->translatedFormat('l j F')) }}
                                </p>
                                <p class="font-display text-xl font-medium text-rouge-600 tabular-nums">
                                    <time datetime="{{ $screening->starts_at->toIso8601String() }}">{{ $screening->starts_at->format('H\hi') }}</time>
                                </p>
                                <div class="col-span-2 flex flex-wrap items-baseline gap-x-3 gap-y-1 sm:col-span-1">
                                    <a href="{{ route('films.show', $screening->film) }}" class="text-base font-medium text-zinc-900 underline decoration-zinc-950/20 underline-offset-4 hover:decoration-current">{{ $screening->film->display_title }}</a>
                                    <p class="text-base text-zinc-600">{{ $screening->venue->name }}</p>
                                    @if (filled($screening->label))
                                        <p class="rounded-full bg-rouge-100 px-2 py-1 text-sm font-medium text-rouge-700">{{ $screening->label }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>

        @if ($films->isNotEmpty())
            <section aria-labelledby="films-titre" class="border-t border-zinc-950/10 py-16 sm:py-24">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <h2 id="films-titre" class="font-display text-3xl font-semibold text-zinc-900 sm:text-4xl">Les films au programme</h2>
                    <ul role="list" data-reveal class="mt-12 grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($films as $film)
                            <x-film-card :film="$film" />
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        @if (filled($cineClub->description) || filled($cineClub->medias))
            <section aria-labelledby="propos-titre" class="border-t border-zinc-950/10 py-16 sm:py-24">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <h2 id="propos-titre" class="font-display text-3xl font-semibold text-zinc-900 sm:text-4xl">À propos de {{ $cineClub->title }}</h2>
                    @if (filled($cineClub->description))
                        <x-rich-text :content="$cineClub->description" class="mt-6 max-w-[65ch]" />
                    @endif

                    <x-article-medias :medias="$cineClub->medias" />
                </div>
            </section>
        @endif
    </article>
</x-layouts.site>
