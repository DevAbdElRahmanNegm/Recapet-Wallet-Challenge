<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Wallet>
 */
class WalletFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'balance_cents' => $this->faker->numberBetween(0, 100000), // $0 to $1,000
            'status' => $this->faker->randomElement(['active', 'suspended', 'closed']),
        ];
    }

    /**
     * Indicate that the wallet is active.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'active',
        ]);
    }

    /**
     * Indicate that the wallet has a specific balance.
     */
    public function withBalance(int $balanceCents): static
    {
        return $this->state(fn (array $attributes) => [
            'balance_cents' => $balanceCents,
        ]);
    }
}
