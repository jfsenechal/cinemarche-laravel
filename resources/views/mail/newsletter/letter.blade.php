{{-- Lettre d'info : HTML d'e-mail (tableaux, styles en ligne), aux couleurs du site --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $subject }}</title>
    <style>
        .lettre-texte h2 { margin: 32px 0 12px; font-size: 24px; line-height: 1.25; color: #18181b; }
        .lettre-texte h3 { margin: 24px 0 8px; font-size: 20px; line-height: 1.3; color: #c0161d; }
        .lettre-texte p, .lettre-texte ul, .lettre-texte ol { margin: 0 0 16px; }
        .lettre-texte li { margin: 0 0 6px; }
        .lettre-texte a { color: #1a526b; text-decoration: underline; }
        .lettre-texte img { max-width: 100%; height: auto; border-radius: 12px; }
        .lettre-texte blockquote { margin: 0 0 16px; padding: 4px 0 4px 16px; border-left: 3px solid #2596be; color: #3f3f46; }
        .lettre-texte hr { border: 0; border-top: 1px solid #e4e4e7; margin: 24px 0; }
        .lettre-texte table { border-collapse: collapse; width: 100%; margin: 0 0 16px; }
        .lettre-texte td, .lettre-texte th { border: 1px solid #e4e4e7; padding: 8px; text-align: left; vertical-align: top; }
        /* Programme : sur un téléphone, l'affiche passe au-dessus du texte du film */
        @media (max-width: 480px) {
            .programme-affiche, .programme-film { display: block !important; width: 100% !important; }
            .programme-affiche { padding-right: 0 !important; }
        }
    </style>
</head>
<body style="margin: 0; padding: 0; background-color: #f4f4f5;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f5;">
        <tr>
            <td align="center" style="padding: 24px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width: 640px;">
                    <tr>
                        <td style="background-color: #0a1720; border-radius: 16px 16px 0 0; padding: 24px 32px;">
                            <a href="{{ route('home') }}"><img src="{{ asset('images/logo-cinemarche-blue.png') }}" alt="Cinémarche asbl" width="160" style="display: block; width: 160px; max-width: 160px; height: auto; border: 0;"></a>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color: #ffffff; padding: 32px; font-family: Helvetica, Arial, sans-serif; font-size: 18px; line-height: 1.6; color: #27272a;">
                            <h1 style="margin: 0 0 24px; font-size: 28px; line-height: 1.2; color: #18181b;">{{ $subject }}</h1>
                            {{-- Styles du texte riche limités à ce bloc : les tableaux de mise en page du programme n'en héritent pas --}}
                            <div class="lettre-texte">{!! $body !!}</div>
                            @if ($programme)
                                @include('mail.newsletter.programme', ['programme' => $programme])
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color: #ffffff; border-top: 1px solid #e4e4e7; border-radius: 0 0 16px 16px; padding: 24px 32px; font-family: Helvetica, Arial, sans-serif; font-size: 16px; line-height: 1.5; color: #52525b;">
                            <p style="margin: 0 0 8px;"><strong style="color: #27272a;">Cinémarche asbl</strong><br>
                                Chaussée de l'Ourthe 74, 6900 Marche-en-Famenne<br>
                                084/32.73.72 · <a href="mailto:info@cinemarche.be" style="color: #1a526b;">info@cinemarche.be</a></p>
                            <p style="margin: 16px 0 0;">Vous recevez cette lettre parce que vous vous êtes inscrit·e sur notre site.
                                <a href="{{ $unsubscribeUrl }}" style="color: #1a526b;">Se désinscrire</a></p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
