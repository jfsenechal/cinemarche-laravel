@php
    $kicker = $film->genres->pluck('name')->push($film->cineClub?->title)->filter()->implode(' · ');
    $credits = collect([
        $film->directors->pluck('name')->implode(', '),
        $film->production_year,
        $film->formatted_duration,
    ])->filter()->implode(' · ');

    $encounter = array_filter([
        $film->director_present
            ? 'En présence de '.($film->directors->isNotEmpty() ? $film->directors->pluck('name')->join(', ', ' et ') : 'la réalisatrice ou du réalisateur')
            : null,
        filled($film->guests) ? 'Avec '.$film->guests : null,
    ]);

    $details = array_filter([
        'Réalisation' => $film->directors->pluck('name')->implode(', '),
        'Interprétation' => $film->actors->pluck('name')->implode(', '),
        'Genre' => $film->genres->pluck('name')->implode(', '),
        'Origine' => implode(', ', $film->countries ?? []),
        'Année' => $film->production_year,
        'Durée' => $film->formatted_duration,
        'Âge conseillé' => $film->age_rating?->getLabel(),
    ], filled(...));
@endphp

<x-layouts.site
    :title="$film->display_title.' — Cinémarche asbl'"
    :description="filled($film->excerpt) ? $film->excerpt : null"
    :skip-to="['href' => '#film', 'label' => 'Aller au film']"
