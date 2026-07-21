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

        $scenario = $this->faker->numberBetween(1, 3);

        if ($scenario === 2) {
            // Rendu dans les temps : returned_at < limit_at
            $daysBeforeLimit = $this->faker->numberBetween(1, 20);
            $returned_at = (clone $limit_at)->sub(new \DateInterval('P' . $daysBeforeLimit . 'D'));
        } elseif ($scenario === 3) {
            // Rendu en retard : returned_at > limit_at
            $daysAfterLimit = $this->faker->numberBetween(1, 10);
            $returned_at = (clone $limit_at)->add(new \DateInterval('P' . $daysAfterLimit . 'D'));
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
