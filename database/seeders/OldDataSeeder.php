<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class OldDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        $categories = [
            'Apprentissage', 'Construction', 'Construction magnétique', 'Coopératif',
            'Créativité', 'Découverte', 'Déguisements', 'Dextérité', 'Hasard',
            'Mémoire', 'Mimes et bruits', 'Observation', 'Puzzle', 'Quizz',
            'Réflexion', 'Stratégie',
        ];

        foreach ($categories as $label) {
            Category::create(['label' => $label]);
        }

        $this->call(GameSeeder::class);
    }
}
