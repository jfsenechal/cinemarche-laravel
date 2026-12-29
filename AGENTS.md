# AGENTS

Site officiel de **Cinémarche ASBL**, la salle de cinéma d'art et d'essai et culturelle de Marche-en-Famenne (partenaires : MCFA, Tiroir des Saveurs, CineXtra). Interface et contenus en français.

## L'application

**Laravel 13 / PHP 8.5 / Filament 5**, à partir du starter kit *Larament*.

- **Back-office** Filament sur `/admin` (`app/Providers/Filament/AdminPanelProvider.php`) : gestion des contenus du site. Panel en SPA, double authentification par application, thème Vite `resources/css/filament/admin/theme.css`.
- **Site public** en Blade (`resources/views/`), Tailwind CSS v4 via Vite (`resources/css/app.css`, `resources/js/app.js`). Il doit reprendre la maquette de `data/cinedesign/` (voir plus bas).
- **Modèle de contenu :** brief dans `data/prompt.txt`, plan détaillé (Filament Blueprint) dans [blueprints/cinemarche.md](blueprints/cinemarche.md), avec ses décisions de domaine. Simplifié à la demande du porteur du projet (15/12/2026) :
  - `Category` : rubrique commune aux films et aux articles (trait `HasCategory`, scope `inCategory($slug)`). Trois rubriques d'origine, créées par la migration et retrouvées par leur slug (constantes de `Category`) : `prochains-rendez-vous` (films à mettre en avant), `rendez-vous` (ciné-clubs), `xtras`. Leur nom se modifie, pas leur slug.
  - Le slug (films, articles, catégories) n'est pas dans les formulaires : le trait `HasSlug` le génère à la création, unique, et il ne change plus ensuite.
  - `Article` : tout le contenu rédactionnel, ciné-clubs et Xtras compris (il n'y a plus de modèles `CineClub` ni `Xtra`). Ordre d'affichage dans `position`. Pas de brouillon ni de date de publication (`published_at` supprimé le 18/12/2026).
  - `Film`, lié au plus à un ciné-club (`cine_club_id`, relation `cineClub()` : un article de la rubrique `rendez-vous`) pour toutes ses séances, avec ses `Screening` (séance : date-heure, lieu, mention facultative ; sans lien avec un article), saisies dans le formulaire du film, sans ressource à part.
  - `Venue`, `Person`, `Genre`, `Partner`. Réalisateurs et acteurs partagent le pivot `film_person` (colonne `role`, enum `FilmRole`).
  - La semaine de programmation va du mercredi au mardi (`Screening::cinemaWeekBounds()`). Fichiers sur le disque `public`, chaque image de couverture avec son texte alternatif (`cover_alt`). Champs communs aux contenus : `app/Filament/Forms/ContentFields.php`.
- **Données de départ :** `php artisan db:seed --class=SiteContentSeeder` (lieux, articles des six ciné-clubs et des Xtras, partenaires repris de la maquette ; relançable sans doublon).

**État du projet :** le back-office est en place (ressources ci-dessus, testées). Le site public est commencé (28/12/2026) : la page d'accueil reprend la maquette v2 (`HomeController`, vue `home.blade.php` et ses sections dans `resources/views/home/`, gabarit `x-layouts.site` avec `x-site-header` et `x-site-footer`). La grille vient de `CinemaWeekService` (semaine en cours ; lieu cité seulement s'il n'est pas celui de la majorité des séances). « Nos prochains rendez-vous » = films de la rubrique `prochains-rendez-vous` encore à venir ou sans séance, par prochaine séance. Ciné-clubs et Xtras = articles de leur rubrique, par `position`. Fiche d'un film sur `/films/{slug}` (`FilmController`, vue `films/show.blade.php`), liée depuis la grille et les cartes ; le site affiche le titre français s'il existe (`$film->display_title`), le titre original en dessous. Texte riche du back-office : composant `x-rich-text` (nettoyé au rendu). Page d'un ciné-club sur `/rendez-vous/{slug}` (`CineClubController`, vue `cine-clubs/show.blade.php`) : seul un article de la rubrique `rendez-vous` y répond (liaison `cineClub` dans `routes/web.php`, donc `route('cine-clubs.show', $article->slug)`). Elle liste les séances à venir des films du ciné-club (`Article::films()`), ces films en cartes (`x-film-card`), puis la description et les médias (PDF à télécharger, photos). Page d'un Xtra sur `/xtras/{slug}` (`XtraController`, vue `xtras/show.blade.php`, liaison `xtra`), liée depuis sa rangée de l'accueil. En-tête et médias communs aux deux pages d'article : composants `x-article-header` et `x-article-medias`. Pour un Xtra, le résumé (`excerpt`) sert de chapeau et la description ne le répète pas (`x-rich-text :lead="false"`). Archive sur `/archive` (`ArchiveController`, vue `archive.blade.php`) : les films dont toutes les séances sont passées, par année, de la dernière séance la plus récente à la plus ancienne, 24 par page ; la fiche d'un tel film donne la date de sa dernière séance. Lettre d'info (28/12/2026), reprise du module Mailing list de `data/MailingList` (contacts, `unsubscribed_at`, liens signés, désinscription en un clic, export XLSX) sans ses carnets, partages ni campagnes : modèle `Contact` (statut `ContactStatus`), formulaire de l'accueil → `NewsletterController` (`NewsletterRequest`), double opt-in (lien de confirmation valable `Contact::CONFIRMATION_DAYS` jours, e-mails `ConfirmSubscriptionMail` / `ConfirmUnsubscriptionMail` mis en file d'attente), même réponse que l'adresse soit connue ou non, ressource Filament « Lettre d'info » (filtre par statut, désinscription, export XLSX). Envoi des lettres (28/12/2026), repris des e-mails du module (sans expéditeurs, signatures ni pièces jointes) : modèles `Newsletter` (statut `NewsletterStatus`) et `NewsletterRecipient` (statut `RecipientStatus`), ressource Filament « Envois » (groupe « Lettre d'info », avec « Abonnés ») : rédaction, aperçu envoyé à une adresse, envoi, relance d'un envoi incomplet, duplication ; une lettre envoyée ne se modifie plus. `NewsletterSendingService` fige la liste des abonnés au premier envoi et met une tâche `SendNewsletterJob` par destinataire dans un lot (`job_batches`), étalées selon `config/newsletter.php` (`NEWSLETTER_PER_WINDOW` e-mails toutes les `NEWSLETTER_WINDOW_MINUTES` minutes) ; un contact désinscrit entre-temps est sauté. Une lettre peut ajouter sous son texte le programme d'une semaine (`programme_week`, le mercredi ; la semaine en cours et les trois suivantes au choix) : liste par jour des séances, puis « Les films de la semaine », chaque film une fois avec son affiche entière, ses crédits et son résumé (l'affiche passe au-dessus du texte sur téléphone), lus par `CinemaWeekService` au moment de l'envoi (vue `mail/newsletter/programme`). `NewsletterMail` (vue `mail/newsletter/letter`) porte le lien de désinscription du contact et l'en-tête `List-Unsubscribe` en un clic. Il faut un worker de file d'attente en production. Photos des films (`photos`) et médias des articles (`medias`) : une liste JSON de `{file, description}`, saisie par `ContentFields::gallery()` (répéteur, description facultative) ; la description est le texte alternatif d'une photo, le titre du lien d'un PDF (un PDF plus ancien, sans description, reste « Télécharger le document n »). Import TMDB (28/12/2026) : bouton « Rechercher sur TMDB » dans la section « Film » du formulaire, visible si `TMDB_TOKEN` est défini (`config/tmdb.php`) ; `TmdbService` pré-remplit titres, synopsis, réalisateurs, acteurs, genres (créés s'ils manquent), pays en français, durée, année, affiche et photos (téléchargées sur le disque `public`), sans enregistrer ; textes alternatifs et descriptions des photos restent à écrire. ISAN écarté : API réservée aux membres.
- **Photos provisoires des articles :** dans `database/seeders/images/` (nommées par slug) ; `SiteContentSeeder` les copie sur le disque `public` pour les articles sans couverture, et recopie celles dont le fichier a disparu. Polices dans `resources/fonts/` (servies par Vite), logos dans `public/images/`.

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
- **[DESIGN.md](DESIGN.md)** : système visuel de la v2, extrait du code le 10/11/2026 : palette, typographie, mise en page, composants, do's and don'ts. Fait autorité avec la maquette. Depuis le 29/12/2026, DESIGN.md n'en est plus que le résumé (tokens, règles, liste des composants) : le texte complet, à lire pour le détail d'une section, est dans `.impeccable/design-full.md`. Son complément pour les outils est `.impeccable/design.json`.

En résumé, pour ne pas avoir à deviner :

- **La page d'accueil est le produit.** Le design porte l'identité, il ne se contente pas de servir un outil.
- **Public prioritaire : le public local large, séniors inclus.** Cible d'accessibilité : WCAG 2.2 AA partout, texte courant poussé à AAA (contraste ≥ 7:1), corps à 18px minimum, zoom 200 % sans casse.
- **Personnalité : chaleureux, exigeant, voisin.** On dit « nous », on donne les détails concrets, on ne fait pas de promotion.
- **Anti-références (les quatre) :** site institutionnel communal, multiplexe commercial, plateforme de streaming, template SaaS lisse.
- **Composant signature : la grille de programmation hebdomadaire**, en `<table>` sémantique. Jamais une image.
- **Ressources de la maquette :** brief d'origine dans `data/cinedesign/data/prompt-init.txt` ; images préparées (logos, photos, affiches) dans `data/cinedesign/assets/img/` ; polices dans `data/cinedesign/assets/fonts/` ; textes des Xtras dans `data/cinedesign/data/xtras.txt` ; photos du lieu dans `data/cinedesign/data/cine/`. Pour le site Laravel, copier ce qui sert dans `public/` ou `resources/`.

## Design retenu : version 2

Dans la maquette : `data/cinedesign/index.html`, tokens dans `data/cinedesign/src/css/app.css`, CSS compilé dans `data/cinedesign/assets/css/app.css`. La version 1 est écartée ; ne pas s'en inspirer.

- **Technique de la maquette :** Tailwind CSS v4 via `@tailwindcss/cli`, HTML statique, un seul petit script `assets/js/app.js` (Échap sur les infobulles ; son message d'attente de la lettre d'info n'est pas repris, l'inscription fonctionne). **En Laravel :** les tokens `@theme`, les `@font-face` et les utilitaires (`film-perfs`…) passent dans `resources/css/app.css`, compilé par Vite ; le script dans `resources/js/app.js`. Pas de framework JS côté public.
- **Couleurs** (définies dans `@theme`) :
  - `brand` : bleu du logo, couleur d'ambiance du site (`brand-500` `#2596be`). Boutons (`brand-600`), liens, focus.
  - `rouge` : rouge du logo (`rouge-600` `#c0161d`). Grille de programmation, sur-titres de section, horaires, étiquettes de séance.
  - `nuit` : noir de salle bleuté (`nuit-950` `#0a1720`). En-tête collant, bannière, bloc lettre d'info.
  - Neutres `zinc` de Tailwind sur fond blanc pour les zones de lecture.
- **Typographie :** Oswald (`font-display`, 500–600) pour les titres, sur-titres et horaires ; Inter variable (`font-sans`) pour le texte courant. Les deux sont auto-hébergées.
- **Structure de la page d'accueil :** en-tête sombre collant avec infobulles (menu `<details>` en mobile) → **phrase d'introduction** (« Depuis plus de 25 ans, … mais pas uniquement… ! », demandée par le porteur du projet le 12/11/2026, texte fourni par lui) → **grille de la semaine juste après** (décision du porteur du projet) → **« Nos prochains rendez-vous »**, les films à venir en cartes affiche (`id="prochains-rendez-vous"`, placée avant la bannière à la demande du porteur du projet le 14/12/2026) → bannière sombre « Nos rendez-vous » (`id="rendez-vous"` sur la section) avec logo, titre (niveau 2 ; le `<h1>` de la page est en `sr-only` en tête de `<main>`), lien « Nos rendez-vous » et montage « pellicule » des six ciné-clubs (utilitaire `film-perfs`) → **« Nos Xtras »** (`id="xtras"`) : Quadrature du Cercle et Stages d'été, en rangées photo et texte alternées → lettre d'info sur fond sombre → pied de page clair (partenaires, contact).
- **Menu** (décision du porteur du projet) : Accueil (`/`), À l'affiche, Nos prochains rendez-vous, Nos rendez-vous, Nos Xtras, Archive, Contact, dans l'ordre de la page. « Nos prochains rendez-vous » mène aux films à venir en cartes affiche (`id="prochains-rendez-vous"`, ancienne « Prochainement »). « Nos rendez-vous » mène à la bannière et sa pellicule des ciné-clubs (`id="rendez-vous"`). « Nos Xtras » mène à la section Quadrature du Cercle et Stages d'été (`id="xtras"`). Chaque lien a sa propre infobulle et, en mobile, sa propre description. « Archive » mène à `/archive` (ajoutée le 28/12/2026). « Contact » mène à `/contact` (`ContactController`, vue `contact.blade.php`, 29/12/2026) : l'article de slug `contact` (`Article::CONTACT`, sans rubrique, créé par `SiteContentSeeder`) ; 404 tant qu'il n'existe pas.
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

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
