@props(['article', 'kicker', 'backHref', 'backLabel'])

{{-- En-tête d'une page d'article (ciné-club, Xtra) : retour vers sa section de l'accueil, titre, chapeau, photo --}}
<div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 pt-8 sm:px-6 sm:pt-12 lg:px-8">
    <a href="{{ $backHref }}" class="group text-base font-medium text-brand-800 hover:text-brand-900">
        <span aria-hidden="true" class="inline-block motion-safe:transition-transform motion-safe:duration-200 motion-safe:group-hover:-translate-x-1">←</span> {{ $backLabel }}
    </a>
    <x-admin-edit-link :href="\App\Filament\Resources\Articles\ArticleResource::getUrl('edit', ['record' => $article])" />
</div>

<div class="mx-auto mt-8 grid max-w-7xl gap-x-12 gap-y-10 px-4 pb-16 sm:px-6 sm:pb-24 lg:grid-cols-12 lg:items-center lg:px-8">
    <div @class(['lg:col-span-5' => $article->cover_url, 'lg:col-span-12' => ! $article->cover_url])>
        <p class="font-display text-lg font-medium text-rouge-600 sm:text-base">{{ $kicker }}</p>
        <h1 id="article-titre" class="mt-2 font-display text-4xl font-semibold text-balance text-zinc-900 sm:text-5xl">{{ $article->title }}</h1>
        @if (filled($article->excerpt))
            <p class="mt-6 max-w-[56ch] text-lg text-pretty text-zinc-800 sm:text-xl">{{ $article->excerpt }}</p>
        @endif
    </div>
    @if ($article->cover_url)
        <img src="{{ $article->cover_url }}" alt="{{ $article->cover_alt }}" class="mise-au-point aspect-3/2 w-full rounded-2xl object-cover ring-1 ring-zinc-950/10 lg:col-span-7" fetchpriority="high" />
    @endif
</div>
