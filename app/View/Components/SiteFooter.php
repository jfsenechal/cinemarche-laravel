<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Models\Partner;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Pied de page du site public : partenaires (gérés dans le back-office) et contact.
 */
final class SiteFooter extends Component
{
    public function render(): View
    {
        return view('components.site-footer', [
            'partners' => Partner::query()->orderBy('position')->get(),
        ]);
    }
}
