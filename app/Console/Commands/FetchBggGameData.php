<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class FetchBggGameData extends Command
{
    protected $signature = 'games:fetch-bgg-data {--limit=} {--delay=1.2}';

    protected $description = 'Query BoardGameGeek for an image + short description match for every game in GameSeeder.php, and write the results to a review report. Does not modify GameSeeder.php.';

    private const REPORT_PATH = 'bgg-game-data.json';

    public function handle(): int
    {
        $seederPath = database_path('seeders/GameSeeder.php');

        if (! file_exists($seederPath)) {
            $this->error("Seeder not found: {$seederPath}");

            return self::FAILURE;
        }

        $games = $this->extractGames(file_get_contents($seederPath));

        if ($games->isEmpty()) {
            $this->error('No Game::insert([...]) blocks found in GameSeeder.php.');

            return self::FAILURE;
        }

        if ($limit = $this->option('limit')) {
            $games = $games->take((int) $limit);
        }

        $delayMicroseconds = (int) (((float) $this->option('delay')) * 1_000_000);

        $reportPath = storage_path('app/'.self::REPORT_PATH);
        $results = file_exists($reportPath)
            ? collect(json_decode(file_get_contents($reportPath), true) ?: [])->keyBy('title')->all()
            : [];

        $this->info("Found {$games->count()} games. Querying BoardGameGeek...");

        $bar = $this->output->createProgressBar($games->count());
        $bar->start();

        foreach ($games as $game) {
            $title = $game['title'];

            if (isset($results[$title])) {
                $bar->advance();

                continue;
            }

            $match = $this->searchBgg($title);
            usleep($delayMicroseconds);

            $details = $match ? $this->fetchBggThing($match['id']) : null;

            if ($match) {
                usleep($delayMicroseconds);
            }

            $results[$title] = [
                'title' => $title,
                'category_id' => $game['category_id'],
                'matched' => (bool) $match,
                'bgg_id' => $match['id'] ?? null,
                'bgg_name' => $match['name'] ?? null,
                'image_url' => $details['image_url'] ?? '',
                'description' => $details['description'] ?? '',
            ];

            // Flushed after every game so an interrupted run keeps its progress.
            file_put_contents(
                $reportPath,
                json_encode(array_values($results), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            );

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $matchedCount = collect($results)->where('matched', true)->count();
        $this->info("Done: {$matchedCount}/{$games->count()} games matched on BoardGameGeek.");
        $this->info('Report written to storage/app/'.self::REPORT_PATH.' — review it before applying to GameSeeder.php.');

        return self::SUCCESS;
    }

    /**
     * @return \Illuminate\Support\Collection<int, array{category_id: int, title: string}>
     */
    private function extractGames(string $seederContents): \Illuminate\Support\Collection
    {
        preg_match_all(
            '/Game::insert\(\[\s*\'category_id\'\s*=>\s*(\d+),\s*\'title\'\s*=>\s*"((?:[^"\\\\]|\\\\.)*)"/s',
            $seederContents,
            $matches,
            PREG_SET_ORDER
        );

        return collect($matches)->map(fn (array $m) => [
            'category_id' => (int) $m[1],
            'title' => stripcslashes($m[2]),
        ]);
    }

    private function normalize(string $value): string
    {
        $value = iconv('UTF-8', 'ASCII//TRANSLIT', $value) ?: $value;
        $value = strtolower($value);
        $value = preg_replace('/[^a-z0-9]+/', ' ', $value) ?? $value;

        return trim(preg_replace('/\s+/', ' ', $value) ?? $value);
    }

    /**
     * @return array{id: string, name: string}|null
     */
    private function searchBgg(string $title): ?array
    {
        $title = trim($title);

        // Placeholder titles with no real game name can never match anything.
        if ($title === '' || $this->normalize($title) === $this->normalize('Joujoutheque n')) {
            return null;
        }

        $response = Http::withHeaders(['User-Agent' => 'LudoTest-catalog-enrichment/1.0'])
            ->timeout(15)
            ->retry(3, 2000)
            ->get('https://boardgamegeek.com/xmlapi2/search', [
                'query' => $title,
                'type' => 'boardgame',
            ]);

        if (! $response->successful()) {
            return null;
        }

        $xml = @simplexml_load_string($response->body());

        if (! $xml || ! isset($xml->item)) {
            return null;
        }

        $normalizedTitle = $this->normalize($title);

        foreach ($xml->item as $item) {
            foreach ($item->name as $name) {
                $value = (string) $name['value'];

                if ($this->normalize($value) === $normalizedTitle) {
                    return ['id' => (string) $item['id'], 'name' => $value];
                }
            }
        }

        return null;
    }

    /**
     * @return array{image_url: string, description: string}|null
     */
    private function fetchBggThing(string $id): ?array
    {
        $response = Http::withHeaders(['User-Agent' => 'LudoTest-catalog-enrichment/1.0'])
            ->timeout(15)
            ->retry(3, 2000)
            ->get('https://boardgamegeek.com/xmlapi2/thing', ['id' => $id]);

        if (! $response->successful()) {
            return null;
        }

        $xml = @simplexml_load_string($response->body());

        if (! $xml || ! isset($xml->item)) {
            return null;
        }

        $item = $xml->item;
        $imageUrl = trim((string) $item->image);

        $description = html_entity_decode((string) $item->description, ENT_QUOTES | ENT_HTML5);
        $description = trim(preg_replace('/\s+/', ' ', strip_tags($description)) ?? '');

        if (mb_strlen($description) > 350) {
            $truncated = mb_substr($description, 0, 350);
            $lastSpace = mb_strrpos($truncated, ' ');
            $description = ($lastSpace !== false ? mb_substr($truncated, 0, $lastSpace) : $truncated).'…';
        }

        return ['image_url' => $imageUrl, 'description' => $description];
    }
}
