<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LoanSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_rejects_two_active_loans_for_same_nim_and_equipment(): void
    {
        $loan = Loan::factory()->create();

        $this->expectException(UniqueConstraintViolationException::class);

        Loan::factory()->create([
            'equipment_id' => $loan->equipment_id,
            'borrower_nim' => $loan->borrower_nim,
        ]);
    }

    public function test_database_allows_borrowing_again_after_return(): void
    {
        $first = Loan::factory()->returned()->create();
        $same = ['equipment_id' => $first->equipment_id, 'borrower_nim' => $first->borrower_nim];

        Loan::factory()->returned()->create($same);
        Loan::factory()->create($same);

        $this->assertDatabaseCount('loans', 3);
    }

    public function test_equipment_with_loan_history_cannot_be_deleted(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $equipment = Equipment::factory()->create();
        Loan::factory()->returned()->create(['equipment_id' => $equipment->id]);

        $this->deleteJson("/api/equipment/{$equipment->id}")
            ->assertStatus(409)
            ->assertJsonPath('message', 'Alat punya riwayat pinjaman sehingga tidak bisa dihapus.');

        $this->assertDatabaseHas('equipment', ['id' => $equipment->id]);
    }
}
