@props(['medias'])

@php
    // Chaque média : {file, description}. La description est le texte alternatif d'une photo,
    // le titre du lien d'un document.
    $medias = collect($medias ?? [])->filter(fn (array $media): bool => filled($media['file'] ?? null));
    $isPdf = fn (array $media): bool => mb_strtolower(pathinfo($media['file'], PATHINFO_EXTENSION)) === 'pdf';
    $documents = $medias->filter($isPdf)->values();
    $photos = $medias->reject($isPdf)->values();
@endphp

{{-- Médias joints à un article : les PDF à télécharger, puis les photos --}}
@if ($documents->isNotEmpty())
    <ul role="list" class="mt-10 grid max-w-[65ch] gap-y-3">
        @foreach ($documents as $document)
            <li>
                <a href="{{ Storage::disk('public')->url($document['file']) }}" class="text-base font-medium text-brand-800 underline underline-offset-4 hover:text-brand-900" download>
                    @if (filled($document['description'] ?? null))
                        {{ $document['description'] }}
                    @else
                        {{-- Document enregistré avant les descriptions : son nom de fichier est tiré au hasard, on le numérote --}}
                        Télécharger le document{{ $documents->count() > 1 ? ' '.$loop->iteration : '' }}
                    @endif
                    <span class="text-zinc-600">(PDF)</span>
                </a>
            </li>
        @endforeach
    </ul>
@endif

@if ($photos->isNotEmpty())
    <ul role="list" data-reveal class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($photos as $photo)
            <li>
                <img src="{{ Storage::disk('public')->url($photo['file']) }}" alt="{{ $photo['description'] ?? '' }}" class="rideau aspect-3/2 w-full rounded-2xl object-cover ring-1 ring-zinc-950/10" loading="lazy" decoding="async" />
            </li>
        @endforeach
    </ul>
@endif
