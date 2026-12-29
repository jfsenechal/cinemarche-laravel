@use('App\Services\CinemaWeekService')
@php
    /** @var array{start: \Carbon\CarbonImmutable, end: \Carbon\CarbonImmutable, films: \Illuminate\Support\Collection, days: \Illuminate\Support\Collection, mainVenue: ?\App\Models\Venue} $programme */
    $days = $programme['days']->filter(fn (array $day): bool => $day['screenings']->isNotEmpty());
@endphp

{{-- La grille de la semaine dans la lettre : la liste par jour du site en petit écran, en tableaux d'e-mail --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top: 32px; border-top: 3px solid #c0161d;">
    <tr>
        <td style="padding-top: 20px;">
            <p style="margin: 0; font-size: 16px; font-weight: bold; color: #c0161d;">À l’affiche</p>
            <h2 style="margin: 4px 0 0; font-size: 24px; line-height: 1.25; color: #18181b;">La semaine {{ CinemaWeekService::period($programme['start'], $programme['end']) }}</h2>
        </td>
    </tr>
    @forelse ($days as $day)
        <tr>
            <td style="padding-top: 20px;">
                <p style="margin: 0 0 8px; font-size: 18px; font-weight: bold; color: #18181b;">{{ ucfirst($day['date']->translatedFormat('l j F')) }}</p>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    @foreach ($day['screenings'] as $screening)
                        <tr>
                            <td width="72" valign="top" style="width: 72px; padding: 6px 0; border-top: 1px solid #e4e4e7; font-size: 18px; font-weight: bold; color: #c0161d; white-space: nowrap;">{{ $screening->starts_at->format('H\hi') }}</td>
                            <td valign="top" style="padding: 6px 0; border-top: 1px solid #e4e4e7; font-size: 18px; line-height: 1.4;">
                                <a href="{{ route('films.show', $screening->film) }}" style="color: #18181b; font-weight: bold; text-decoration: underline;">{{ $screening->film->display_title }}</a>
                                @if ($tags = implode(' · ', array_filter([$screening->film->cineClub?->title, CinemaWeekService::mention($screening, $programme['mainVenue'])])))
                                    <br><span style="font-size: 16px; color: #9f1219;">{{ $tags }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </table>
            </td>
        </tr>
    @empty
        <tr>
            <td style="padding-top: 16px;">Pas de séance programmée cette semaine.</td>
        </tr>
    @endforelse
    @if ($programme['mainVenue'] && $days->isNotEmpty())
        <tr>
            <td style="padding-top: 16px; font-size: 16px; color: #52525b;">Sauf mention contraire, les séances ont lieu au {{ $programme['mainVenue']->name }}.</td>
        </tr>
    @endif
    @if ($programme['films']->isNotEmpty())
        {{-- Chaque film une fois, avec son affiche entière : la liste dit quand, ce bloc dit quoi --}}
        <tr>
            <td style="padding-top: 40px;">
                <h2 style="margin: 0; font-size: 24px; line-height: 1.25; color: #18181b;">Les films de la semaine</h2>
            </td>
        </tr>
        @foreach ($programme['films'] as $film)
            @php
                $credits = collect([$film->directors->pluck('name')->implode(', '), $film->production_year, str_replace(' ', "\u{00A0}", (string) $film->formatted_duration)])->filter()->implode(' · ');
            @endphp
            <tr>
                <td style="padding-top: 20px;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-top: 1px solid #e4e4e7;">
                        <tr>
                            @if ($film->cover_url)
                                <td width="160" valign="top" class="programme-affiche" style="width: 160px; padding: 20px 24px 0 0;">
                                    <a href="{{ route('films.show', $film) }}"><img src="{{ $film->cover_url }}" alt="{{ $film->cover_alt ?: 'Affiche de '.$film->display_title }}" width="160" style="display: block; width: 160px; height: auto; border: 0; border-radius: 8px;"></a>
                                </td>
                            @endif
                            <td valign="top" class="programme-film" style="padding-top: 20px; font-size: 18px; line-height: 1.5;">
                                @if ($film->cineClub)
                                    <p style="margin: 0 0 4px; font-size: 16px; font-weight: bold; color: #c0161d;">{{ $film->cineClub->title }}</p>
                                @endif
                                <h3 style="margin: 0; font-size: 22px; line-height: 1.25;"><a href="{{ route('films.show', $film) }}" style="color: #18181b; text-decoration: underline;">{{ $film->display_title }}</a></h3>
                                @if ($film->french_title && $film->french_title !== $film->title)
                                    <p style="margin: 2px 0 0; font-size: 16px; color: #52525b;">{{ $film->title }}</p>
                                @endif
                                @if ($credits !== '')
                                    <p style="margin: 8px 0 0; font-size: 16px; color: #52525b;">{{ $credits }}</p>
                                @endif
                                @if (filled($film->excerpt))
                                    <p style="margin: 12px 0 0; color: #3f3f46;">{{ $film->excerpt }}</p>
                                @endif
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        @endforeach
    @endif
    <tr>
        <td style="padding-top: 24px;">
            <a href="{{ route('home') }}#semaine" style="color: #1a526b; text-decoration: underline;">La grille complète sur notre site</a>
        </td>
    </tr>
</table>
