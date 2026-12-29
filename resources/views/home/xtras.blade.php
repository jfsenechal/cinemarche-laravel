<section id="xtras" aria-labelledby="xtras-titre" class="scroll-mt-20 py-16 sm:py-24">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <p class="font-display text-lg font-medium text-rouge-600 sm:text-base">Nos Xtras</p>
        <h2 id="xtras-titre" class="mt-2 max-w-[35ch] font-display text-3xl font-semibold text-balance text-zinc-900 sm:text-4xl">
            En dehors des séances
        </h2>
        <p class="mt-4 max-w-[56ch] text-lg text-pretty text-zinc-600 sm:text-base">
            Nous faisons aussi circuler les films, et nous en faisons fabriquer.
        </p>

        <div class="mt-12 grid gap-y-16">
            @foreach ($xtras as $xtra)
                {{-- Rangées photo et texte alternées --}}
                <article aria-labelledby="xtra-{{ $xtra->slug }}" data-reveal class="grid gap-x-12 gap-y-6 lg:grid-cols-12 lg:items-center">
                    @if ($xtra->cover_url)
                        <img
                            src="{{ $xtra->cover_url }}"
                            alt="{{ $xtra->cover_alt }}"
                            loading="lazy"
                            decoding="async"
                            @class(['rideau aspect-3/2 w-full rounded-2xl object-cover ring-1 ring-zinc-950/10 lg:col-span-7', 'lg:order-2' => $loop->even])
                        />
                    @endif
                    <div @class(['lg:col-span-5', 'lg:order-1' => $loop->even, 'lg:col-span-12' => ! $xtra->cover_url])>
                        <h3 id="xtra-{{ $xtra->slug }}" class="font-display text-3xl font-medium text-zinc-900">{{ $xtra->title }}</h3>
                        @if (filled($xtra->excerpt))
                            <p class="mt-4 max-w-[56ch] text-lg text-pretty text-zinc-800">{{ $xtra->excerpt }}</p>
                        @endif
                        @if (filled($xtra->description))
                            <x-rich-text :content="$xtra->description" :lead="false" class="mt-4 max-w-[56ch]" />
                        @endif
                        <p class="mt-6">
                            <a href="{{ route('xtras.show', $xtra->slug) }}" class="group text-base font-medium text-brand-800 hover:text-brand-900">
                                Tout savoir sur {{ $xtra->title }} <span aria-hidden="true" class="inline-block motion-safe:transition-transform motion-safe:duration-200 motion-safe:group-hover:translate-x-1">→</span>
                            </a>
                        </p>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
