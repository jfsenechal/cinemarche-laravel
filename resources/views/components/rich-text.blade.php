@props(['content', 'lead' => true])

@use('Filament\Forms\Components\RichEditor\RichContentRenderer')

{{-- Texte saisi dans le back-office, nettoyé au rendu : le premier paragraphe en chapeau (sauf lead=false,
     quand le résumé sert déjà de chapeau), les listes numérotées en étapes --}}
<div {{ $attributes->class('grid gap-y-4 text-base/7 text-pretty text-zinc-600 [&_a]:font-medium [&_a]:text-brand-800 [&_a]:underline [&_a]:underline-offset-4 [&_blockquote]:border-l-2 [&_blockquote]:border-zinc-950/10 [&_blockquote]:pl-5 [&_h2]:mt-4 [&_h2]:font-display [&_h2]:text-2xl [&_h2]:font-medium [&_h2]:text-zinc-900 [&_h3]:mt-2 [&_h3]:font-display [&_h3]:text-xl [&_h3]:font-medium [&_h3]:text-zinc-900 [&_li]:pl-2 [&_li]:text-zinc-800 [&_li]:marker:font-display [&_li]:marker:font-semibold [&_li]:marker:text-brand-800 [&_ol]:mt-2 [&_ol]:grid [&_ol]:list-decimal [&_ol]:gap-y-3 [&_ol]:border-l [&_ol]:border-zinc-950/10 [&_ol]:pl-10 [&_strong]:font-semibold [&_strong]:text-zinc-800 [&_ul]:grid [&_ul]:list-disc [&_ul]:gap-y-2 [&_ul]:pl-6')->class(['[&>p:first-child]:text-lg [&>p:first-child]:text-zinc-800' => $lead]) }}>
    {!! RichContentRenderer::make($content)->toHtml() !!}
</div>
