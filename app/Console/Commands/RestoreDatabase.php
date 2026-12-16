<?php

namespace App\Console\Commands;

use App\Support\DatabaseBackup;
use Illuminate\Console\Command;
use Throwable;

class RestoreDatabase extends Command
{
    protected $signature = 'ludo:restore {file? : Nom d\'une sauvegarde du dossier BACKUP_PATH, ou chemin complet. Sans argument, la liste est proposée.}
                            {--force : Ne pas demander de confirmation}';

    protected $description = 'Remplace la base de données par une sauvegarde (la base actuelle est d\'abord mise de côté).';

    public function handle(DatabaseBackup $backup): int
    {
        if (! $backup->isSupported()) {
            $this->error('Les sauvegardes ne fonctionnent qu\'avec une base SQLite enregistrée dans un fichier.');

            return self::FAILURE;
        }

        $file = $this->argument('file') ?? $this->chooseBackup($backup);

        if ($file === null) {
            return self::FAILURE;
        }

        // Check the file before scaring anyone with the confirmation.
        try {
            $file = $backup->verify($file);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->warn('La base actuelle va être remplacée par « '.basename($file).' ».');
        $this->warn('Tout ce qui a été saisi depuis cette sauvegarde sera perdu. Fermez le logiciel dans les autres fenêtres avant de continuer.');

        if (! $this->option('force') && ! $this->confirm('Continuer ?')) {
            $this->line('Annulé, rien n\'a été modifié.');

            return self::SUCCESS;
        }

        try {
            $safety = $backup->restore($file);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Base restaurée.');
        $this->line("L'ancienne base est conservée dans : {$safety}");

        return self::SUCCESS;
    }

    private function chooseBackup(DatabaseBackup $backup): ?string
    {
        $files = array_map('basename', $backup->files());

        if ($files === []) {
            $this->error("Aucune sauvegarde dans « {$backup->directory()} ».");

            return null;
        }

        return $this->choice('Quelle sauvegarde restaurer ?', $files, $files[0]);
    }
}
