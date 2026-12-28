<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | The Movie Database (TMDB)
    |--------------------------------------------------------------------------
    | Sert à pré-remplir la fiche d'un film dans le back-office. Le jeton est le « jeton
    | d'accès en lecture » (API Read Access Token) du compte, sur themoviedb.org/settings/api.
    | Sans jeton, le bouton d'import n'apparaît pas.
    */
    'token' => env('TMDB_TOKEN'),

    'language' => env('TMDB_LANGUAGE', 'fr-FR'),

    'api_url' => 'https://api.themoviedb.org/3',

    'image_url' => 'https://image.tmdb.org/t/p',

    /*
    | Nombre d'acteurs et de photos repris d'un film.
    */
    'max_actors' => 6,

    'max_photos' => 4,
];
