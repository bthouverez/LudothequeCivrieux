<?php

namespace Database\Factories;

use App\Models\Copy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Copy>
 */
class CopyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'game_id' => $this->faker->numberBetween(1, 10),
            'barcode' => 'LUDO-0'.$this->faker->numberBetween(100, 999),
            'acquired_at' => $this->faker->dateTimeBetween('-7 years', 'now'),
            'notes' => $this->faker->paragraph(),
            //
        ];
    }
}
