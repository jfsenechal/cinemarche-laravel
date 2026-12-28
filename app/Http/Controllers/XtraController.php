<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Contracts\View\View;

final class XtraController extends Controller
{
    /**
     * La page d'un Xtra (Quadrature du Cercle, Stages d'été…) : sa présentation et ses médias.
     */
    public function show(Article $xtra): View
    {
        return view('xtras.show', ['xtra' => $xtra]);
    }
}
