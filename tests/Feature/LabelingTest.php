<?php

use App\Livewire\Labeling;
use App\Models\Category;
use App\Models\Copy;
use App\Models\Family;
use App\Models\Game;
use App\Models\Loan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('is reachable without logging in', function () {
    $this->get('/etiquetage')->assertOk()->assertSeeLivewire(Labeling::class);
});

it('normalizes a short number and registers a copy for the chosen game', function () {
    $game = Game::factory()->create(['title' => 'Qwirkle']);

    Livewire::test(Labeling::class)
        ->call('scan', '526')
        ->assertSet('barcode', 'LUDO-0526')
        ->assertSet('existingCopyId', null)
        ->call('register', $game->id)
        ->assertSet('barcode', null)
        ->assertSet('messageType', 'success');

    expect(Copy::where('barcode', 'LUDO-0526')->value('game_id'))->toBe($game->id);
});

it('rejects codes that are not a ludothèque label', function () {
    Livewire::test(Labeling::class)
        ->call('scan', 'hello')
        ->assertSet('barcode', null)
        ->assertSet('messageType', 'error');

    expect(Copy::count())->toBe(0);
});

it('finds games ignoring accents, case and punctuation', function () {
    Game::factory()->create(['title' => 'La danse des œufs']);
    Game::factory()->create(['title' => "Time's up ! Kids"]);
    Game::factory()->create(['title' => 'Qwirkle']);

    Livewire::test(Labeling::class)
        ->call('scan', '1')
        ->set('search', 'DANSE oeufs')
        ->assertSee('La danse des œufs')
        ->assertDontSee('Qwirkle')
        ->set('search', 'times up')
        ->assertSee("Time's up ! Kids");
});

it('shows the category and existing copy count in the results', function () {
    $game = Game::factory()->create([
        'title' => 'Dobble',
        'category_id' => Category::create(['label' => 'Observation'])->id,
    ]);
    Copy::factory()->create(['game_id' => $game->id, 'barcode' => 'LUDO-0001']);

    Livewire::test(Labeling::class)
        ->call('scan', '2')
        ->set('search', 'dobble')
        ->assertSee('Observation')
        ->assertSee('1 exemplaire');
});

it('detects an already registered label and lets the game be changed without duplicating it', function () {
    $wrong = Game::factory()->create(['title' => 'Mauvais jeu']);
    $right = Game::factory()->create(['title' => 'Bon jeu']);
    $copy = Copy::factory()->create(['game_id' => $wrong->id, 'barcode' => 'LUDO-0042']);

    Livewire::test(Labeling::class)
        ->call('scan', 'LUDO-0042')
        ->assertSet('existingCopyId', $copy->id)
        ->assertSee('déjà enregistrée')
        ->call('changeGame')
        ->call('register', $right->id)
        ->assertSet('barcode', null);

    expect(Copy::count())->toBe(1)
        ->and($copy->fresh()->game_id)->toBe($right->id);
});

it('creates a new game with its category and registers the copy', function () {
    $category = Category::create(['label' => 'Stratégie']);

    Livewire::test(Labeling::class)
        ->call('scan', '7')
        ->set('search', 'Nouveau jeu')
        ->call('startCreatingGame')
        ->assertSet('newTitle', 'Nouveau jeu')
        ->set('newCategoryId', $category->id)
        ->call('createGame')
        ->assertHasNoErrors();

    $game = Game::where('title', 'Nouveau jeu')->firstOrFail();

    expect($game->category_id)->toBe($category->id)
        ->and(Copy::where('barcode', 'LUDO-0007')->value('game_id'))->toBe($game->id);
});

it('requires a title to create a game', function () {
    Livewire::test(Labeling::class)
        ->call('scan', '7')
        ->call('startCreatingGame')
        ->set('newTitle', '')
        ->call('createGame')
        ->assertHasErrors(['newTitle' => 'required']);

    expect(Game::count())->toBe(0)->and(Copy::count())->toBe(0);
});

it('lets a fresh copy without loans be undone', function () {
    $copy = Copy::factory()->create(['game_id' => Game::factory()->create()->id, 'barcode' => 'LUDO-0010']);

    Livewire::test(Labeling::class)->call('removeCopy', $copy->id);

    expect(Copy::count())->toBe(0);
});

it('refuses to undo a copy that has been loaned', function () {
    $copy = Copy::factory()->create(['game_id' => Game::factory()->create()->id, 'barcode' => 'LUDO-0011']);
    $loan = Loan::factory()->create(['family_id' => Family::factory()->create()->id]);
    $loan->copies()->attach($copy);

    Livewire::test(Labeling::class)
        ->call('removeCopy', $copy->id)
        ->assertSet('messageType', 'error');

    expect(Copy::count())->toBe(1);
});

it('refuses to undo a copy registered more than a day ago', function () {
    $copy = Copy::factory()->create([
        'game_id' => Game::factory()->create()->id,
        'barcode' => 'LUDO-0012',
        'created_at' => now()->subDays(2),
    ]);

    Livewire::test(Labeling::class)->call('removeCopy', $copy->id);

    expect(Copy::count())->toBe(1);
});

it('normalizes barcodes the same way the loan scanner does', function () {
    expect(Copy::normalizeBarcode('526'))->toBe('LUDO-0526')
        ->and(Copy::normalizeBarcode(' ludo-0526 '))->toBe('LUDO-0526')
        ->and(Copy::normalizeBarcode('ABC'))->toBe('ABC');
});
