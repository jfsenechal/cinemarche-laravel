<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Genre;
use App\Models\Person;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Locale;

/**
 * Recherche d'un film sur The Movie Database (TMDB) et conversion de sa fiche
 * en valeurs du formulaire d'un film.
 */
final class TmdbService
{
    public const string POSTER_DIRECTORY = 'films/affiches';

    public const string PHOTO_DIRECTORY = 'films/photos';

    public function isConfigured(): bool
    {
        return filled(config('tmdb.token'));
    }

    /**
     * Les films dont le titre correspond, en option de liste : id TMDB => « Titre (année) ».
     *
     * @return array<int, string>
     */
    public function search(string $query): array
    {
        if (mb_trim($query) === '') {
            return [];
        }

        $results = $this->client()
            ->get('search/movie', ['query' => $query, 'include_adult' => 'false'])
            ->throw()
            ->json('results', []);

        return collect($results)
            ->take(20)
            ->mapWithKeys(fn (array $movie): array => [(int) $movie['id'] => self::optionLabel($movie)])
            ->all();
    }

    public function label(int $tmdbId): ?string
    {
        $movie = $this->client()->get('movie/'.$tmdbId)->json();

        return is_array($movie) && isset($movie['id']) ? self::optionLabel($movie) : null;
    }

    /**
     * La fiche d'un film en valeurs du formulaire. Les réalisateurs, acteurs et genres
     * absents de la base sont créés ; l'affiche et les photos sont téléchargées sur le disque public.
     *
     * @return array{
     *     title: string,
     *     french_title: ?string,
     *     description: ?string,
     *     directors: list<int>,
     *     actors: list<int>,
     *     genres: list<int>,
     *     countries: list<string>,
     *     duration_minutes: ?int,
     *     production_year: ?int,
     *     cover: ?string,
     *     photos: list<string>,
     * }
     */
    public function filmFormData(int $tmdbId): array
    {
        $movie = $this->client()
            ->get('movie/'.$tmdbId, [
                'append_to_response' => 'credits,images',
                'include_image_language' => 'null',
            ])
            ->throw()
            ->json();

        $credits = collect($movie['credits'] ?? []);
        $title = (string) ($movie['original_title'] ?? $movie['title']);
        $frenchTitle = filled($movie['title'] ?? null) && $movie['title'] !== $title ? $movie['title'] : null;
        $releaseYear = filled($movie['release_date'] ?? null) ? (int) mb_substr((string) $movie['release_date'], 0, 4) : null;

        return [
            'title' => $title,
            'french_title' => $frenchTitle,
            'description' => self::paragraphs($movie['overview'] ?? null),
            'directors' => $this->personIds(collect($credits->get('crew', []))
                ->where('job', 'Director')
                ->pluck('name')),
            'actors' => $this->personIds(collect($credits->get('cast', []))
                ->sortBy('order')
                ->take((int) config('tmdb.max_actors'))
                ->pluck('name')),
            'genres' => collect($movie['genres'] ?? [])
                ->pluck('name')
                ->filter()
                ->map(fn (string $name): int => Genre::query()->firstOrCreate(['name' => $name])->id)
                ->values()
                ->all(),
            'countries' => collect($movie['production_countries'] ?? [])
                ->map(fn (array $country): string => self::countryName($country))
                ->filter()
                ->unique()
                ->values()
                ->all(),
            'duration_minutes' => filled($movie['runtime'] ?? null) ? (int) $movie['runtime'] : null,
            'production_year' => $releaseYear,
            'cover' => filled($movie['poster_path'] ?? null)
                ? $this->storeImage($movie['poster_path'], 'w780', self::POSTER_DIRECTORY)
                : null,
            'photos' => collect($movie['images']['backdrops'] ?? [])
                ->take((int) config('tmdb.max_photos'))
                ->map(fn (array $image): ?string => $this->storeImage($image['file_path'], 'w1280', self::PHOTO_DIRECTORY))
                ->filter()
                ->values()
                ->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $movie
     */
    private static function optionLabel(array $movie): string
    {
        $label = (string) ($movie['title'] ?? $movie['original_title'] ?? '');

        if (filled($movie['original_title'] ?? null) && $movie['original_title'] !== $label) {
            $label .= ' / '.$movie['original_title'];
        }

        if (filled($movie['release_date'] ?? null)) {
            $label .= ' ('.mb_substr((string) $movie['release_date'], 0, 4).')';
        }

        return $label;
    }

    /**
     * Le synopsis en HTML pour l'éditeur de texte riche : un paragraphe par bloc de texte.
     */
    private static function paragraphs(?string $text): ?string
    {
        if (blank($text)) {
            return null;
        }

        return collect(preg_split('/\R{2,}/u', mb_trim($text)) ?: [])
            ->map(fn (string $paragraph): string => '<p>'.e(mb_trim($paragraph)).'</p>')
            ->implode('');
    }

    /**
     * Le nom du pays en français (« États-Unis ») à partir de son code ISO 3166-1.
     *
     * @param  array{iso_3166_1?: string, name?: string}  $country
     */
    private static function countryName(array $country): string
    {
        $code = $country['iso_3166_1'] ?? '';
        $name = $code !== '' ? Locale::getDisplayRegion('-'.$code, 'fr') : '';

        return $name !== '' && $name !== $code ? $name : (string) ($country['name'] ?? '');
    }

    /**
     * @param  Collection<int, mixed>  $names
     * @return list<int>
     */
    private function personIds(Collection $names): array
    {
        return $names
            ->filter(fn (mixed $name): bool => is_string($name) && $name !== '')
            ->unique()
            ->map(fn (string $name): int => Person::query()->firstOrCreate(['name' => $name])->id)
            ->values()
            ->all();
    }

    private function storeImage(string $filePath, string $size, string $directory): ?string
    {
        $response = Http::timeout(20)->get(config('tmdb.image_url').'/'.$size.$filePath);

        if (! $response->successful()) {
            return null;
        }

        $extension = pathinfo($filePath, PATHINFO_EXTENSION) ?: 'jpg';
        $path = $directory.'/'.Str::random(40).'.'.$extension;

        Storage::disk('public')->put($path, $response->body());

        return $path;
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl((string) config('tmdb.api_url'))
            ->withToken((string) config('tmdb.token'))
            ->acceptJson()
            ->timeout(10)
            ->withQueryParameters(['language' => config('tmdb.language')]);
    }
}
