<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * The table stores created_at / updated_at as strings (legacy-compatible),
     * so they are filled explicitly instead of by Eloquent timestamps.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $now = now()->toDateTimeString();

        return [
            'email' => fake()->unique()->safeEmail(),
            'name_en' => fake()->name(),
            'name_ar' => fake()->name(),
            'is_active' => true,
            'org_id' => (string) fake()->numberBetween(1, 100),
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    /**
     * Indicate that the user is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
