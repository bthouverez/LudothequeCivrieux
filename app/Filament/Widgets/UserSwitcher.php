<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Support\CurrentUser;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;

/**
 * Replaces Filament's AccountWidget (greeting + sign-out button): there are no
 * passwords, so the volunteer at the desk can simply switch to someone else.
 */
class UserSwitcher extends Widget
{
    protected static ?int $sort = -3;

    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.user-switcher';

    public static function canView(): bool
    {
        return Filament::auth()->check();
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function otherUsers(): Collection
    {
        return User::whereKeyNot(Filament::auth()->id())->orderBy('name')->get();
    }

    public function switchTo(int $userId): void
    {
        $user = User::findOrFail($userId);

        CurrentUser::switchTo($user);

        Notification::make()
            ->title("Vous êtes connecté en tant que {$user->name}")
            ->success()
            ->send();

        // Full reload so the top bar menu and every widget see the new user.
        $this->redirect(Filament::getUrl());
    }
}
