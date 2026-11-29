<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * AC5: pengembalian alat.
 */
class LoanReturnTest extends TestCase
{
    use RefreshDatabase;

    public function test_request_without_token_returns_401(): void
    {
        $loan = Loan::factory()->create();

        $this->patchJson("/api/loans/{$loan->id}/return")->assertUnauthorized();
    }

    public function test_return_fills_returned_at(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $loan = Loan::factory()->create();

        $response = $this->patchJson("/api/loans/{$loan->id}/return")->assertOk();

        $this->assertNotNull($response->json('data.returned_at'));
        $this->assertNotNull($loan->fresh()->returned_at);
    }

    public function test_second_return_returns_409_and_keeps_first_time(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $loan = Loan::factory()->create();

        $this->travelTo(now()->startOfSecond());
        $this->patchJson("/api/loans/{$loan->id}/return")->assertOk();
        $firstReturnedAt = $loan->fresh()->returned_at;

        $this->travel(1)->hours();
        $this->patchJson("/api/loans/{$loan->id}/return")
            ->assertStatus(409)
            ->assertJsonPath('message', 'Pinjaman ini sudah dikembalikan.');

        $this->assertTrue($loan->fresh()->returned_at->equalTo($firstReturnedAt));
    }

    public function test_unknown_loan_returns_404(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->patchJson('/api/loans/999/return')->assertNotFound();
    }

    public function test_return_restores_stock_and_nim_quota(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $nim = '24/111111/SV/11111';
        $equipment = Equipment::factory()->create(['condition' => 'baik', 'quantity' => 1]);
        $loan = Loan::factory()->create(['equipment_id' => $equipment->id, 'borrower_nim' => $nim]);
        Loan::factory()->count(2)->create(['borrower_nim' => $nim]);

        $payload = [
            'equipment_id' => $equipment->id,
            'borrower_nim' => $nim,
            'borrower_name' => 'Budi Santoso',
            'quantity' => 1,
        ];

        $this->postJson('/api/loans', $payload)->assertStatus(422);

        $this->patchJson("/api/loans/{$loan->id}/return")->assertOk();

        $this->postJson('/api/loans', $payload)->assertCreated();
    }
}