>
    <article id="film" aria-labelledby="film-titre" class="scroll-mt-20">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 pt-8 sm:px-6 sm:pt-12 lg:px-8">
            <a href="{{ route('home') }}#semaine" class="group text-base font-medium text-brand-800 hover:text-brand-900">
                <span aria-hidden="true" class="inline-block motion-safe:transition-transform motion-safe:duration-200 motion-safe:group-hover:-translate-x-1">←</span> Retour à la programmation
            </a>
            <x-admin-edit-link :href="\App\Filament\Resources\Films\FilmResource::getUrl('edit', ['record' => $film])" />
        </div>

        <div class="mx-auto mt-8 grid max-w-7xl gap-x-12 gap-y-10 px-4 pb-16 sm:px-6 sm:pb-24 lg:grid-cols-12 lg:px-8">
            @if ($film->cover_url)
                <div class="lg:col-span-4">
                    {{-- L'affiche entière, dans son format d'origine --}}
                    <img src="{{ $film->cover_url }}" alt="{{ $film->cover_alt }}" class="mise-au-point w-full max-w-60 rounded-2xl ring-1 ring-zinc-950/10 sm:max-w-xs lg:max-w-none" fetchpriority="high" />
                </div>
            @endif

            <div @class(['lg:col-span-8' => $film->cover_url, 'lg:col-span-12' => ! $film->cover_url])>
                @if ($kicker !== '')
                    <p class="font-display text-lg font-medium text-rouge-600 sm:text-base">{{ $kicker }}</p>
                @endif
                <h1 id="film-titre" class="mt-2 max-w-[30ch] font-display text-4xl font-semibold text-balance text-zinc-900 sm:text-5xl">{{ $film->display_title }}</h1>
                @if ($film->display_title !== $film->title)
                    <p class="mt-3 text-base text-zinc-600">Titre original&nbsp;: {{ $film->title }}</p>
                @endif
                @if ($credits !== '')
                    <p class="mt-4 text-lg text-zinc-600">{{ $credits }}</p>
                @endif
                @if (filled($film->excerpt))
                    <p class="mt-6 max-w-[60ch] text-lg text-pretty text-zinc-800 sm:text-xl">{{ $film->excerpt }}</p>
                @endif

                @if ($encounter !== [])
                    <div class="mt-8 max-w-[60ch] rounded-2xl bg-rouge-50 p-5 ring-1 ring-rouge-200 sm:p-6">
                        <p class="font-display text-xl font-medium text-rouge-700">Rencontre</p>
                        @foreach ($encounter as $line)
                            <p class="mt-2 text-base text-zinc-800">{{ $line }}</p>
                        @endforeach
                    </div>
                @endif

                <section aria-labelledby="seances-titre" class="mt-12">
                    <h2 id="seances-titre" class="font-display text-2xl font-semibold text-zinc-900 sm:text-3xl">Les séances</h2>
                    @if ($film->upcomingScreenings->isEmpty() && $lastScreeningAt)
                        <p class="mt-4 max-w-[60ch] border-y border-zinc-950/10 py-5 text-base text-pretty text-zinc-800">
                            Nous avons projeté ce film pour la dernière fois le
                            <time datetime="{{ $lastScreeningAt->toDateString() }}">{{ $lastScreeningAt->translatedFormat('l j F Y') }}</time>.
                            Il fait désormais partie de <a href="{{ route('archive') }}" class="font-medium text-brand-800 underline underline-offset-4 hover:text-brand-900">notre archive</a>.
                        </p>
                    @elseif ($film->upcomingScreenings->isEmpty())
                        <p class="mt-4 max-w-[60ch] border-y border-zinc-950/10 py-5 text-base text-pretty text-zinc-800">
                            Pas de séance programmée pour le moment. Les dates sont annoncées dans
                            <a href="{{ route('home') }}#semaine" class="font-medium text-brand-800 underline underline-offset-4 hover:text-brand-900">la programmation de la semaine</a>.
                        </p>
                    @else
                        <ul role="list" data-reveal class="mt-4 grid">
                            @foreach ($film->upcomingScreenings as $screening)
                                <li class="ligne-entree grid grid-cols-[auto_minmax(0,1fr)] items-baseline gap-x-4 gap-y-1 border-t border-zinc-950/10 py-4 last:border-b sm:grid-cols-[12rem_5rem_minmax(0,1fr)] sm:gap-x-6">
                                    <p class="font-display text-xl font-medium text-zinc-900">
                                        {{ ucfirst($screening->starts_at->translatedFormat('l')) }} <span class="text-rouge-600 tabular-nums">{{ $screening->starts_at->format('d/m') }}</span>
                                    </p>
                                    <p class="font-display text-xl font-medium text-rouge-600 tabular-nums">
                                        <time datetime="{{ $screening->starts_at->toIso8601String() }}">{{ $screening->starts_at->format('H\hi') }}</time>
                                    </p>
                                    <div class="col-span-2 flex flex-wrap items-baseline gap-x-3 gap-y-1 sm:col-span-1">
                                        <p class="text-base text-zinc-800">{{ $screening->venue->name }}</p>
                                        @if (filled($screening->label))
                                            <p class="rounded-full bg-rouge-100 px-2 py-1 text-sm font-medium text-rouge-700">{{ $screening->label }}</p>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>
        </div>

        @if (filled($film->description) || $details !== [] || filled($film->awards) || $film->cineClub)
            <div class="border-t border-zinc-950/10 py-16 sm:py-24">
                <div class="mx-auto grid max-w-7xl gap-x-12 gap-y-12 px-4 sm:px-6 lg:grid-cols-12 lg:px-8">
                    @if (filled($film->description))
                        <section aria-labelledby="propos-titre" class="lg:col-span-7">
                            <h2 id="propos-titre" class="font-display text-2xl font-semibold text-zinc-900 sm:text-3xl">À propos du film</h2>
                            <x-rich-text :content="$film->description" class="mt-6 max-w-[65ch]" />
                        </section>
                    @endif

                    @if ($details !== [] || filled($film->awards) || $film->cineClub)
                        <section aria-labelledby="fiche-titre" @class(['lg:col-span-5' => filled($film->description), 'lg:col-span-12' => blank($film->description)])>
                            <h2 id="fiche-titre" class="font-display text-2xl font-semibold text-zinc-900 sm:text-3xl">Fiche technique</h2>
                            <dl class="mt-6 grid">
                                @foreach ($details as $label => $value)
                                    <div class="grid gap-x-6 gap-y-1 border-t border-zinc-950/10 py-3 sm:grid-cols-[10rem_minmax(0,1fr)]">
                                        <dt class="text-base font-medium text-zinc-900">{{ $label }}</dt>
                                        <dd class="text-base text-zinc-600">{{ $value }}</dd>
                                    </div>
                                @endforeach
                                @if ($film->cineClub)
                                    <div class="grid gap-x-6 gap-y-1 border-t border-zinc-950/10 py-3 sm:grid-cols-[10rem_minmax(0,1fr)]">
                                        <dt class="text-base font-medium text-zinc-900">Ciné-club</dt>
                                        <dd class="text-base"><a href="{{ route('cine-clubs.show', $film->cineClub->slug) }}" class="font-medium text-brand-800 underline underline-offset-4 hover:text-brand-900">{{ $film->cineClub->title }}</a></dd>
                                    </div>
                                @endif
                                @if (filled($film->awards))
                                    <div class="grid gap-x-6 gap-y-1 border-t border-zinc-950/10 py-3 sm:grid-cols-[10rem_minmax(0,1fr)]">
                                        <dt class="text-base font-medium text-zinc-900">Prix</dt>
                                        <dd class="text-base text-zinc-600">{!! nl2br(e($film->awards)) !!}</dd>
                                    </div>
                                @endif
                            </dl>
                        </section>
                    @endif
                </div>
            </div>
        @endif

        @if (filled($film->photos))
            <section aria-labelledby="photos-titre" class="border-t border-zinc-950/10 py-16 sm:py-24">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <h2 id="photos-titre" class="font-display text-2xl font-semibold text-zinc-900 sm:text-3xl">Photos</h2>
                    <ul role="list" data-reveal class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($film->photos as $photo)
                            <li>
                                <img src="{{ Storage::disk('public')->url($photo['file']) }}" alt="{{ $photo['description'] ?? '' }}" class="rideau aspect-3/2 w-full rounded-2xl object-cover ring-1 ring-zinc-950/10" loading="lazy" decoding="async" />
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif
    </article>
</x-layouts.site>
