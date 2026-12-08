<?php

use App\Models\Category;
use App\Models\Copy;
use App\Models\Game;
use Database\Seeders\LegacyGamesSeeder;
use Database\Seeders\TestDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('imports the 716 games of the old software with their category and loan count', function () {
    $this->seed(LegacyGamesSeeder::class);

    expect(Game::count())->toBe(716)
        ->and(Category::count())->toBe(16)
        ->and(Game::whereNull('category_id')->count())->toBe(0)
        ->and((int) Game::sum('legacy_loans_count'))->toBe(4538)
        ->and(Game::where('legacy_loans_count', 0)->count())->toBe(144);
});

it('keeps the most borrowed game and its figures', function () {
    $this->seed(LegacyGamesSeeder::class);

    $game = Game::where('title', 'My first Animal train')->sole();

    expect($game->legacy_loans_count)->toBe(44)
        ->and($game->category->label)->toBe('Construction magnétique');
});

it('writes the old "DEGUISEMENTS" category with a normal label', function () {
    $this->seed(LegacyGamesSeeder::class);

    expect(Category::where('label', 'DEGUISEMENTS')->exists())->toBeFalse()
        ->and(Category::where('label', 'Déguisements')->sole()->games()->count())->toBe(7);
});

it('has clean titles: trimmed, single-spaced and never empty', function () {
    $this->seed(LegacyGamesSeeder::class);

    foreach (Game::pluck('title') as $title) {
        expect($title)->not->toBe('')
            ->and($title)->toBe(trim(preg_replace('/\s+/', ' ', $title)));
    }
});

it('merged the duplicated games and added up their loans', function () {
    $this->seed(LegacyGamesSeeder::class);

    // "Peche à la ligne" (9) + "Pêche à la ligne" (4), "Déblok!" (8) + "Déblok !" (6), "Memo-mime" (5) + "Mémo-Mime" (1)
    expect(Game::where('title', 'Pêche à la ligne')->sole()->legacy_loans_count)->toBe(13)
        ->and(Game::where('title', 'Déblok!')->sole()->legacy_loans_count)->toBe(14)
        ->and(Game::where('title', 'Memo-mime')->sole()->legacy_loans_count)->toBe(6)
        ->and(Game::where('title', 'Peche à la ligne')->exists())->toBeFalse()
        ->and(Game::where('title', 'Déblok !')->exists())->toBeFalse()
        ->and(Game::where('title', 'Mémo-Mime')->exists())->toBeFalse()
        ->and(Game::where('title', 'like', 'BIOVIVA%')->count())->toBe(1)
        ->and(Game::where('title', 'like', 'TRIVIAL PURSUIT%genus 2')->count())->toBe(1);
});

it('has no duplicated title left, apart from the nameless "Joujouthèque n°" records', function () {
    $this->seed(LegacyGamesSeeder::class);

    $normalize = fn (string $title) => Str::of($title)->lower()->replace(["'", '’'], '')->ascii()
        ->replaceMatches('/[^a-z0-9]+/', ' ')->trim()->toString();

    $duplicated = Game::pluck('title')
        ->groupBy($normalize)
        ->filter(fn ($titles) => $titles->count() > 1)
        ->keys()
        ->all();

    // To be sorted out by hand once the boxes are labelled.
    expect($duplicated)->toBe(['joujoutheque n']);
});

it('does not import the catalog twice', function () {
    $this->seed(LegacyGamesSeeder::class);
    $this->seed(LegacyGamesSeeder::class);

    expect(Game::count())->toBe(716);
});

it('is what the demo seeder uses, so migrate:fresh --seed gets the loan counts', function () {
    $this->seed(TestDataSeeder::class);

    expect(Game::count())->toBe(716)
        ->and((int) Game::sum('legacy_loans_count'))->toBe(4538)
        ->and(Copy::count())->toBeGreaterThan(0);
});

it('still lets a copy be created for an imported game', function () {
    $this->seed(LegacyGamesSeeder::class);

    $copy = Copy::factory()->create(['game_id' => Game::first()->id, 'barcode' => 'LUDO-0001']);

    expect($copy->game->legacy_loans_count)->toBeInt();
});

it('feeds the BoardGameGeek command from the same catalog', function () {
    Http::fake(['*' => Http::response('<items total="0"></items>')]);

    $report = storage_path('app/bgg-game-data.json');
    File::delete($report);

    $this->artisan('games:fetch-bgg-data', ['--limit' => 3, '--delay' => 0])
        ->expectsOutputToContain('Found 3 games')
        ->assertSuccessful();

    $results = json_decode(file_get_contents($report), true);
    File::delete($report);

    expect(LegacyGamesSeeder::rows())->toHaveCount(716)
        ->and($results)->toHaveCount(3)
        ->and($results[0])->toMatchArray(['title' => 'My first Animal train', 'category' => 'Construction magnétique']);
});
