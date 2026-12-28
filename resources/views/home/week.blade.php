@php
    use App\Services\CinemaWeekService;

    $period = CinemaWeekService::period($week['start'], $week['end']);
    $mainVenue = $week['mainVenue'];
    $hasCineClubs = $week['films']->contains(fn ($film): bool => $film->cineClub !== null);
    $venueNote = $mainVenue
        ? 'Sauf mention contraire, les séances ont lieu au '.$mainVenue->name
            .(filled($mainVenue->address) ? ', '.$mainVenue->address : '')
            .(filled($mainVenue->city) ? ' à '.$mainVenue->city : '').'.'
        : null;
@endphp

<section id="semaine" class="scroll-mt-20 pt-12 pb-16 sm:pt-16 sm:pb-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <p class="font-display text-lg font-medium text-rouge-600 sm:text-base">À l'affiche</p>
        <h2 class="mt-2 max-w-[35ch] font-display text-3xl font-semibold text-balance text-zinc-900 sm:text-4xl">
            La semaine {{ $period }}
        </h2>
        <p class="mt-4 max-w-[56ch] text-lg text-pretty text-zinc-600 sm:text-base">
            Toutes les séances programmées par Cinémarche, au CinéXtra et au Tiroir des Saveurs.
        </p>
    </div>

    @if ($week['films']->isEmpty())
        <div class="mx-auto mt-10 max-w-7xl px-4 sm:px-6 lg:px-8">
            <p class="max-w-[56ch] border-y border-zinc-950/10 py-6 text-base text-pretty text-zinc-800">
                Pas de séance programmée cette semaine. Les films qui arrivent sont annoncés dans
                <a href="#prochains-rendez-vous" class="font-medium text-brand-800 underline underline-offset-4 hover:text-brand-900">nos prochains rendez-vous</a>.
            </p>
        </div>
    @else
        {{-- À partir de md : films en colonnes, jours en lignes --}}
        <div class="mx-auto mt-10 max-w-7xl px-4 max-md:hidden sm:px-6 lg:px-8">
            <div class="-mx-4 -my-2 overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block min-w-full px-4 py-2 align-middle sm:px-6 lg:px-8">
                    <table class="w-full min-w-3xl border-separate border-spacing-0">
                        <caption class="sr-only">
                            Grille des séances {{ $period }} {{ $week['end']->year }}
                        </caption>
                        <thead>
                            <tr>
                                <th scope="col" class="sticky left-0 z-10 w-32 bg-white pb-3 text-left align-bottom text-sm font-medium whitespace-nowrap text-zinc-600">
                                    Jour
                                </th>
                                @foreach ($week['films'] as $film)
                                    <th scope="col" class="w-40 px-1.5 pb-3 align-bottom sm:px-2">
                                        {{-- alt vide voulu : le titre est écrit juste en dessous, et l'en-tête est répété à chaque case --}}
                                        @if ($film->cover_url)
                                            <img src="{{ $film->cover_url }}" alt="" class="mx-auto h-24 w-auto rounded-md outline-1 -outline-offset-1 outline-black/10 sm:h-28" loading="lazy" decoding="async" />
                                        @endif
                                        <a href="{{ route('films.show', $film) }}" class="mt-2 block rounded-md bg-rouge-600 px-2 py-1.5 font-display text-sm font-medium text-white hover:bg-rouge-700">{{ $film->display_title }}</a>
                                        {{-- Une ligne réservée même sans ciné-club : les titres restent alignés --}}
                                        @if ($hasCineClubs)
                                            <div class="mt-1 min-h-lh text-sm font-medium text-rouge-700">{{ $film->cineClub?->title }}</div>
                                        @endif
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($week['days'] as $day)
                                <tr>
                                    <th scope="row" class="sticky left-0 z-10 border-t border-zinc-950/10 bg-white py-4 pr-4 text-left align-middle text-base font-medium whitespace-nowrap text-zinc-900">
                                        {{ ucfirst($day['date']->translatedFormat('l')) }} <span class="text-zinc-600 tabular-nums">{{ $day['date']->format('d/m') }}</span>
                                    </th>
                                    @foreach ($week['films'] as $film)
                                        <td @class([
                                            'border-t border-zinc-950/10 px-1.5 py-4 text-center align-middle text-base text-zinc-900 tabular-nums sm:px-2',
                                            'bg-rouge-50' => $loop->odd,
                                        ])>
                                            @foreach ($day['screenings']->where('film_id', $film->id) as $screening)
                                                <div @class(['mt-3' => ! $loop->first])>
                                                    <time datetime="{{ $screening->starts_at->toIso8601String() }}">{{ $screening->starts_at->format('H\hi') }}</time>
                                                    @if ($mention = CinemaWeekService::mention($screening, $mainVenue))
                                                        <div class="mt-1 text-sm font-medium text-rouge-700">{{ $mention }}</div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($venueNote)
                <p class="mt-6 text-base text-zinc-600">{{ $venueNote }}</p>
            @endif
        </div>

        {{-- Sous md : la liste par jour --}}
        <div class="mx-auto mt-10 max-w-7xl px-4 sm:px-6 md:hidden lg:px-8">
            <ol role="list" class="grid">
                @foreach ($week['days'] as $day)
                    <li class="border-t border-zinc-950/10 py-6 last:border-b">
                        <div class="grid gap-x-8 gap-y-4 sm:grid-cols-[10rem_minmax(0,1fr)]">
                            <h3 class="font-display text-xl font-medium text-zinc-900">
                                {{ ucfirst($day['date']->translatedFormat('l')) }} <span class="text-rouge-600 tabular-nums">{{ $day['date']->format('d/m') }}</span>
                            </h3>
                            @if ($day['screenings']->isEmpty())
                                <p class="text-base text-zinc-600">Pas de séance</p>
                            @else
                                <ul role="list" class="grid gap-y-3">
                                    @foreach ($day['screenings'] as $screening)
                                        <li class="flex items-baseline gap-x-3">
                                            <time datetime="{{ $screening->starts_at->toIso8601String() }}" class="w-16 shrink-0 font-display text-lg font-medium text-rouge-600 tabular-nums">{{ $screening->starts_at->format('H\hi') }}</time>
                                            <div class="flex min-w-0 flex-1 flex-wrap items-baseline gap-x-3 gap-y-1">
                                                <a href="{{ route('films.show', $screening->film) }}" class="text-base font-medium text-zinc-900 underline decoration-zinc-950/20 underline-offset-4 hover:decoration-current">{{ $screening->film->display_title }}</a>
                                                @foreach (array_filter([$screening->film->cineClub?->title, CinemaWeekService::mention($screening, $mainVenue)]) as $tag)
                                                    <p class="rounded-full bg-rouge-100 px-2 py-1 text-sm font-medium text-rouge-700">{{ $tag }}</p>
                                                @endforeach
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>

            @if ($venueNote)
                <p class="mt-6 text-base text-zinc-600">{{ $venueNote }}</p>
            @endif
        </div>
    @endif
</section>
