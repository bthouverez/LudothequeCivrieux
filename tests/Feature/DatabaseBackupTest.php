<?php

use App\Filament\Auth\SelectUser;
use App\Models\User;
use App\Support\DatabaseBackup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/*
 * The tests run on an in-memory database, which cannot be backed up. These
 * tests work on a small database file of their own ("backup_test" connection)
 * that looks enough like the app's (it has a `migrations` table).
 */

beforeEach(function () {
    $this->workdir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ludo-backup-'.uniqid();
    mkdir($this->workdir);
    touch($this->databaseFile = $this->workdir.DIRECTORY_SEPARATOR.'live.sqlite');

    config(['database.connections.backup_test' => [
        'driver' => 'sqlite',
        'database' => $this->databaseFile,
        'prefix' => '',
        'foreign_key_constraints' => true,
    ]]);

    Schema::connection('backup_test')->create('migrations', fn ($table) => $table->id());
    Schema::connection('backup_test')->create('notes', fn ($table) => $table->string('body'));
    DB::connection('backup_test')->table('notes')->insert([['body' => 'premier'], ['body' => 'deuxième']]);

    $this->directory = $this->workdir.DIRECTORY_SEPARATOR.'backups';
    $this->backup = new DatabaseBackup('backup_test', $this->directory);

    config(['backup.path' => $this->directory, 'backup.keep_recent' => 30, 'backup.keep_monthly' => 12]);
});

afterEach(function () {
    DB::purge('backup_test');
    File::deleteDirectory($this->workdir);
});

/** The notes stored in a database file. */
function notesIn(string $file): array
{
    $pdo = new PDO('sqlite:'.$file);
    $notes = $pdo->query('SELECT body FROM notes ORDER BY rowid')->fetchAll(PDO::FETCH_COLUMN);
    $pdo = null;

    return $notes;
}

function liveNotes(): array
{
    return DB::connection('backup_test')->table('notes')->orderBy('rowid')->pluck('body')->all();
}

/** Drops empty backup files with the given dates in the folder (enough for the rotation). */
function fakeBackups(DatabaseBackup $backup, array $dates): void
{
    File::ensureDirectoryExists($backup->directory());

    foreach ($dates as $date) {
        touch($backup->directory().DIRECTORY_SEPARATOR.DatabaseBackup::PREFIX.$date.'_120000.sqlite');
    }
}

function backupDates(DatabaseBackup $backup): array
{
    return array_map(fn (string $file) => substr(basename($file), strlen(DatabaseBackup::PREFIX), 10), $backup->files());
}

it('makes a complete copy of the database, with no leftover temporary file', function () {
    $path = $this->backup->create();

    expect($path)->toStartWith($this->directory)
        ->and(basename($path))->toMatch('/^ludotheque_\d{4}-\d{2}-\d{2}_\d{6}\.sqlite$/')
        ->and(notesIn($path))->toBe(['premier', 'deuxième'])
        ->and(glob($this->directory.'/*.tmp'))->toBeEmpty();
});

it('does not see later changes in an earlier copy', function () {
    $path = $this->backup->create();

    DB::connection('backup_test')->table('notes')->insert(['body' => 'troisième']);

    expect(notesIn($path))->toBe(['premier', 'deuxième'])
        ->and(liveNotes())->toBe(['premier', 'deuxième', 'troisième']);
});

it('creates the backup folder when it does not exist yet', function () {
    expect($this->directory)->not->toBeDirectory();

    $this->backup->create();

    expect($this->directory)->toBeDirectory();
});

it('explains when the backup folder cannot be used', function () {
    // A folder cannot be created "inside" a file: same failure as an unplugged USB key.
    $backup = new DatabaseBackup('backup_test', $this->databaseFile.DIRECTORY_SEPARATOR.'backups');

    expect(fn () => $backup->create())->toThrow(RuntimeException::class, 'introuvable');
});

it('only makes the daily backup when today has none yet', function () {
    $this->travelTo(now()->setTime(9, 0));
    $first = $this->backup->createDailyIfMissing();

    $this->travelTo(now()->setTime(14, 30));
    $second = $this->backup->createDailyIfMissing();

    expect($first)->not->toBeNull()
        ->and($second)->toBeNull()
        ->and($this->backup->files())->toHaveCount(1);

    $this->travelTo(now()->addDay()->setTime(9, 0));

    expect($this->backup->createDailyIfMissing())->not->toBeNull()
        ->and($this->backup->files())->toHaveCount(2);
});

it('does not count a backup of another day, nor a temporary file, as today\'s', function () {
    fakeBackups($this->backup, [now()->subDay()->format('Y-m-d')]);
    touch($this->directory.DIRECTORY_SEPARATOR.DatabaseBackup::PREFIX.now()->format('Y-m-d').'_080000.sqlite.tmp');

    expect($this->backup->hasBackupFor(now()))->toBeFalse()
        ->and($this->backup->createDailyIfMissing())->not->toBeNull();
});

it('keeps the recent backups and thins the older ones out to one per month', function () {
    config(['backup.keep_recent' => 3, 'backup.keep_monthly' => 2]);

    fakeBackups($this->backup, [
        '2026-12-05', '2026-12-04', '2026-12-03', '2026-12-02', '2026-12-01',
        '2026-11-30', '2026-11-15', '2026-10-20', '2026-10-02', '2026-09-10',
    ]);

    expect($this->backup->prune())->toBe(5)
        ->and(backupDates($this->backup))->toBe(['2026-12-05', '2026-12-04', '2026-12-03', '2026-11-30', '2026-10-20']);
});

