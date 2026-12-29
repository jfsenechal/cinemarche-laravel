@props(['film'])

{{-- Carte d'un film à venir : affiche, crédits, résumé et prochaine séance. Le film doit
     avoir ses réalisateurs, genres et ciné-club chargés, et next_screening_at s'il est connu. --}}
@php
    $kicker = $film->genres->pluck('name')->push($film->cineClub?->title)->filter()->implode(' · ');
    $credits = collect([
        $film->directors->pluck('name')->implode(', '),
        $film->production_year,
        $film->formatted_duration,
    ])->filter()->implode(' · ');
@endphp
<li class="group relative flex flex-col overflow-hidden rounded-2xl bg-white ring-1 ring-zinc-950/10 transition-shadow duration-150 has-focus-visible:ring-2 has-focus-visible:ring-brand-600 hover:ring-zinc-950/20">
    @if ($film->cover_url)
        {{-- L'affiche grossit dans son cadre au survol : la carte, elle, ne bouge pas --}}
        <span class="block overflow-hidden">
            <img src="{{ $film->cover_url }}" alt="{{ $film->cover_alt }}" class="aspect-31/42 w-full object-cover motion-safe:transition-transform motion-safe:duration-500 motion-safe:ease-projecteur motion-safe:group-hover:scale-103" loading="lazy" decoding="async" />
        </span>
    @endif
    <div class="flex flex-1 flex-col gap-y-3 p-6">
        @if ($kicker !== '')
            <p class="text-sm font-medium text-rouge-600">{{ $kicker }}</p>
        @endif
        <h3 class="font-display text-2xl font-medium text-zinc-900">
            {{-- Le lien s'étend à toute la carte --}}
            <a href="{{ route('films.show', $film) }}" class="after:absolute after:inset-0 focus-visible:outline-none hover:underline hover:underline-offset-4">{{ $film->display_title }}</a>
        </h3>
        @if ($credits !== '')
            <p class="text-base text-zinc-600">{{ $credits }}</p>
        @endif
        @if (filled($film->excerpt))
            <p class="text-base/7 text-pretty text-zinc-600">{{ $film->excerpt }}</p>
        @endif
        @if ($film->next_screening_at)
            <p class="mt-auto border-t border-zinc-950/10 pt-3 text-base font-medium text-zinc-900">
                Prochaine séance&nbsp;:
                <time datetime="{{ $film->next_screening_at->toIso8601String() }}">{{ $film->next_screening_at->translatedFormat('l j F') }} à {{ $film->next_screening_at->format('H\hi') }}</time>
            </p>
        @endif
    </div>
</li>
