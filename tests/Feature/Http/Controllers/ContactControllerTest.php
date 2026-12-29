<?php

declare(strict_types=1);

use App\Models\Article;

use function Pest\Laravel\get;

it('shows the contact article', function () {
    Article::factory()->create([
        'title' => 'Contact',
        'slug' => Article::CONTACT,
        'description' => '<p>Chaussée de l’Ourthe 74</p>',
    ]);

    get(route('contact'))
        ->assertOk()
        ->assertSee('<title>Contact — Cinémarche asbl</title>', false)
        ->assertSeeText('Chaussée de l’Ourthe 74');
});

it('returns 404 while the contact article does not exist', function () {
    get(route('contact'))->assertNotFound();
});

it('is linked from the main menu', function () {
    get(route('home'))
        ->assertOk()
        ->assertSee('href="'.route('contact').'"', false);
});
