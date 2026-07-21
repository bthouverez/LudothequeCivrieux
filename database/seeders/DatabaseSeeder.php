<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Copy;
use App\Models\Family;
use App\Models\Game;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Maurice',
            'email' => 'maurice@ludo.fr',
            'password' => '$2y$12$hhDZlxu0SbTjJZ5QDjZhc.9DIxQdRD7l5UPTuVBmw2KPeOpKD343u',
        ]);

        Family::factory(25)->create();


        $categories = [
            'Apprentissage', 'Construction', 'Construction magnétique', 'Coopératif',
            'Créativité', 'Découverte', 'Déguisements', 'Dextérité', 'Hasard',
            'Mémoire', 'Mimes et bruits', 'Observation', 'Puzzle', 'Quizz',
            'Réflexion', 'Stratégie',
        ];

        foreach ($categories as $label) {
            Category::create(['label' => $label]);
        }

        Game::factory()->create([
            'title' => 'UNO',
            'description' => 'Jeu de cartes',
            'category_id' => 15,
            'image_url' => 'https://media.cdnws.com/_i/147053/19601/2560/2/uno-une-gamme-de-collection-complete-le-palais-des-goodies.png',
        ]);
        Game::factory()->create([
            'title' => 'My first animal train',
            'category_id' => 1,
            'image_url' => 'https://m.media-amazon.com/images/I/815zwWX6zlL._AC_UF1000,1000_QL80_.jpg',
        ]);
        Game::factory()->create([
            'title' => 'Qui est-ce ?',
            'image_url' => 'https://cdn10.trictrac.net/trictrac/3a/d6/a66e4824694468428fef0ce2382e24aee446.jpeg',
        ]);
        Game::factory()->create([
            'title' => 'Twister',
            'image_url' => 'https://www.didacto.com/18850-large_default/twister.jpg',
        ]);
        Game::factory()->create([
            'title' => 'Jungle speed',
            'image_url' => 'https://www.spelspul.nl/28762-thickbox_default/jungle-speed.jpg',
        ]);
        Game::factory()->create([
            'title' => 'Qwirkle',
            'image_url' => 'https://www.espritjeu.com/upload/image/qwirkle-p-image-89696-grande.jpg',
        ]);

        Copy::factory()->create([
            'game_id' => 1,
            'barcode' => 'LUDO-0999',
        ]);
        Copy::factory()->create([
            'game_id' => 1,
            'barcode' => 'LUDO-0998',
        ]);
        Copy::factory()->create([
            'game_id' => 1,
            'barcode' => 'LUDO-0997',
        ]);
        Copy::factory()->create([
            'game_id' => 2,
            'barcode' => 'LUDO-0996',
        ]);
        Copy::factory()->create([
            'game_id' => 3,
            'barcode' => 'LUDO-0995',
        ]);
        Copy::factory()->create([
            'game_id' => 4,
            'barcode' => 'LUDO-0994',
        ]);
        Copy::factory()->create([
            'game_id' => 5,
            'barcode' => 'LUDO-0993',
        ]);
        Copy::factory()->create([
            'game_id' => 5,
            'barcode' => 'LUDO-0992',
        ]);
        Copy::factory()->create([
            'game_id' => 6,
            'barcode' => 'LUDO-0991',
        ]);


        $loanCount = 25;
        $maxCopiesPerLoan = 2;

        $loans = Loan::factory($loanCount)->create();

        $copyIds = Copy::query()->pluck('id')->all();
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
