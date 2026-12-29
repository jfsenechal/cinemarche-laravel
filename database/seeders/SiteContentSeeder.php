<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Category;
use App\Models\Partner;
use App\Models\Venue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Contenus réels repris de la maquette (data/cinedesign/index.html) : lieux, articles
 * (ciné-clubs et Xtras) et partenaires. Relançable sans doublon (clé : nom, titre ou slug).
 * Les photos des articles (provisoires, dans images/) ne sont posées que sur un article
 * qui n'a pas encore d'image de couverture ; une photo provisoire déjà posée dont le
 * fichier a disparu du disque est recopiée.
 */
final class SiteContentSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => Venue::DEFAULT_NAME, 'city' => 'Marche-en-Famenne', 'website_url' => 'https://www.cinextra.be/marche'],
            ['name' => 'Tiroir des Saveurs', 'city' => 'Marche-en-Famenne'],
        ] as $venue) {
            Venue::query()->firstOrCreate(['name' => $venue['name']], $venue);
        }

        $this->seedArticles(Category::RENDEZ_VOUS, [
            'CinéAnimés' => ['cover_alt' => 'Des enfants animent un décor en papier découpé sous une lampe, pendant un atelier CinéAnimés.', 'excerpt' => 'Le ciné-club des enfants : tous les mois, de septembre à juin, une séance avec animation en salle et activité pratique post-projection.'],
            'CinéSéniors' => ['cover_alt' => 'Le public d’une séance CinéSéniors installé dans les fauteuils rouges, face à l’écran.', 'excerpt' => 'Le ciné-club des aînés : chaque mois, toute l’année, une séance avec vote du public pour le choix du film, en collaboration avec la Maison des Aînés.'],
            'Midis-docus' => ['cover_alt' => 'Le public d’un Midi-docu attablé au Tiroir des Saveurs, sous une guirlande de fanions.', 'excerpt' => 'Le ciné-club de documentaires : chaque mois, de septembre à juin, au Tiroir des Saveurs, des films documentaires accompagnés d’une rencontre avec les réalisatrices et réalisateurs.'],
            'Ciné-débats' => ['cover_alt' => 'Deux intervenants présentent la séance devant l’écran, face à une salle bien remplie.', 'excerpt' => 'Le ciné-club des partenariats : des séances rencontres, en moyenne une fois par mois, autour de différentes thématiques, en collaboration avec des associations multiples et variées !'],
            'CinéScolaires' => ['cover_alt' => 'Des enfants et leurs accompagnants prennent place dans la salle avant une projection.', 'excerpt' => 'Les séances scolaires : des films de choix pour toutes les écoles de la région, toute l’année scolaire, avec dossier pédagogique et horaires adaptés, en collaboration avec Les Grignoux.'],
            'CinéXtra' => ['cover_alt' => 'La salle pendant une soirée ciné-club, le titre du film projeté à l’écran.', 'excerpt' => 'Le ciné-club en soirée : tous les mois, un choix de trois films art et essai, un vote du public pour décider lequel sera projeté, et une rencontre conviviale à l’issue de la séance.'],
        ]);

        $this->seedArticles(Category::XTRAS, [
            'Quadrature du Cercle' => [
                'cover_alt' => 'Une salle comble, fauteuils rouges jusqu’au dernier rang, face à l’équipe d’un film venue présenter la séance devant l’écran.',
                'excerpt' => 'Réseau de programmateurs cinéma au sein des centres culturels, cinémas de proximité, sociétés de diffusion et organisations sans lieu fixe, à Marche et en Wallonie.',
                'description' => '<p>Elle a pour objet de favoriser la circulation des productions audiovisuelles, belges francophones et européennes, dans des conditions optimales d’organisation et de promotion.</p>',
            ],
            'Stages d’été' => [
                'cover_alt' => 'Pendant un stage d’été, des enfants allongés sur des coussins au sol de l’atelier, entre l’écran et le tableau blanc, écoutent les animateurs.',
                'excerpt' => 'Ces activités permettent au groupe de réaliser un film d’animation de manière collective, en participant activement à chaque étape.',
                'description' => '<ol><li>écriture du scénario</li><li>fabrication des personnages</li><li>création des décors</li><li>tournage</li><li>enregistrement de la bande-son</li></ol>',
            ],
        ]);

        Article::query()->firstOrCreate(['slug' => Article::CONTACT], [
            'title' => 'Contact',
            'description' => '<p><strong>Cinémarche asbl</strong><br>Siège social<br>Chaussée de l’Ourthe 74<br>6900 Marche-en-Famenne<br><a href="mailto:info@cinemarche.be">info@cinemarche.be</a></p>',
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
     * @param  array<string, array{cover_alt: string, excerpt: string, description?: string}>  $articles  titre => champs, dans l'ordre d'affichage
     */
    private function seedArticles(string $categorySlug, array $articles): void
    {
        $category = Category::query()->where('slug', $categorySlug)->sole();
        $position = 0;

        foreach ($articles as $title => $content) {
            $slug = Str::slug($title);
            $coverAlt = $content['cover_alt'];
            unset($content['cover_alt']);

            $article = Article::query()->firstOrCreate(
                ['slug' => $slug],
                [
                    'title' => $title,
                    ...$content,
                    'category_id' => $category->id,
                    'position' => $position++,
                ],
            );

            $this->attachCover($article, $coverAlt);
        }
    }

    private function attachCover(Article $article, string $coverAlt): void
    {
        $photo = __DIR__.'/images/'.$article->slug.'.jpg';
        $path = 'articles/couvertures/'.$article->slug.'.jpg';

        if (! is_file($photo)) {
            return;
        }

        if ($article->cover === $path) {
            if (Storage::disk('public')->missing($path)) {
                Storage::disk('public')->put($path, (string) file_get_contents($photo));
            }

            return;
        }

        if (filled($article->cover)) {
            return;
        }

        Storage::disk('public')->put($path, (string) file_get_contents($photo));

        $article->update(['cover' => $path, 'cover_alt' => $coverAlt]);
    }
}
