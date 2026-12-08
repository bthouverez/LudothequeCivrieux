<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Copy;
use App\Models\Family;
use App\Models\Game;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TestDataSeeder extends Seeder
{
    /**
     * Seed families, copies and a realistic loan history on top of the real
     * game catalog (categories/games). Seeds that catalog itself via
     * OldDataSeeder if it isn't there yet, so this seeder works standalone
     * (e.g. called directly from DatabaseSeeder) as well as on top of an
     * already-seeded database. Dev/demo only.
     */
    public function run(): void
    {
        if (Category::count() === 0) {
            $this->call(OldDataSeeder::class);
        }

        Family::factory(25)->create();

        $games = Game::inRandomOrder()->limit(28)->get();

        $copies = $games->values()->map(fn (Game $game, int $index) => Copy::factory()->create([
            'game_id' => $game->id,
            'barcode' => 'LUDO-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
        ]));

        $this->seedLoans($copies, Family::pluck('id'), loanCount: 45, maxCopiesPerLoan: 3);
    }

    /**
     * Builds a chronological loan history: every loan is assigned only
     * copies that are actually free for its whole period, so a copy is
     * never attached to two loans at once. Produces a mix of ongoing,
     * overdue and returned (on time or late) loans.
     */
    private function seedLoans(Collection $copies, Collection $familyIds, int $loanCount, int $maxCopiesPerLoan): void
    {
        $copyIds = $copies->pluck('id')->all();

        if (empty($copyIds) || $familyIds->isEmpty()) {
            return;
        }

        $now = now();
        $neverReturned = $now->copy()->addYears(50);
        $userIds = User::pluck('id');

        $plans = collect(range(1, $loanCount))
            ->map(fn () => $this->planLoan($familyIds, $now))
            ->sortBy('started_at')
            ->values();

        $busyUntil = array_fill_keys($copyIds, null);
        $pivotRows = [];

        foreach ($plans as $plan) {
            $availableCopyIds = collect($copyIds)
                ->shuffle()
                ->filter(fn ($copyId) => $busyUntil[$copyId] === null
                    || $plan['started_at']->greaterThanOrEqualTo($busyUntil[$copyId]))
                ->take(random_int(1, $maxCopiesPerLoan));

            if ($availableCopyIds->isEmpty()) {
                continue; // no copy free for this period, skip this loan
            }

            $loan = Loan::create([
                'family_id' => $plan['family_id'],
                'user_id' => $userIds->isNotEmpty() ? $userIds->random() : null,
                'started_at' => $plan['started_at'],
                'limit_at' => $plan['limit_at'],
                'returned_at' => $plan['returned_at'],
                'extensions' => $plan['extensions'],
                'notes' => fake()->boolean(20) ? fake()->sentence() : null,
            ]);

            $busyFrom = $plan['returned_at'] ?? $neverReturned;

            foreach ($availableCopyIds as $copyId) {
                $busyUntil[$copyId] = $busyFrom;
                $pivotRows[] = [
                    'loan_id' => $loan->id,
                    'copy_id' => $copyId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if (! empty($pivotRows)) {
            DB::table('copy_loan')->insert($pivotRows);
        }
    }

    /**
     * @return array{family_id: int, started_at: \Illuminate\Support\Carbon, limit_at: \Illuminate\Support\Carbon, returned_at: ?\Illuminate\Support\Carbon, extensions: int}
     */
    private function planLoan(Collection $familyIds, $now): array
    {
        $startedAt = $now->copy()->subDays(random_int(1, 120));
        $extensions = random_int(0, 2);
        $limitAt = $startedAt->copy()->addDays(21 + $extensions * 21);

        $isOverdue = $limitAt->lessThan($now);

        if (! $isOverdue) {
            // Still within the loan period: either still out, or already
            // brought back early.
            $returnedAt = random_int(1, 100) <= 55
                ? null
                : $startedAt->copy()->addDays(random_int(1, max(1, $startedAt->diffInDays($now))));
        } else {
            $roll = random_int(1, 100);
            $returnedAt = match (true) {
                $roll <= 35 => null, // still out, now overdue
                $roll <= 75 => $this->clamp( // brought back late
                    $limitAt->copy()->addDays(random_int(1, 10)),
                    $now
                ),
                default => $startedAt->copy()->addDays(random_int(1, max(1, $startedAt->diffInDays($limitAt)))), // was returned on time, in the past
            };
        }

        return [
            'family_id' => $familyIds->random(),
            'started_at' => $startedAt,
            'limit_at' => $limitAt,
            'returned_at' => $returnedAt,
            'extensions' => $extensions,
        ];
    }

    private function clamp($date, $max)
    {
        return $date->greaterThan($max) ? $max->copy() : $date;
    }
}
