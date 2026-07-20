<?php

namespace Database\Factories;

use App\Models\Loan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Loan>
 */
class LoanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $started_at = $this->faker->dateTimeBetween('-30 days', 'now');
        $limit_at = (clone $started_at)->add(new \DateInterval('P21D'));

        $returned_at = null;
        if ($this->faker->boolean()) {
            $interval = new \DateInterval('P'.$this->faker->numberBetween(0, 10).'D');
            $returned_at = $this->faker->boolean()
                ? (clone $limit_at)->add($interval)
                : (clone $limit_at)->sub($interval);
        }

        return [
            'family_id' => $this->faker->numberBetween(1, 20),
            'started_at' => $started_at,
            'limit_at' => $limit_at,
            'returned_at' => $returned_at,
            'extensions' => $this->faker->numberBetween(0, 5),
            'notes' => $this->faker->sentence(),
        ];
    }
}
