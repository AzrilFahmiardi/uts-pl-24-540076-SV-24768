<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'equipment' => [
                'id' => $this->equipment->id,
                'code' => $this->equipment->code,
                'name' => $this->equipment->name,
            ],
            'borrower_nim' => $this->borrower_nim,
            'borrower_name' => $this->borrower_name,
            'quantity' => $this->quantity,
            'borrowed_at' => $this->borrowed_at,
            'returned_at' => $this->returned_at,
            'recorded_by' => $this->recorder->name,
        ];
    }
}
