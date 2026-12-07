<?php

namespace App\Support;

use App\Models\User;
use Filament\Facades\Filament;

/**
 * The ludothèque has no passwords: anyone at the desk picks their name, and that
 * is only used to know who handled a loan. Both the "Qui êtes-vous ?" page and
 * the dashboard widget go through here.
 */
final class CurrentUser
{
    public static function switchTo(User $user): void
    {
        Filament::auth()->login($user);
    }
}
