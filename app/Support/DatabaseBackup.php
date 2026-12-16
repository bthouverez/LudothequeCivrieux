<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;
use RuntimeException;

/**
 * Copies of the SQLite database, one file per backup, in the folder given by
 * config('backup.path'). The messages are in French because they end up in
 * front of the volunteers (login notification) or whoever runs the commands.
 */
final class DatabaseBackup
{
    /** Regular backups (the ones that are rotated). */
    public const PREFIX = 'ludotheque_';

    /** Taken right before a restore, so a wrong restore can be undone. Never rotated. */
    public const SAFETY_PREFIX = 'avant-restauration_';

    public function __construct(
        private readonly ?string $connection = null,
        private readonly ?string $directory = null,
    ) {}

    /**
     * Only SQLite files can be copied this way (not MySQL, nor ":memory:").
     */
    public function isSupported(): bool
    {
        $config = config("database.connections.{$this->connectionName()}");

        return ($config['driver'] ?? null) === 'sqlite'
            && ! in_array($config['database'] ?? '', ['', ':memory:'], true);
    }

    public function directory(): string
    {
        return $this->directory ?? config('backup.path');
    }

    /**
     * Makes a consistent copy of the database, even while the app is using it.
     * Returns the path of the new file.
     */
    public function create(string $prefix = self::PREFIX): string
    {
        $this->assertSupported();
        $this->ensureDirectoryIsUsable();

        $final = $this->directory().DIRECTORY_SEPARATOR.$prefix.now()->format('Y-m-d_His').'.sqlite';
        // Written under a temporary name first, so a half-written file never
        // looks like a valid backup (and never counts as "done today").
        $temporary = $final.'.tmp';

        if (is_file($temporary)) {
            unlink($temporary);
        }

        try {
            DB::connection($this->connectionName())->statement('VACUUM INTO ?', [$temporary]);
            $this->assertValidDatabase($temporary);
        } catch (\Throwable $e) {
            if (is_file($temporary)) {
                unlink($temporary);
            }

            throw new RuntimeException("La copie de la base a échoué : {$e->getMessage()}", previous: $e);
        }

        if (! rename($temporary, $final)) {
            unlink($temporary);

            throw new RuntimeException("Impossible d'enregistrer la sauvegarde dans « {$this->directory()} ».");
        }

        return $final;
    }

    /**
     * The daily safety net: backs up (and rotates) unless today already has one.
     * Returns the new file, or null when there was nothing to do.
     */
    public function createDailyIfMissing(): ?string
    {
        if (! $this->isSupported() || $this->hasBackupFor(now())) {
            return null;
        }

        $path = $this->create();
        $this->prune();

        return $path;
    }

    public function hasBackupFor(CarbonInterface $day): bool
    {
        $date = $day->format('Y-m-d');

        foreach ($this->files() as $file) {
            if (str_starts_with(basename($file), self::PREFIX.$date)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Regular backups, newest first.
     *
     * @return list<string>
     */
    public function files(): array
    {
        $files = glob($this->directory().DIRECTORY_SEPARATOR.self::PREFIX.'*.sqlite') ?: [];

        $files = array_filter($files, fn (string $file) => preg_match('/^'.preg_quote(self::PREFIX, '/').'\d{4}-\d{2}-\d{2}_\d{6}\.sqlite$/', basename($file)) === 1);

        rsort($files);

        return array_values($files);
    }

    /**
     * Deletes the backups the retention rules no longer need. Returns how many.
     */
    public function prune(): int
    {
        $monthOf = fn (string $file) => substr(basename($file), strlen(self::PREFIX), 7); // 2026-12

        $files = $this->files();
        $recent = array_slice($files, 0, (int) config('backup.keep_recent'));
        $older = array_slice($files, (int) config('backup.keep_recent'));

        // A month already represented among the recent backups needs nothing more.
        $covered = array_flip(array_map($monthOf, $recent));
        $monthly = 0;
        $deleted = 0;

        foreach ($older as $file) {
            $month = $monthOf($file);

            if (! isset($covered[$month]) && $monthly < (int) config('backup.keep_monthly')) {
                $covered[$month] = true;
                $monthly++;

                continue;
            }

            unlink($file);
            $deleted++;
        }

        return $deleted;
    }

    /**
     * Replaces the database with a backup (a file name from the backup folder,
     * or a full path). Nobody must be using the app meanwhile. Returns the path
     * of the safety copy made of the database as it was.
     */
    public function restore(string $file): string
    {
        $this->assertSupported();

        $file = $this->verify($file);

        $safety = $this->create(self::SAFETY_PREFIX);

        $target = $this->databasePath();

        DB::purge($this->connectionName());

        foreach (['-wal', '-shm', '-journal'] as $suffix) {
            if (is_file($target.$suffix)) {
                unlink($target.$suffix);
            }
        }

        if (! copy($file, $target)) {
            throw new RuntimeException("La restauration a échoué. La base d'avant est conservée dans « {$safety} ».");
        }

        return $safety;
    }

    /**
     * Finds the backup (a file name from the backup folder, or a full path) and
     * checks it is a usable copy of the ludothèque database. Returns its path.
     */
    public function verify(string $file): string
    {
        $file = $this->resolve($file);
        $this->assertValidDatabase($file);

        return $file;
    }

    private function connectionName(): string
    {
        return $this->connection ?? config('database.default');
    }

    private function databasePath(): string
    {
        return config("database.connections.{$this->connectionName()}.database");
    }

    private function assertSupported(): void
    {
        if (! $this->isSupported()) {
            throw new RuntimeException('Les sauvegardes ne fonctionnent qu\'avec une base SQLite enregistrée dans un fichier.');
        }
    }

    private function ensureDirectoryIsUsable(): void
    {
        $directory = $this->directory();

        if (! is_dir($directory) && ! @mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw new RuntimeException("Le dossier de sauvegarde « {$directory} » est introuvable (clé USB débranchée ?).");
        }

        if (! is_writable($directory)) {
            throw new RuntimeException("Le dossier de sauvegarde « {$directory} » n'est pas accessible en écriture.");
        }
    }

    private function resolve(string $file): string
    {
        foreach ([$file, $this->directory().DIRECTORY_SEPARATOR.basename($file)] as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        throw new RuntimeException("Sauvegarde introuvable : « {$file} ».");
    }

    /**
     * Opens the file as a database and checks it is intact and is the app's.
     * Kept in its own method so the PDO handle is released on return: Windows
     * refuses to rename or delete a file that is still open.
     */
    private function assertValidDatabase(string $file): void
    {
        try {
            $pdo = new PDO('sqlite:'.$file, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

            $integrity = $pdo->query('PRAGMA integrity_check')->fetchColumn();
            $isApplication = $pdo->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'migrations'")->fetchColumn();
        } catch (PDOException) {
            throw new RuntimeException("« {$file} » n'est pas une base SQLite valide.");
        }

        if ($integrity !== 'ok') {
            throw new RuntimeException("« {$file} » est endommagée ({$integrity}).");
        }

        if (! $isApplication) {
            throw new RuntimeException("« {$file} » n'est pas une base de la ludothèque.");
        }
    }
}
