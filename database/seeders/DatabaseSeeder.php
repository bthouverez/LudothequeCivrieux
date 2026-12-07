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

        User::factory()->create([
            'name' => 'Maurice',
            'email' => 'maurice@ludo.fr',
            'password' => '$2y$12$hhDZlxu0SbTjJZ5QDjZhc.9DIxQdRD7l5UPTuVBmw2KPeOpKD343u',
        ]);

        // Nobody types a password (see SelectUser), the users are just picked from a list.
        User::factory()->create(['name' => 'Marie', 'email' => 'marie@ludo.fr']);
        User::factory()->create(['name' => 'Olivier', 'email' => 'olivier@ludo.fr']);

        // User::factory(10)->create();
        $this->call(TestDataSeeder::class);
    }
}
