<?php

namespace Database\Factories;

use App\Models\Equipment;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Loan>
 */
class LoanFactory extends Factory
{
    public function definition(): array
    {
        return [
            'equipment_id' => Equipment::factory(),
            'user_id' => User::factory(),
            'borrower_nim' => fake()->numerify('24/######/SV/#####'),
            'borrower_name' => fake()->name(),
            'quantity' => 1,
            'borrowed_at' => now(),
            'returned_at' => null,
        ];
    }

    public function returned(): static
    {
        return $this->state(['returned_at' => now()]);
    }
}
