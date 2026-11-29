<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LoanApiTest extends TestCase
{
    use RefreshDatabase;

    private function login(): User
    {
        return Sanctum::actingAs(User::factory()->create(['name' => 'Admin Lab']));
    }

    private function equipment(array $attributes = []): Equipment
    {
        return Equipment::factory()->create(['condition' => 'baik', 'quantity' => 5, ...$attributes]);
    }

    private function payload(Equipment $equipment, array $override = []): array
    {
        return [
            'equipment_id' => $equipment->id,
            'borrower_nim' => '24/111111/SV/11111',
            'borrower_name' => 'Budi Santoso',
            'quantity' => 1,
            ...$override,
        ];
    }

    public function test_requests_without_token_return_401(): void
    {
        $this->getJson('/api/loans')->assertUnauthorized();
        $this->postJson('/api/loans', [])->assertUnauthorized();
    }

    public function test_store_creates_loan_and_index_lists_it(): void
    {
        $this->login();
        $equipment = $this->equipment();

        $this->postJson('/api/loans', $this->payload($equipment))
            ->assertCreated()
            ->assertJsonPath('data.equipment.code', $equipment->code)
            ->assertJsonPath('data.returned_at', null)
            ->assertJsonPath('data.recorded_by', 'Admin Lab');

        $this->getJson('/api/loans')->assertOk()->assertJsonCount(1, 'data');
        $this->assertDatabaseHas('equipment', ['id' => $equipment->id, 'quantity' => 5]);
    }

    public function test_store_with_invalid_input_returns_422(): void
    {
        $this->login();

        $this->postJson('/api/loans', ['quantity' => 0])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['equipment_id', 'borrower_nim', 'borrower_name', 'quantity']);
    }

    public function test_quantity_above_available_stock_returns_422(): void
    {
        $this->login();
        $equipment = $this->equipment(['quantity' => 5]);
        Loan::factory()->create(['equipment_id' => $equipment->id, 'quantity' => 3]);

        $this->postJson('/api/loans', $this->payload($equipment, ['quantity' => 3]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['quantity']);

        $this->assertDatabaseCount('loans', 1);

        $this->postJson('/api/loans', $this->payload($equipment, ['quantity' => 2]))->assertCreated();
    }

    public function test_returned_loans_do_not_reduce_available_stock(): void
    {
        $this->login();
        $equipment = $this->equipment(['quantity' => 2]);
        Loan::factory()->returned()->create(['equipment_id' => $equipment->id, 'quantity' => 2]);

        $this->postJson('/api/loans', $this->payload($equipment, ['quantity' => 2]))->assertCreated();
    }

    public function test_heavily_damaged_equipment_returns_422(): void
    {
        $this->login();

        $this->postJson('/api/loans', $this->payload($this->equipment(['condition' => 'rusak berat'])))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['equipment_id']);

        $this->postJson('/api/loans', $this->payload($this->equipment(['condition' => 'rusak ringan'])))
            ->assertCreated();
    }

    public function test_same_nim_cannot_borrow_same_equipment_twice(): void
    {
        $this->login();
        $equipment = $this->equipment();

        $this->postJson('/api/loans', $this->payload($equipment))->assertCreated();
        $this->postJson('/api/loans', $this->payload($equipment))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['equipment_id']);

        $this->assertDatabaseCount('loans', 1);
    }
}
