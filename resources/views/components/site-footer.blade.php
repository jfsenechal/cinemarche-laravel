<footer id="contact" class="scroll-mt-20 border-t border-zinc-950/10 bg-zinc-50">
    <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
        <div class="grid gap-x-8 gap-y-12 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
            <div>
                <a href="{{ route('home') }}" aria-label="Accueil Cinémarche">
                    <img src="{{ asset('images/logo-cinemarche-400.png') }}" alt="Cinémarche asbl" class="h-7 w-auto" width="400" height="129" loading="lazy" decoding="async" />
                </a>
                <p class="mt-6 max-w-[48ch] text-base text-pretty text-zinc-600">
                    Le cinéma d'art et d'essai de Marche-en-Famenne, en partenariat avec la Maison de la
                    Culture Famenne-Ardenne, le Tiroir des Saveurs et le CinéXtra.
                </p>
                <ul role="list" class="mt-6 flex items-center gap-x-5">
                    <li>
                        <a href="https://www.facebook.com/asblCinemarche" class="relative flex text-zinc-600 hover:text-brand-700" target="_blank" rel="noreferrer">
                            <span class="sr-only">Cinémarche sur Facebook</span>
                            <svg viewBox="0 0 24 24" class="size-6 shrink-0 fill-current" aria-hidden="true">
                                <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073Z" />
                            </svg>
                            <span class="absolute top-1/2 left-1/2 size-[max(100%,3rem)] -translate-1/2 pointer-fine:hidden" aria-hidden="true"></span>
                        </a>
                    </li>
                    <li>
                        <a href="https://www.instagram.com/cinemarche_asbl/" class="relative flex text-zinc-600 hover:text-brand-700" target="_blank" rel="noreferrer">
                            <span class="sr-only">Cinémarche sur Instagram</span>
                            <svg viewBox="0 0 24 24" class="size-6 shrink-0 fill-current" aria-hidden="true">
                                <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069ZM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0Zm0 5.838a6.162 6.162 0 1 0 0 12.324 6.162 6.162 0 0 0 0-12.324ZM12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8Zm6.406-11.845a1.44 1.44 0 1 0 0 2.881 1.44 1.44 0 0 0 0-2.881Z" />
                            </svg>
                            <span class="absolute top-1/2 left-1/2 size-[max(100%,3rem)] -translate-1/2 pointer-fine:hidden" aria-hidden="true"></span>
                        </a>
                    </li>
                </ul>
            </div>

            <div class="grid gap-x-8 gap-y-10 sm:grid-cols-2">
                @if ($partners->isNotEmpty())
                    <div>
                        <h2 class="text-base font-medium text-zinc-900">Nos partenaires</h2>
                        <ul role="list" class="mt-4 grid gap-y-3">
                            @foreach ($partners as $partner)
                                <li class="text-base text-zinc-600">
                                    @if (filled($partner->url))
                                        <a href="{{ $partner->url }}" target="_blank" rel="noreferrer" class="hover:text-brand-700">{{ $partner->name }}</a>
                                    @else
                                        {{ $partner->name }}
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div>
                    <h2 class="text-base font-medium text-zinc-900">Contact</h2>
                    <dl class="mt-4 grid gap-y-6">
                        <div>
                            <dt class="text-base font-medium text-zinc-900">Cinémarche asbl</dt>
                            <dd class="mt-1 text-base text-zinc-600">
                                Avec la MCFA et le Tiroir des Saveurs<br />
                                Chaussée de l'Ourthe 74, 6900 Marche-en-Famenne<br />
                                <a href="tel:+3284327372" class="hover:text-brand-700">084/32.73.72</a> ·
                                <a href="tel:+3284327389" class="hover:text-brand-700">084/32.73.89</a><br />
                                <a href="mailto:info@cinemarche.be" class="font-medium text-brand-800 hover:text-brand-900">info@cinemarche.be</a>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-base font-medium text-zinc-900">CinéXtra Marche</dt>
                            <dd class="mt-1 text-base text-zinc-600">Place de l'Étang, 6900 Marche-en-Famenne</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>

        <p class="mt-12 border-t border-zinc-950/10 pt-8 text-base text-zinc-600">
            © {{ now()->year }} Cinémarche asbl. Tous droits réservés.
        </p>
    </div>
</footer>
