<x-layouts.site
    :title="$xtra->title.' — Cinémarche asbl'"
    :description="filled($xtra->excerpt) ? $xtra->excerpt : null"
    :skip-to="['href' => '#xtra', 'label' => 'Aller au contenu']"
>
    <article id="xtra" aria-labelledby="article-titre" class="scroll-mt-20">
        <x-article-header
            :article="$xtra"
            kicker="Nos Xtras"
            :back-href="route('home').'#xtras'"
            back-label="Nos Xtras"
        />

        @if (filled($xtra->description) || filled($xtra->medias))
            <div class="border-t border-zinc-950/10 py-16 sm:py-24">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    @if (filled($xtra->description))
                        <x-rich-text :content="$xtra->description" :lead="false" class="max-w-[65ch]" />
                    @endif

                    <x-article-medias :medias="$xtra->medias" />
                </div>
            </div>
        @endif
    </article>
</x-layouts.site>
