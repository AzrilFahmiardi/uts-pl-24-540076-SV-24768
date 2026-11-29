<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * AC1 pada permintaan bersamaan: permintaan untuk NIM yang sama harus bergiliran.
 */
class LoanLockTest extends TestCase
{
    use RefreshDatabase;

    public function test_loan_waits_for_other_request_of_same_nim_then_returns_409(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $equipment = Equipment::factory()->create(['condition' => 'baik', 'quantity' => 5]);

        // Meniru permintaan lain untuk NIM ini yang belum selesai.
        $otherRequest = Cache::lock('loan-nim:'.sha1('24/111111/sv/11111'), 30);
        $this->assertTrue($otherRequest->get());

        $this->postJson('/api/loans', [
            'equipment_id' => $equipment->id,
            'borrower_nim' => '24/111111/SV/11111',
            'borrower_name' => 'Budi Santoso',
            'quantity' => 1,
        ])->assertStatus(409);

        $this->assertDatabaseCount('loans', 0);
        $otherRequest->release();
    }
}
