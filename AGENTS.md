# AGENTS

Site officiel de **Cinémarche ASBL**, la salle de cinéma d'art et d'essai et culturelle de Marche-en-Famenne (partenaires : MCFA, Tiroir des Saveurs, CineXtra). Interface et contenus en français.

## L'application

**Laravel 13 / PHP 8.5 / Filament 5**, à partir du starter kit *Larament*.

- **Back-office** Filament sur `/admin` (`app/Providers/Filament/AdminPanelProvider.php`) : gestion des contenus du site. Panel en SPA, double authentification par application, thème Vite `resources/css/filament/admin/theme.css`.
- **Site public** en Blade (`resources/views/`), Tailwind CSS v4 via Vite (`resources/css/app.css`, `resources/js/app.js`). Il doit reprendre la maquette de `data/cinedesign/` (voir plus bas).
- **Modèle de contenu :** brief dans `data/prompt.txt`, plan détaillé (Filament Blueprint) dans [blueprints/cinemarche.md](blueprints/cinemarche.md), avec ses décisions de domaine. Simplifié à la demande du porteur du projet (15/12/2026) :
  - `Category` : rubrique commune aux films et aux articles (trait `HasCategory`, scope `inCategory($slug)`). Trois rubriques d'origine, créées par la migration et retrouvées par leur slug (constantes de `Category`) : `prochains-rendez-vous` (films à mettre en avant), `rendez-vous` (ciné-clubs), `xtras`. Leur nom se modifie, pas leur slug.
  - `Article` : tout le contenu rédactionnel, ciné-clubs et Xtras compris (il n'y a plus de modèles `CineClub` ni `Xtra`). Ordre d'affichage dans `position`, brouillon si `published_at` est vide.
  - `Film`, avec ses `Screening` (séance : date-heure, lieu, article « rendez-vous » et mention facultatifs), saisies dans le formulaire du film, sans ressource à part.
  - `Venue`, `Person`, `Genre`, `Partner`. Réalisateurs et acteurs partagent le pivot `film_person` (colonne `role`, enum `FilmRole`).
  - La semaine de programmation va du mercredi au mardi (`Screening::cinemaWeekBounds()`). Fichiers sur le disque `public`, chaque image de couverture avec son texte alternatif (`cover_alt`). Champs communs aux contenus : `app/Filament/Forms/ContentFields.php`.
- **Données de départ :** `php artisan db:seed --class=SiteContentSeeder` (lieux, articles des six ciné-clubs et des Xtras, partenaires repris de la maquette ; relançable sans doublon).

**État du projet :** le back-office est en place (ressources ci-dessus, testées). Le site public reste à faire : `resources/views/welcome.blade.php` est encore la page d'accueil du starter, et `resources/css/app.css` sa police *Instrument Sans*.

### Commandes

```bash
composer setup          # install, .env, clé, migrate, npm install + build
composer dev            # serve + queue:listen + pail + vite en parallèle
npm run build           # compile le CSS/JS du site et le thème Filament

composer test           # config:clear puis php artisan test
composer pest           # Pest en parallèle
php artisan test --filter="can render the index page"   # un seul test
./vendor/bin/pest tests/Feature/Filament/Resources/UserResourceTest.php

composer pint           # formatage
composer rector
composer phpstan        # Larastan niveau 5 sur app/
composer review         # pint + rector + phpstan + pest
```

Base SQLite (`database/database.sqlite`) ; les tests tournent en SQLite `:memory:`.

### Conventions du code

- **`pint.json` est strict :** `declare(strict_types=1)`, classes `final`, comparaisons strictes, imports globaux (classes, fonctions, constantes), fonctions `mb_*`, `DateTimeImmutable`, ordre imposé des éléments de classe. Lancer `composer pint` après chaque modification.
- **Tests d'architecture** (`tests/Feature/ArchTest.php`) : suffixes `Cast`, `Observer`, `Policy`, `Service` dans les dossiers correspondants ; `env()` seulement dans `config/` ; pas de `dd`, `dump`, `die` ni `ray` dans `app/`.
- **Tests Pest :** les tables sont en `deferLoading()`, donc appeler `->loadTable()` avant toute assertion sur leurs lignes. `RefreshDatabase` s'applique à `Feature` et `Unit`, et `Tests\TestCase::setUp()` crée un utilisateur et s'authentifie avant chaque test. Les ressources Filament se testent avec `livewire(ListX::class)` ; modèle : `tests/Feature/Filament/Resources/UserResourceTest.php`.
- **Filament :** ressources découvertes automatiquement dans `app/Filament/Resources/<Nom>/`, avec `Schemas/`, `Tables/` et `Pages/` séparés. `AppServiceProvider` applique `translateLabel()` à tous les champs, colonnes, filtres et entrées (libellés traduisibles par les fichiers de langue) et rend toutes les tables `striped()->deferLoading()`.
- **Stubs** personnalisés (migrations, actions) dans `stubs/`.
- **Laravel Boost** (`boost.json`) génère les skills de `.agents/skills/` et `.cursor/skills/` ; `composer update` lance `boost:update`, qui peut aussi réécrire ce fichier. Vérifier son diff après une mise à jour.

## Design Context

**Le design retenu est la version 2** (décision du porteur du projet, 10/11/2026). La maquette statique est dans **`data/cinedesign/`** (ignoré par git) : `index.html` y fait autorité pour le visuel. Elle est à porter en Blade, pas à servir telle quelle. **Lire la section « Design retenu : version 2 » avant toute modification de l'interface publique.**

- **[PRODUCT.md](PRODUCT.md)** : registre, public, but du produit, personnalité de marque, anti-références, principes de conception, accessibilité. Toujours valable.
- **[DESIGN.md](DESIGN.md)** : système visuel de la v2, extrait du code le 10/11/2026 : palette, typographie, mise en page, composants, do's and don'ts. Fait autorité avec la maquette. Son complément pour les outils est `.impeccable/design.json`.

En résumé, pour ne pas avoir à deviner :

- **Registre : brand.** La page d'accueil est le produit ; le design porte l'identité, il ne se contente pas de servir un outil.
- **Public prioritaire : le public local large, séniors inclus.** Cible d'accessibilité : WCAG 2.2 AA partout, texte courant poussé à AAA (contraste ≥ 7:1), corps à 18px minimum, zoom 200 % sans casse.
- **Personnalité : chaleureux, exigeant, voisin.** On dit « nous », on donne les détails concrets, on ne fait pas de promotion.
- **Anti-références (les quatre) :** site institutionnel communal, multiplexe commercial, plateforme de streaming, template SaaS lisse.
- **Composant signature : la grille de programmation hebdomadaire**, en `<table>` sémantique. Jamais une image.
- **Ressources de la maquette :** brief d'origine dans `data/cinedesign/data/prompt-init.txt` ; images préparées (logos, photos, affiches) dans `data/cinedesign/assets/img/` ; polices dans `data/cinedesign/assets/fonts/` ; textes des Xtras dans `data/cinedesign/data/xtras.txt` ; photos du lieu dans `data/cinedesign/data/cine/`. Pour le site Laravel, copier ce qui sert dans `public/` ou `resources/`.

## Design retenu : version 2

Dans la maquette : `data/cinedesign/index.html`, tokens dans `data/cinedesign/src/css/app.css`, CSS compilé dans `data/cinedesign/assets/css/app.css`. La version 1 est écartée ; ne pas s'en inspirer.

- **Technique de la maquette :** Tailwind CSS v4 via `@tailwindcss/cli`, HTML statique, un seul petit script `assets/js/app.js` (Échap sur les infobulles, message d'attente de la lettre d'info). **En Laravel :** les tokens `@theme`, les `@font-face` et les utilitaires (`film-perfs`…) passent dans `resources/css/app.css`, compilé par Vite ; le script dans `resources/js/app.js`. Pas de framework JS côté public.
- **Couleurs** (définies dans `@theme`) :
  - `brand` : bleu du logo, couleur d'ambiance du site (`brand-500` `#2596be`). Boutons (`brand-600`), liens, focus.
  - `rouge` : rouge du logo (`rouge-600` `#c0161d`). Grille de programmation, sur-titres de section, horaires, étiquettes de séance.
  - `nuit` : noir de salle bleuté (`nuit-950` `#0a1720`). En-tête collant, bannière, bloc lettre d'info.
  - Neutres `zinc` de Tailwind sur fond blanc pour les zones de lecture.
- **Typographie :** Oswald (`font-display`, 500–600) pour les titres, sur-titres et horaires ; Inter variable (`font-sans`) pour le texte courant. Les deux sont auto-hébergées.
- **Structure de la page d'accueil :** en-tête sombre collant avec infobulles (menu `<details>` en mobile) → **phrase d'introduction** (« Depuis plus de 25 ans, … mais pas uniquement… ! », demandée par le porteur du projet le 12/11/2026, texte fourni par lui) → **grille de la semaine juste après** (décision du porteur du projet) → **« Nos prochains rendez-vous »**, les films à venir en cartes affiche (`id="prochains-rendez-vous"`, placée avant la bannière à la demande du porteur du projet le 14/12/2026) → bannière sombre « Nos rendez-vous » (`id="rendez-vous"` sur la section) avec logo, titre (niveau 2 ; le `<h1>` de la page est en `sr-only` en tête de `<main>`), lien « Nos rendez-vous » et montage « pellicule » des six ciné-clubs (utilitaire `film-perfs`) → **« Nos Xtras »** (`id="xtras"`) : Quadrature du Cercle et Stages d'été, en rangées photo et texte alternées → lettre d'info sur fond sombre → pied de page clair (partenaires, contact).
- **Menu** (décision du porteur du projet) : Accueil (`/`), À l'affiche, Nos prochains rendez-vous, Nos rendez-vous, Nos Xtras, Archive, Contact, dans l'ordre de la page. « Nos prochains rendez-vous » mène aux films à venir en cartes affiche (`id="prochains-rendez-vous"`, ancienne « Prochainement »). « Nos rendez-vous » mène à la bannière et sa pellicule des ciné-clubs (`id="rendez-vous"`). « Nos Xtras » mène à la section Quadrature du Cercle et Stages d'été (`id="xtras"`). Chaque lien a sa propre infobulle et, en mobile, sa propre description. « Archive » pointe sur `#` en attendant son contenu, sans infobulle ni description ; à compléter quand la page existera.
- **Phrase d'introduction :** un seul `<p>` en trois temps, sur blanc, fermé par un filet fin. L'ouverture « Depuis plus de 25 ans, » en Oswald 600 `brand-800` (36 à 60px ; à partir de `lg`, à gauche sur trois lignes, séparée du reste par un filet vertical), le corps en Inter `zinc-800` (20 à 22px), la chute « mais pas uniquement… ! » sur sa ligne en Oswald 500 `rouge-600`. Pas de sur-titre, pas de fond coloré. Elle doit rester courte : la grille doit apparaître dans le premier écran. La marge haute de la section de la grille a été réduite pour cela (`pt-12 sm:pt-16`).
- **Pellicule des ciné-clubs** (décision du porteur du projet, 12/11/2026 : version « avec l'extrait » retenue) : six cases, dans l'ordre CinéAnimés, CinéSéniors, Midis-docus, Ciné-débats, CinéScolaires, CinéXtra. Chaque case est un lien entier (`href="#"` en attendant les pages) : photo en 3:2, titre en Oswald, extrait d'une phrase en `text-base` `zinc-300` sur `nuit-950`. Une colonne en mobile, deux à partir de `sm`, trois à partir de `lg`. Les textes viennent du porteur du projet (celui du CinéXtra a été raccourci à sa demande). Les photos sont provisoires, faute de photos attitrées ; à remplacer quand elles existeront.
- **Grille de la semaine :** `<table>` sémantique à partir de `md` (films en colonnes avec affiche et titre sur fond rouge, jours en lignes, colonnes alternées `rouge-50`, première colonne collante, `tabular-nums`) ; sous `md`, liste par jour avec horaires en rouge et étiquettes en pastille. En Laravel, elle sera générée à partir des dates de diffusion des films.
- **Formes :** rayons `rounded-lg` (boutons, champs) et `rounded-2xl` (cartes, blocs), contours en `ring-1`, halo bleu flouté dans les zones sombres.

### Mise à niveau d'accessibilité (10/11/2026)

À la demande du porteur du projet, la maquette a été ramenée à la cible de [PRODUCT.md](PRODUCT.md). Ces réglages font partie du design ; ne pas revenir en arrière en le portant.

- **Polices auto-hébergées** (Inter et Oswald variables, sous-ensemble latin). Aucun appel à rsms.me, Google Fonts ni Bunny Fonts.
- **Échelle de texte relevée** dans `@theme` : `text-sm` = 16px, `text-base` = 18px, `text-lg` = 20px, `text-xl` = 22px. Une phrase à lire est en `text-base` au moins ; `text-sm` est réservé aux libellés.
- **Contrastes :** le texte secondaire sur clair est en `zinc-600` (plus de `zinc-500`), sur sombre en `zinc-300` ; le bouton principal est en `brand-600` (le blanc sur `brand-500` ne passait pas).
- **Textes alternatifs des affiches :** descriptifs dans les cartes « Nos prochains rendez-vous ». Dans l'en-tête de la grille, la miniature garde volontairement `alt=""` : le titre du film est écrit juste en dessous, et un lecteur d'écran répète l'en-tête de colonne à chaque case.
- **Bouton du menu mobile :** 48px de côté, avec un contour de focus.
