<?php

namespace App\Filament\Auth;

use App\Models\User;
use App\Support\CurrentUser;
use Filament\Facades\Filament;
use Filament\Pages\SimplePage;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;

/**
 * Replaces Filament's email + password login: lists the volunteers and logs in
 * whoever is clicked. Also reachable while logged in (sign out sends back here).
 */
class SelectUser extends SimplePage
{
    protected string $view = 'filament.pages.auth.select-user';

    public function getTitle(): string | Htmlable
    {
        return 'Qui êtes-vous ?';
    }

    public function getHeading(): string | Htmlable | null
    {
        return 'Qui êtes-vous ?';
    }

    public function getSubheading(): string | Htmlable | null
    {
        return 'Choisissez votre nom pour commencer.';
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function users(): Collection
    {
        return User::orderBy('name')->get();
    }

    public function select(int $userId): void
    {
        CurrentUser::switchTo(User::findOrFail($userId));

        $this->redirect(Filament::getUrl());
    }
}
