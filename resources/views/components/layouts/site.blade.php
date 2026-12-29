@props([
    'title' => 'Cinémarche asbl — La salle de ciné culturelle à Marche, au CinéXtra',
    'description' => null,
    'skipTo' => null,
])

<!doctype html>
<html lang="fr" class="antialiased">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>{{ $title }}</title>
        <meta name="description" content="{{ $description ?? 'Films art et essai, ciné-clubs et événements à Marche-en-Famenne. Programmation de la semaine au CinéXtra et au Tiroir des Saveurs.' }}" />
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48" />
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml" />
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}" />

        <link rel="preload" href="{{ Vite::asset('resources/fonts/inter-variable-latin.woff2') }}" as="font" type="font/woff2" crossorigin />
        <link rel="preload" href="{{ Vite::asset('resources/fonts/oswald-variable-latin.woff2') }}" as="font" type="font/woff2" crossorigin />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>

    <body class="isolate bg-white font-sans text-zinc-800">
        @if ($skipTo)
            <a href="{{ $skipTo['href'] }}" class="sr-only rounded-lg bg-brand-600 px-4 py-2 text-base font-medium text-white focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:z-50">{{ $skipTo['label'] }}</a>
        @endif

        <x-site-header />

        <main>
            {{ $slot }}
        </main>

        <x-site-footer />
    <!-- impeccable-live-start -->
<script src="http://localhost:8400/live.js?token=d622ce3b-ca54-4277-a371-577e34fbb249"></script>
<!-- impeccable-live-end -->
</body>
</html>
