<?php

namespace Database\Factories;

use App\Models\Family;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Family>
 */
class FamilyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => strtoupper($this->faker->lastName()). ' ' . $this->faker->firstName(),
            'address' => $this->faker->streetAddress(),
            'postcode' => $this->faker->postcode(),
            'city' => $this->faker->city(),
            'email' => $this->faker->unique()->safeEmail(),
            'phone' => $this->faker->unique()->phoneNumber(),
            'nb_children' => $this->faker->numberBetween(1, 5),
            'member_since' => $this->faker->dateTimeBetween('-15 years', 'now'),
            'security_deposit' => $this->faker->dateTimeBetween('-2 years', 'now'),
            'notes' => $this->faker->paragraph(),
        ];
    }
}
