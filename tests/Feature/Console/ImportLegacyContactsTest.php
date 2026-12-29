<?php

declare(strict_types=1);

use App\Models\Contact;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    config(['database.connections.legacy' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
    DB::purge('legacy');

    Schema::connection('legacy')->create('c4589_knewsusers', function (Blueprint $table): void {
        $table->id();
        $table->string('email');
        $table->string('state', 2);
        $table->dateTime('joined');
    });
    Schema::connection('legacy')->create('c4589_knewsusersextra', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('user_id');
        $table->unsignedBigInteger('field_id');
        $table->string('value');
    });
});

it('imports confirmed legacy subscribers with their names and join date', function () {
    DB::connection('legacy')->table('c4589_knewsusers')->insert([
        ['id' => 1, 'email' => ' Anne.Bauduin@Example.be ', 'state' => '2', 'joined' => '2016-09-01 12:36:01'],
        ['id' => 2, 'email' => 'pending@example.be', 'state' => '1', 'joined' => '2019-05-27 08:51:25'],
        ['id' => 3, 'email' => 'anne.bauduin@example.be', 'state' => '2', 'joined' => '2020-01-01 10:00:00'],
        ['id' => 4, 'email' => 'not-an-email', 'state' => '2', 'joined' => '2020-01-01 10:00:00'],
    ]);
    DB::connection('legacy')->table('c4589_knewsusersextra')->insert([
        ['user_id' => 1, 'field_id' => 1, 'value' => 'Bauduin '],
        ['user_id' => 1, 'field_id' => 2, 'value' => 'Anne'],
    ]);

    $this->artisan('newsletter:import-legacy')->assertSuccessful();

    expect(Contact::query()->count())->toBe(1)
        ->and(Contact::query()->sole())
        ->email->toBe('anne.bauduin@example.be')
        ->last_name->toBe('Bauduin')
        ->first_name->toBe('Anne')
        ->isSubscribed()->toBeTrue()
        ->and(Contact::query()->sole()->confirmed_at->toDateTimeString())->toBe('2016-09-01 12:36:01');
});

it('leaves existing contacts untouched, so it can be run again', function () {
    $unsubscribed = Contact::factory()->unsubscribed()->create(['email' => 'gone@example.be']);
    DB::connection('legacy')->table('c4589_knewsusers')->insert([
        ['id' => 1, 'email' => 'gone@example.be', 'state' => '2', 'joined' => '2016-09-01 12:36:01'],
        ['id' => 2, 'email' => 'new@example.be', 'state' => '2', 'joined' => '2016-09-01 12:36:01'],
    ]);

    $this->artisan('newsletter:import-legacy')->assertSuccessful();
    $this->artisan('newsletter:import-legacy')->assertSuccessful();

    expect(Contact::query()->count())->toBe(2)
        ->and($unsubscribed->fresh()->isSubscribed())->toBeFalse();
});

it('saves nothing on a dry run', function () {
    DB::connection('legacy')->table('c4589_knewsusers')->insert([
        ['id' => 1, 'email' => 'new@example.be', 'state' => '2', 'joined' => '2016-09-01 12:36:01'],
    ]);

    $this->artisan('newsletter:import-legacy', ['--dry-run' => true])->assertSuccessful();

    expect(Contact::query()->count())->toBe(0);
});
