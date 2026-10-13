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
            'purchase_price' => $this->faker->boolean(20) ? 0 : $this->faker->randomFloat(2, 5, 45),
            'notes' => $this->faker->paragraph(),
            //
        ];
    }
}
