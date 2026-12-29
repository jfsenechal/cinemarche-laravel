<x-layouts.site
    :title="$article->title.' — Cinémarche asbl'"
    :description="filled($article->excerpt) ? $article->excerpt : null"
    :skip-to="['href' => '#page-contact', 'label' => 'Aller au contenu']"
>
    <article id="page-contact" aria-labelledby="article-titre" class="scroll-mt-20">
        <x-article-header
            :article="$article"
            kicker="Contact"
            :back-href="route('home')"
            back-label="Accueil"
        />

        @if (filled($article->description) || filled($article->medias))
            <div class="border-t border-zinc-950/10 py-16 sm:py-24">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    @if (filled($article->description))
                        <x-rich-text :content="$article->description" :lead="blank($article->excerpt)" class="max-w-[65ch]" />
                    @endif

                    <x-article-medias :medias="$article->medias" />
                </div>
            </div>
        @endif
    </article>
</x-layouts.site>
