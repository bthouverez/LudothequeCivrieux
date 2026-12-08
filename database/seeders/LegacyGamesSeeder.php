<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Game;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * The game catalog of the old Access software: 716 games, each with its
 * category and the number of loans it had ("plus empruntés" export).
 *
 * The data lives in data/legacy_games.csv (columns title;category;loans),
 * consolidated from the three PDF exports. Edit the CSV to fix a title or a
 * category; it opens in Excel. The old four-digit codes are deliberately not
 * kept: the new barcodes have nothing to do with them.
 *
 * Duplicates (the same game recorded twice) were merged and their loans added
 * up. Records that merely share a placeholder title ("Joujouthèque n°") are
 * still there, to be sorted out once the boxes have been labelled.
 */
class LegacyGamesSeeder extends Seeder
{
    private const FILE = __DIR__.'/data/legacy_games.csv';

    /**
     * The old software's categories, in its order. A CSV category that isn't
     * listed here is an error: it's almost always a typo that would otherwise
     * silently create a new category.
     */
    private const CATEGORIES = [
        'Apprentissage', 'Construction', 'Construction magnétique', 'Coopératif',
        'Créativité', 'Découverte', 'Déguisements', 'Dextérité', 'Hasard',
        'Mémoire', 'Mimes et bruits', 'Observation', 'Puzzle', 'Quizz',
        'Réflexion', 'Stratégie',
    ];

    public function run(): void
    {
        if (Game::exists()) {
            $this->command?->warn('Games already exist: the old catalog was not imported again (use migrate:fresh --seed).');

            return;
        }

        $categoryIds = collect(self::CATEGORIES)
            ->mapWithKeys(fn (string $label) => [$label => Category::firstOrCreate(['label' => $label])->id]);

        $now = now();

        $games = collect(self::rows())->map(function (array $row, int $index) use ($categoryIds, $now) {
            $line = $index + 2; // 1 = header

            if (! $categoryIds->has($row['category'])) {
                throw new RuntimeException("legacy_games.csv line {$line}: unknown category \"{$row['category']}\".");
            }

            if (trim($row['title']) === '' || ! ctype_digit($row['loans'])) {
                throw new RuntimeException("legacy_games.csv line {$line}: missing title or invalid loans count.");
            }

            return [
                'title' => trim($row['title']),
                'category_id' => $categoryIds[$row['category']],
                'legacy_loans_count' => (int) $row['loans'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        foreach ($games->chunk(200) as $chunk) {
            Game::insert($chunk->all());
        }
    }

    /**
     * The raw CSV rows, in file order.
     *
     * @return list<array{title: string, category: string, loans: string}>
     */
    public static function rows(): array
    {
        $handle = fopen(self::FILE, 'r');

        if ($handle === false) {
            throw new RuntimeException('Cannot read '.self::FILE);
        }

        $header = fgetcsv($handle, null, ';', '"', '');
        // Excel adds a UTF-8 byte order mark at the start of the file.
        $header[0] = ltrim($header[0], "\xEF\xBB\xBF");

        if ($header !== ['title', 'category', 'loans']) {
            throw new RuntimeException('legacy_games.csv: unexpected header, expected title;category;loans.');
        }

        $rows = [];

        while (($fields = fgetcsv($handle, null, ';', '"', '')) !== false) {
            if ($fields === [null]) {
                continue; // blank line
            }

            if (count($fields) !== 3) {
                throw new RuntimeException('legacy_games.csv: row '.(count($rows) + 2).' does not have 3 columns.');
            }

            $rows[] = array_combine($header, $fields);
        }

        fclose($handle);

        return $rows;
    }
}
