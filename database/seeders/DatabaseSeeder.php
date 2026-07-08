<?php

namespace Database\Seeders;

use App\Models\Family;
use App\Models\Game;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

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
        for($ii = 0; $ii < 10; $ii++) {
            Game::factory()->create([
                'barcode' => 'LUDO-099'.$ii,
            ]);
        }
    }
}
