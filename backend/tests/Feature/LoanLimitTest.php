<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * AC1: satu NIM maksimal punya 3 pinjaman aktif.
 */
class LoanLimitTest extends TestCase
{
    use RefreshDatabase;

    private const NIM = '24/111111/SV/11111';

    private function borrow(string $nim = self::NIM)
    {
        $equipment = Equipment::factory()->create(['condition' => 'baik', 'quantity' => 10]);

        return $this->postJson('/api/loans', [
            'equipment_id' => $equipment->id,
            'borrower_nim' => $nim,
            'borrower_name' => 'Budi Santoso',
            'quantity' => 1,
        ]);
    }

    public function test_fourth_active_loan_for_same_nim_is_rejected_with_422(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Loan::factory()->count(3)->create(['borrower_nim' => self::NIM]);

        $this->borrow()
            ->assertStatus(422)
            ->assertJsonValidationErrors(['borrower_nim']);

        $this->assertDatabaseCount('loans', 3);
    }

    public function test_third_loan_is_accepted_even_with_many_units(): void
    {
        Sanctum::actingAs(User::factory()->create());
        // 2 pinjaman berisi total 10 unit: yang dihitung baris pinjaman, bukan unit.
        Loan::factory()->count(2)->create(['borrower_nim' => self::NIM, 'quantity' => 5]);

        $this->borrow()->assertCreated();
    }

    public function test_returned_loans_and_other_nim_do_not_count(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Loan::factory()->count(3)->returned()->create(['borrower_nim' => self::NIM]);
        Loan::factory()->count(3)->create(['borrower_nim' => '24/222222/SV/22222']);

        $this->borrow()->assertCreated();
    }
}
