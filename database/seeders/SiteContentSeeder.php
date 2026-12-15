<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Category;
use App\Models\Partner;
use App\Models\Venue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Contenus réels repris de la maquette (data/cinedesign/index.html) : lieux, articles
 * (ciné-clubs et Xtras) et partenaires. Relançable sans doublon (clé : nom, titre ou slug).
 */
final class SiteContentSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'CinéXtra Marche', 'city' => 'Marche-en-Famenne', 'website_url' => 'https://www.cinextra.be/marche'],
            ['name' => 'Tiroir des Saveurs', 'city' => 'Marche-en-Famenne'],
        ] as $venue) {
            Venue::query()->firstOrCreate(['name' => $venue['name']], $venue);
        }

        $this->seedArticles(Category::RENDEZ_VOUS, [
            'CinéAnimés' => ['excerpt' => 'Le ciné-club des enfants : tous les mois, de septembre à juin, une séance avec animation en salle et activité pratique post-projection.'],
            'CinéSéniors' => ['excerpt' => 'Le ciné-club des aînés : chaque mois, toute l’année, une séance avec vote du public pour le choix du film, en collaboration avec la Maison des Aînés.'],
            'Midis-docus' => ['excerpt' => 'Le ciné-club de documentaires : chaque mois, de septembre à juin, au Tiroir des Saveurs, des films documentaires accompagnés d’une rencontre avec les réalisatrices et réalisateurs.'],
            'Ciné-débats' => ['excerpt' => 'Le ciné-club des partenariats : des séances rencontres, en moyenne une fois par mois, autour de différentes thématiques, en collaboration avec des associations multiples et variées !'],
            'CinéScolaires' => ['excerpt' => 'Les séances scolaires : des films de choix pour toutes les écoles de la région, toute l’année scolaire, avec dossier pédagogique et horaires adaptés, en collaboration avec Les Grignoux.'],
            'CinéXtra' => ['excerpt' => 'Le ciné-club en soirée : tous les mois, un choix de trois films art et essai, un vote du public pour décider lequel sera projeté, et une rencontre conviviale à l’issue de la séance.'],
        ]);

        $this->seedArticles(Category::XTRAS, [
            'Quadrature du Cercle' => [
                'excerpt' => 'Réseau de programmateurs cinéma au sein des centres culturels, cinémas de proximité, sociétés de diffusion et organisations sans lieu fixe, à Marche et en Wallonie.',
                'description' => '<p>Réseau de programmateurs cinéma au sein des centres culturels, cinémas de proximité, sociétés de diffusion et organisations sans lieu fixe, à Marche et en Wallonie.</p><p>Elle a pour objet de favoriser la circulation des productions audiovisuelles, belges francophones et européennes, dans des conditions optimales d’organisation et de promotion.</p>',
            ],
            'Stages d’été' => [
                'excerpt' => 'Ces activités permettent au groupe de réaliser un film d’animation de manière collective, en participant activement à chaque étape.',
                'description' => '<p>Ces activités permettent au groupe de réaliser un film d’animation de manière collective, en participant activement à chaque étape :</p><ol><li>écriture du scénario</li><li>fabrication des personnages</li><li>création des décors</li><li>tournage</li><li>enregistrement de la bande-son</li></ol>',
            ],
        ]);

        foreach ([
            ['name' => 'CinéXtra Marche', 'url' => 'https://www.cinextra.be/marche'],
            ['name' => 'Maison de la Culture Famenne-Ardenne', 'url' => 'https://www.mcfa.be/'],
            ['name' => 'Tiroir des Saveurs', 'url' => null],
        ] as $position => $partner) {
            Partner::query()->firstOrCreate(['name' => $partner['name']], [...$partner, 'position' => $position]);
        }
    }

    /**
     * @param  array<string, array<string, string>>  $articles  titre => champs, dans l'ordre d'affichage
     */
    private function seedArticles(string $categorySlug, array $articles): void
    {
        $category = Category::query()->where('slug', $categorySlug)->sole();
        $position = 0;

        foreach ($articles as $title => $content) {
            Article::query()->firstOrCreate(
                ['slug' => Str::slug($title)],
                [
                    'title' => $title,
                    ...$content,
                    'category_id' => $category->id,
                    'position' => $position++,
                    'published_at' => now(),
                ],
            );
        }
    }
}
