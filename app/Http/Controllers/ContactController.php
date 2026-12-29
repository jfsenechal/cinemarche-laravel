<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Contracts\View\View;

final class ContactController extends Controller
{
    /**
     * La page de contact : l'article dont le slug est « contact », rédigé dans le back-office.
     */
    public function __invoke(): View
    {
        $article = Article::query()->where('slug', Article::CONTACT)->firstOrFail();

        return view('contact', ['article' => $article]);
    }
}
