<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Cadence d'envoi
    |--------------------------------------------------------------------------
    | Repris du module Mailing list : la lettre part par lots de "per_window" e-mails toutes les
    | "window_minutes" minutes, étalés dans la fenêtre, pour ne pas saturer le serveur SMTP.
    | window_minutes à 0 : tout part aussitôt.
    */
    'throttle' => [
        'per_window' => (int) env('NEWSLETTER_PER_WINDOW', 50),
        'window_minutes' => (int) env('NEWSLETTER_WINDOW_MINUTES', 5),
    ],
];
