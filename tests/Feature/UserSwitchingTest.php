<?php

use App\Filament\Auth\SelectUser;
use App\Filament\Widgets\UserSwitcher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('sends a visitor who is not logged in to the "who are you?" page', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('lists every user on the login page, without asking for a password', function () {
    User::factory()->create(['name' => 'Marie']);
    User::factory()->create(['name' => 'Olivier']);

    $this->get('/admin/login')
        ->assertOk()
        ->assertSeeLivewire(SelectUser::class)
        ->assertSee('Qui êtes-vous ?')
        ->assertSee('Marie')
        ->assertSee('Olivier')
        ->assertDontSee('type="password"', false);
});

it('logs in whoever is picked, with no password', function () {
    $marie = User::factory()->create(['name' => 'Marie']);

    Livewire::test(SelectUser::class)
        ->call('select', $marie->id)
        ->assertRedirect('/admin');

    $this->assertAuthenticatedAs($marie);
});

it('lets someone already logged in pick another user from the login page', function () {
    $marie = User::factory()->create(['name' => 'Marie']);
    $olivier = User::factory()->create(['name' => 'Olivier']);

    $this->actingAs($marie)
        ->get('/admin/login')
        ->assertOk()
        ->assertSee('Olivier');

    Livewire::actingAs($marie)
        ->test(SelectUser::class)
        ->call('select', $olivier->id);

    $this->assertAuthenticatedAs($olivier);
});

it('shows a greeting and the other users on the dashboard, but not the current one to switch to', function () {
    $marie = User::factory()->create(['name' => 'Marie']);
    User::factory()->create(['name' => 'Olivier']);

    $this->actingAs($marie)
        ->get('/admin')
        ->assertOk()
        ->assertSeeLivewire(UserSwitcher::class)
        ->assertSee('Bonjour Marie')
        ->assertSee('Changer d\'utilisateur', false)
        ->assertSee('Olivier');

    $widget = Livewire::actingAs($marie)->test(UserSwitcher::class);

    expect($widget->instance()->otherUsers->pluck('name')->all())->toBe(['Olivier']);
});

it('switches to another user from the dashboard widget', function () {
    $marie = User::factory()->create(['name' => 'Marie']);
    $olivier = User::factory()->create(['name' => 'Olivier']);

    Livewire::actingAs($marie)
        ->test(UserSwitcher::class)
        ->call('switchTo', $olivier->id)
        ->assertRedirect('/admin');

    $this->assertAuthenticatedAs($olivier);
});

it('stays logged in as the new user on the next request after switching', function () {
    $marie = User::factory()->create(['name' => 'Marie']);
    $olivier = User::factory()->create(['name' => 'Olivier']);

    $this->actingAs($marie);

    Livewire::test(UserSwitcher::class)->call('switchTo', $olivier->id);

    $this->get('/admin')->assertOk()->assertSee('Bonjour Olivier');
});
