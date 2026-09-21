<?php

namespace Database\Seeders;

use App\Models\Copy;
use App\Models\Family;
use App\Models\Game;
use App\Models\Loan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TestDataSeeder extends Seeder
{
    /**
     * Seed families, copies and loans on top of the real game catalog
     * (categories/games) already seeded by OldDataSeeder. Dev/demo only.
     */
    public function run(): void
    {
        Family::factory(25)->create();

        $games = Game::inRandomOrder()->limit(15)->get();

        $copies = $games->values()->map(fn (Game $game, int $index) => Copy::factory()->create([
            'game_id' => $game->id,
            'barcode' => 'LUDO-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
        ]));

        $loanCount = 5;
        $maxCopiesPerLoan = 3;

        $loans = Loan::factory($loanCount)->create();

        $copyIds = $copies->pluck('id')->all();
        $copyCount = count($copyIds);

        if ($copyCount > 0) {
            $now = now();
            $pivotRows = [];

            foreach ($loans as $loan) {
                $copiesPerLoan = random_int(1, min($maxCopiesPerLoan, $copyCount));

                $selectedCopyIds = collect($copyIds)
                    ->shuffle()
                    ->take($copiesPerLoan)
                    ->all();

                foreach ($selectedCopyIds as $copyId) {
                    $pivotRows[] = [
                        'loan_id' => $loan->id,
                        'copy_id' => $copyId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            DB::table('copy_loan')->insert($pivotRows);
        }
    }
}
