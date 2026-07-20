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
        ]);
        Game::factory()->create([
            'title' => 'Twist',
        ]);
        Game::factory()->create([
            'title' => 'Jungle speed',
        ]);
        Game::factory()->create([
            'title' => 'Qwirkle',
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

        Loan::factory(18)->create();

        $now = now();
        DB::table('copy_loan')->insert([
            ['loan_id' =>  1, 'copy_id' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' =>  1, 'copy_id' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' =>  2, 'copy_id' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' =>  2, 'copy_id' => 5, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' =>  3, 'copy_id' => 4, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' =>  4, 'copy_id' => 6, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' =>  4, 'copy_id' => 7, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' =>  5, 'copy_id' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' =>  5, 'copy_id' => 9, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' =>  6, 'copy_id' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' =>  7, 'copy_id' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' =>  7, 'copy_id' => 8, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' =>  8, 'copy_id' => 5, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' =>  8, 'copy_id' => 6, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' =>  9, 'copy_id' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' =>  9, 'copy_id' => 7, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' => 10, 'copy_id' => 4, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' => 10, 'copy_id' => 9, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' => 11, 'copy_id' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' => 12, 'copy_id' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' => 12, 'copy_id' => 8, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' => 13, 'copy_id' => 6, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' => 14, 'copy_id' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' => 14, 'copy_id' => 4, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' => 15, 'copy_id' => 7, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' => 15, 'copy_id' => 9, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' => 16, 'copy_id' => 5, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' => 17, 'copy_id' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' => 17, 'copy_id' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['loan_id' => 18, 'copy_id' => 8, 'created_at' => $now, 'updated_at' => $now],
        ]);

    }
}
