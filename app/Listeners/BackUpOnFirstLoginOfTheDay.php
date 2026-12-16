<?php

namespace App\Listeners;

use App\Support\DatabaseBackup;
use Filament\Notifications\Notification;
use Illuminate\Auth\Events\Login;
use Throwable;

/**
 * The daily safety net: whoever logs in first each day triggers a backup of the
 * database, as it was left by the previous session. A failure never blocks the
 * login, but it is shown (and logged) so a broken backup is not silent.
 */
class BackUpOnFirstLoginOfTheDay
{
    public function __construct(private readonly DatabaseBackup $backup) {}

    public function handle(Login $event): void
    {
        if (! config('backup.automatic')) {
            return;
        }

        try {
            $this->backup->createDailyIfMissing();
        } catch (Throwable $e) {
            report($e);

            Notification::make()
                ->title('La sauvegarde automatique a échoué')
                ->body($e->getMessage())
                ->danger()
                ->persistent()
                ->send();
        }
    }
}