it('never deletes files that are not regular backups', function () {
    config(['backup.keep_recent' => 1, 'backup.keep_monthly' => 0]);

    fakeBackups($this->backup, ['2026-12-05', '2026-12-04']);
    $others = ['notes.txt', 'ludotheque_a_la_main.sqlite', 'avant-restauration_2026-01-01_100000.sqlite'];
    foreach ($others as $name) {
        touch($this->directory.DIRECTORY_SEPARATOR.$name);
    }

    $this->backup->prune();

    expect(backupDates($this->backup))->toBe(['2026-12-05']);
    foreach ($others as $name) {
        expect($this->directory.DIRECTORY_SEPARATOR.$name)->toBeFile();
    }
});

it('restores a backup, keeping a safety copy of the database it replaces', function () {
    $path = $this->backup->create();

    DB::connection('backup_test')->table('notes')->where('body', 'premier')->delete();
    DB::connection('backup_test')->table('notes')->insert(['body' => 'par erreur']);

    $safety = $this->backup->restore(basename($path));

    expect(liveNotes())->toBe(['premier', 'deuxième'])
        ->and(basename($safety))->toStartWith(DatabaseBackup::SAFETY_PREFIX)
        ->and(notesIn($safety))->toBe(['deuxième', 'par erreur']);
});

it('refuses to restore something that is not a backup of the ludothèque, and touches nothing', function () {
    File::ensureDirectoryExists($this->directory);
    file_put_contents($this->directory.'/pas-une-base.sqlite', 'bonjour');

    $other = new PDO('sqlite:'.$this->directory.'/autre-base.sqlite');
    $other->exec('CREATE TABLE notes (body TEXT)');
    $other = null;

    foreach (['pas-une-base.sqlite' => 'valide', 'autre-base.sqlite' => 'de la ludothèque', 'absente.sqlite' => 'introuvable'] as $file => $message) {
        expect(fn () => $this->backup->restore($file))->toThrow(RuntimeException::class, $message);
    }

    expect(liveNotes())->toBe(['premier', 'deuxième'])
        ->and(glob($this->directory.'/'.DatabaseBackup::SAFETY_PREFIX.'*'))->toBeEmpty();
});

it('is not available for a database that is not a file', function () {
    $inMemory = new DatabaseBackup;

    expect($inMemory->isSupported())->toBeFalse()
        ->and($inMemory->createDailyIfMissing())->toBeNull()
        ->and(fn () => $inMemory->create())->toThrow(RuntimeException::class, 'SQLite');
});

describe('commands', function () {
    beforeEach(fn () => app()->instance(DatabaseBackup::class, $this->backup));

    it('ludo:backup makes a backup', function () {
        $this->artisan('ludo:backup')->assertSuccessful();

        expect($this->backup->files())->toHaveCount(1);
    });

    it('ludo:backup fails with a message when the folder is unusable', function () {
        app()->instance(DatabaseBackup::class, new DatabaseBackup('backup_test', $this->databaseFile.DIRECTORY_SEPARATOR.'backups'));

        $this->artisan('ludo:backup')->expectsOutputToContain('introuvable')->assertFailed();
    });

    it('ludo:restore puts a backup back after confirmation', function () {
        $path = $this->backup->create();
        DB::connection('backup_test')->table('notes')->delete();

        $this->artisan('ludo:restore', ['file' => basename($path)])
            ->expectsConfirmation('Continuer ?', 'yes')
            ->assertSuccessful();

        expect(liveNotes())->toBe(['premier', 'deuxième']);
    });

    it('ludo:restore changes nothing when the confirmation is refused', function () {
        $path = $this->backup->create();
        DB::connection('backup_test')->table('notes')->delete();

        $this->artisan('ludo:restore', ['file' => basename($path)])
            ->expectsConfirmation('Continuer ?', 'no')
            ->assertSuccessful();

        expect(liveNotes())->toBe([]);
    });

    it('ludo:restore offers the available backups when no file is given', function () {
        $path = $this->backup->create();
        DB::connection('backup_test')->table('notes')->delete();

        $this->artisan('ludo:restore', ['--force' => true])
            ->expectsChoice('Quelle sauvegarde restaurer ?', basename($path), [basename($path)])
            ->assertSuccessful();

        expect(liveNotes())->toBe(['premier', 'deuxième']);
    });
});

describe('daily safety net at login', function () {
    beforeEach(function () {
        config(['backup.automatic' => true]);
        app()->instance(DatabaseBackup::class, $this->backup);
        $this->user = User::factory()->create();
    });

    it('backs up when the first person of the day logs in', function () {
        Livewire::test(SelectUser::class)->call('select', $this->user->id)->assertRedirect('/admin');

        expect($this->backup->files())->toHaveCount(1);
    });

    it('does not back up again for the next logins of the same day', function () {
        Livewire::test(SelectUser::class)->call('select', $this->user->id);
        Livewire::test(SelectUser::class)->call('select', $this->user->id);

        expect($this->backup->files())->toHaveCount(1);
    });

    it('does nothing when the automatic backup is turned off', function () {
        config(['backup.automatic' => false]);

        Livewire::test(SelectUser::class)->call('select', $this->user->id);

        expect($this->backup->files())->toBeEmpty();
    });

    it('lets the user in and tells them when the backup failed', function () {
        app()->instance(DatabaseBackup::class, new DatabaseBackup('backup_test', $this->databaseFile.DIRECTORY_SEPARATOR.'backups'));

        Livewire::test(SelectUser::class)
            ->call('select', $this->user->id)
            ->assertRedirect('/admin')
            ->assertNotified('La sauvegarde automatique a échoué');

        $this->assertAuthenticatedAs($this->user);
    });
});
