@use('App\Services\CinemaWeekService')
@php
    /** @var array{start: \Carbon\CarbonImmutable, end: \Carbon\CarbonImmutable, days: \Illuminate\Support\Collection, mainVenue: ?\App\Models\Venue} $programme */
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
                            <td width="56" valign="top" style="width: 56px; padding: 6px 12px 6px 0; border-top: 1px solid #e4e4e7;">
                                @if ($screening->film->cover_url)
                                    <img src="{{ $screening->film->cover_url }}" alt="" width="44" style="display: block; width: 44px; height: auto; border: 0; border-radius: 4px;">
                                @endif
                            </td>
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
    <tr>
        <td style="padding-top: 16px;">
            <a href="{{ route('home') }}#semaine" style="color: #1a526b; text-decoration: underline;">La grille complète sur notre site</a>
        </td>
    </tr>
</table>
