<x-layouts.site :skip-to="['href' => '#semaine', 'label' => 'Aller à la programmation']">
    <h1 class="sr-only">Cinémarche asbl, cinéma d'art et d'essai à Marche-en-Famenne</h1>

    @include('home.intro')
    @include('home.week', ['week' => $week])
    @include('home.upcoming', ['films' => $upcomingFilms])
    @include('home.rendez-vous', ['cineClubs' => $cineClubs])
    @include('home.xtras', ['xtras' => $xtras])
    @include('home.newsletter')
</x-layouts.site>
