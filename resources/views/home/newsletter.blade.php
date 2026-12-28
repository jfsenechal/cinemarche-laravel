<section id="lettre" aria-labelledby="lettre-titre" class="scroll-mt-20 pb-16 sm:pb-24">
  <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
    <div class="relative overflow-hidden rounded-2xl bg-nuit-950 p-8 sm:p-12 lg:p-16">
      <div
        class="pointer-events-none absolute -right-32 -bottom-32 size-96 rounded-full bg-brand-500/20 blur-3xl"
        aria-hidden="true"
      ></div>

      <div class="relative grid gap-x-8 gap-y-10 lg:grid-cols-2 lg:items-start">
        <div>
          <h2 id="lettre-titre" class="max-w-[30ch] font-display text-3xl font-semibold text-white text-balance sm:text-4xl">
            La lettre d'info Cinémarche
          </h2>
          <p class="mt-4 max-w-[56ch] text-lg text-pretty text-zinc-300 sm:text-base">
            Le programme de la semaine, les séances thématiques et les avant-premières, une
            fois par semaine dans votre boîte mail.
          </p>
        </div>

        <form id="lettre-form" action="{{ route('newsletter.store') }}" method="post" class="grid gap-y-6">
          @csrf
          <fieldset class="grid gap-y-3">
            <legend class="text-base font-medium text-white">Je souhaite</legend>
            <div class="flex items-center gap-x-3">
              <span class="flex h-lh items-center text-base sm:text-sm">
                <span class="group inline-grid size-5 grid-cols-1 sm:size-4">
                  <input
                    type="radio"
                    id="lettre-inscription"
                    name="action"
                    value="inscription"
                    @checked(old('action', 'inscription') === 'inscription')
                    class="col-start-1 row-start-1 appearance-none rounded-full border border-white/20 bg-white/5 checked:border-brand-400 checked:bg-brand-400 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-300 disabled:border-white/5 disabled:bg-white/10 forced-colors:appearance-auto"
                  />
                  <span
                    class="pointer-events-none col-start-1 row-start-1 size-[round(down,40%,1px)] self-center justify-self-center rounded-full bg-nuit-950 group-not-has-checked:opacity-0 group-has-disabled:bg-white/25"
                  ></span>
                </span>
              </span>
              <label for="lettre-inscription" class="text-base text-zinc-200 sm:text-sm">M'inscrire à la lettre d'info</label>
            </div>
            <div class="flex items-center gap-x-3">
              <span class="flex h-lh items-center text-base sm:text-sm">
                <span class="group inline-grid size-5 grid-cols-1 sm:size-4">
                  <input
                    type="radio"
                    id="lettre-desinscription"
                    name="action"
                    value="desinscription"
                    @checked(old('action') === 'desinscription')
                    class="col-start-1 row-start-1 appearance-none rounded-full border border-white/20 bg-white/5 checked:border-brand-400 checked:bg-brand-400 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-300 disabled:border-white/5 disabled:bg-white/10 forced-colors:appearance-auto"
                  />
                  <span
                    class="pointer-events-none col-start-1 row-start-1 size-[round(down,40%,1px)] self-center justify-self-center rounded-full bg-nuit-950 group-not-has-checked:opacity-0 group-has-disabled:bg-white/25"
                  ></span>
                </span>
              </span>
              <label for="lettre-desinscription" class="text-base text-zinc-200 sm:text-sm">Me désinscrire</label>
            </div>
          </fieldset>

          <div class="grid gap-y-2">
            <label for="lettre-email" class="text-base font-medium text-white sm:text-sm">Adresse e-mail</label>
            <div class="flex flex-wrap items-center gap-3">
              <input
                type="email"
                id="lettre-email"
                name="email"
                required
                autocomplete="email"
                placeholder="vous@exemple.be"
                value="{{ old('email') }}"
                @error('email') aria-invalid="true" aria-describedby="lettre-email-erreur" autofocus @enderror
                class="w-full min-w-0 max-w-xs rounded-lg bg-white/5 px-3 py-2.5 text-base text-white ring-1 ring-white/15 placeholder:text-zinc-400 focus-visible:outline-2 focus-visible:-outline-offset-1 focus-visible:outline-brand-300 sm:py-2"
              />
              <button
                type="submit"
                class="shrink-0 rounded-lg bg-white px-3 py-2.5 text-base font-medium text-nuit-950 hover:bg-brand-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-300 sm:py-2"
              >
                Valider
              </button>
            </div>
            @error('email')
              <p id="lettre-email-erreur" class="max-w-[56ch] text-base text-pretty text-rouge-200">{{ $message }}</p>
            @enderror
          </div>

          <p
            id="lettre-statut"
            role="status"
            class="max-w-[56ch] rounded-lg bg-white/5 px-4 py-3 text-base text-pretty text-white ring-1 ring-white/15 empty:hidden"
          >{{ session('newsletter_status') }}</p>

          <p class="max-w-[56ch] text-base text-pretty text-zinc-300">
            Votre adresse sert uniquement à l'envoi de la lettre d'info. Nous vous écrivons
            d'abord pour confirmer votre demande ; vous pouvez vous désinscrire à tout moment.
          </p>
        </form>
      </div>
    </div>
  </div>
</section>
