<?php

use App\Filament\Pages\Scans;
use App\Filament\Resources\Loans\LoanResource;
use App\Filament\Resources\Loans\Pages\CreateLoan;
use App\Models\Copy;
use App\Models\Family;
use App\Models\Game;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('records who registered a loan made from the scan page', function () {
    $marie = User::factory()->create(['name' => 'Marie']);
    $family = Family::factory()->create(['nb_children' => 2]);
    Copy::factory()->create(['game_id' => Game::factory()->create()->id, 'barcode' => 'LUDO-0001']);

    Livewire::actingAs($marie)
        ->test(Scans::class)
        ->call('scan', 'LUDO-0001')
        ->call('addToCart')
        ->set('selectedFamilyId', $family->id)
        ->call('validateLoan');

    $loan = Loan::sole();

    expect($loan->user_id)->toBe($marie->id)
        ->and($loan->user->name)->toBe('Marie');
});

it('attributes the next loan to the new user after switching', function () {
    $marie = User::factory()->create(['name' => 'Marie']);
    $olivier = User::factory()->create(['name' => 'Olivier']);
    $family = Family::factory()->create(['nb_children' => 2]);
    Copy::factory()->create(['game_id' => Game::factory()->create()->id, 'barcode' => 'LUDO-0001']);
    Copy::factory()->create(['game_id' => Game::factory()->create()->id, 'barcode' => 'LUDO-0002']);

    foreach ([[$marie, 'LUDO-0001'], [$olivier, 'LUDO-0002']] as [$user, $barcode]) {
        Livewire::actingAs($user)
            ->test(Scans::class)
            ->call('scan', $barcode)
            ->call('addToCart')
            ->set('selectedFamilyId', $family->id)
            ->call('validateLoan');
    }

    expect(Loan::orderBy('id')->pluck('user_id')->all())->toBe([$marie->id, $olivier->id]);
});

it('shows who handled the loan on its page', function () {
    $marie = User::factory()->create(['name' => 'Marie']);
    $loan = Loan::factory()->create([
        'family_id' => Family::factory()->create()->id,
        'user_id' => $marie->id,
    ]);

    $this->actingAs($marie)
        ->get(LoanResource::getUrl('view', ['record' => $loan]))
        ->assertOk()
        ->assertSee('Géré par')
        ->assertSee('Marie');
});

it('says so when a loan has no recorded user', function () {
    $loan = Loan::factory()->create([
        'family_id' => Family::factory()->create()->id,
        'user_id' => null,
    ]);

    $this->actingAs(User::factory()->create())
        ->get(LoanResource::getUrl('view', ['record' => $loan]))
        ->assertOk()
        ->assertSee('Non renseigné');
});

it('defaults the user to the logged-in one when creating a loan by hand', function () {
    $marie = User::factory()->create(['name' => 'Marie']);

    Livewire::actingAs($marie)
        ->test(CreateLoan::class)
        ->assertSchemaStateSet(['user_id' => $marie->id]);
});

it('keeps the loans of a user who is deleted', function () {
    $olivier = User::factory()->create(['name' => 'Olivier']);
    $loan = Loan::factory()->create([
        'family_id' => Family::factory()->create()->id,
        'user_id' => $olivier->id,
    ]);

    $olivier->delete();

    expect($loan->fresh())->not->toBeNull()
        ->and($loan->fresh()->user_id)->toBeNull();
});
