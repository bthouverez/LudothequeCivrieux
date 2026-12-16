<?php

namespace App\Console\Commands;

use App\Support\DatabaseBackup;
use Illuminate\Console\Command;
use Throwable;

class BackupDatabase extends Command
{
    protected $signature = 'ludo:backup';

    protected $description = 'Sauvegarde la base de données dans le dossier BACKUP_PATH (par défaut storage/app/backups).';

    public function handle(DatabaseBackup $backup): int
    {
        if (! $backup->isSupported()) {
            $this->error('Les sauvegardes ne fonctionnent qu\'avec une base SQLite enregistrée dans un fichier.');

            return self::FAILURE;
        }

        try {
            $path = $backup->create();
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $size = number_format(filesize($path) / 1024, 0, ',', ' ');
        $this->info("Sauvegarde créée : {$path} ({$size} Ko)");

        if ($deleted = $backup->prune()) {
            $this->line("{$deleted} ancienne(s) sauvegarde(s) supprimée(s).");
        }

        return self::SUCCESS;
    }
}
