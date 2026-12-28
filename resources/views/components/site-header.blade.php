@php
    $home = route('home');

    /*
     * Menu du site, dans l'ordre de la page d'accueil. « tip » : infobulle sur grand écran ;
     * « description » : texte sous le lien dans le menu mobile.
     */
    $menu = [
        ['label' => 'Accueil', 'href' => $home],
        [
            'label' => "À l'affiche",
            'href' => $home.'#semaine',
            'id' => 'affiche',
            'tip' => 'Détails des films programmés au CinéXtra et ailleurs dans la semaine.',
            'description' => 'Les films de la semaine au CinéXtra et ailleurs.',
        ],
        [
            'label' => 'Nos prochains rendez-vous',
            'href' => $home.'#prochains-rendez-vous',
            'id' => 'prochains',
            'tip' => 'Les films à venir, avec leur affiche, leurs crédits et un résumé.',
            'description' => 'Les films à venir, avec leur affiche et un résumé.',
        ],
        [
            'label' => 'Nos rendez-vous',
            'href' => $home.'#rendez-vous',
            'id' => 'rendez-vous',
            'tip' => 'Nos six ciné-clubs : CinéAnimés, CinéSéniors, Midis-docus, Ciné-débats, CinéScolaires et CinéXtra.',
            'description' => 'Nos six ciné-clubs, des CinéAnimés au CinéXtra.',
        ],
        [
            'label' => 'Nos Xtras',
            'href' => $home.'#xtras',
            'id' => 'xtras',
            'tip' => "Stages d'été, quadrature du cercle.",
            'description' => "Stages d'été, quadrature du cercle.",
        ],
        [
            'label' => 'Archive',
            'href' => route('archive'),
            'id' => 'archive',
            'tip' => 'Les films que nous avons déjà projetés, du plus récent au plus ancien.',
            'description' => 'Les films que nous avons déjà projetés.',
        ],
        [
            'label' => 'Contact',
            'href' => $home.'#contact',
            'id' => 'contact',
            'tip' => 'info@cinemarche.be — 084/32.73.72',
            'description' => 'info@cinemarche.be',
            'alignEnd' => true,
        ],
    ];
@endphp

<header class="sticky top-0 z-40 border-b border-white/10 bg-nuit-950/95 backdrop-blur">
    <nav aria-label="Menu principal" class="mx-auto flex max-w-7xl items-center gap-x-6 px-4 py-3 sm:px-6 lg:px-8">
        <a href="{{ $home }}" aria-label="Accueil Cinémarche" class="shrink-0">
            <img src="{{ asset('images/logo-cinemarche-blue.png') }}" alt="Cinémarche asbl" class="h-7 w-auto" width="960" height="310" />
        </a>

        <div class="flex flex-1 items-center justify-end gap-x-8 max-lg:hidden">
            @foreach ($menu as $item)
                @isset($item['tip'])
                    <div class="group relative">
                        <a href="{{ $item['href'] }}" aria-describedby="tip-{{ $item['id'] }}" class="text-base font-medium text-zinc-100 hover:text-brand-200">{{ $item['label'] }}</a>
                        <div
                            id="tip-{{ $item['id'] }}"
                            role="tooltip"
                            @class([
                                'invisible absolute top-full z-50 mt-3 w-72 rounded-xl bg-white p-3 text-base/7 text-zinc-700 opacity-0 shadow-lg ring-1 ring-black/10 group-focus-within:visible group-focus-within:opacity-100 group-hover:visible group-hover:opacity-100',
                                'right-0' => $item['alignEnd'] ?? false,
                                'left-1/2 -translate-x-1/2' => ! ($item['alignEnd'] ?? false),
                            ])
                        >
                            {{ $item['tip'] }}
                        </div>
                    </div>
                @else
                    <a href="{{ $item['href'] }}" class="text-base font-medium text-zinc-100 hover:text-brand-200">{{ $item['label'] }}</a>
                @endisset
            @endforeach
        </div>

        {{-- Menu mobile --}}
        <details class="group/menu ml-auto lg:hidden">
            <summary
                class="-my-1 flex size-12 cursor-pointer list-none items-center justify-center rounded-lg text-zinc-100 hover:bg-white/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-300 [&::-webkit-details-marker]:hidden"
                aria-label="Ouvrir le menu"
            >
                <svg viewBox="0 0 24 24" fill="none" stroke-width="1.5" class="size-6 shrink-0 stroke-current group-open/menu:hidden" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
                <svg viewBox="0 0 24 24" fill="none" stroke-width="1.5" class="size-6 shrink-0 stroke-current group-not-open/menu:hidden" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </summary>
            <div class="absolute inset-x-0 top-full border-b border-white/10 bg-nuit-950 px-4 pt-2 pb-6 sm:px-6">
                <ul role="list" class="grid gap-y-1">
                    @foreach ($menu as $item)
                        <li>
                            <a href="{{ $item['href'] }}" class="block rounded-lg px-3 py-3 text-base font-medium text-zinc-100 hover:bg-white/10">{{ $item['label'] }}</a>
                            @isset($item['description'])
                                <p class="px-3 text-base text-zinc-300">{{ $item['description'] }}</p>
                            @endisset
                        </li>
                    @endforeach
                </ul>
            </div>
        </details>
    </nav>
</header>
