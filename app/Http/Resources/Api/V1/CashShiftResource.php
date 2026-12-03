<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CashShiftResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'cash_register_id' => $this->cash_register_id,
            'register' => $this->whenLoaded('register', fn() => ['id' => $this->register->id, 'code' => $this->register->code, 'name_en' => $this->register->name_en, 'location_id' => $this->register->location_id]),
            'cashier_id' => $this->cashier_id,
            'opening_cash' => $this->opening_cash,
            'expected_cash' => $this->expected_cash,
            'closing_cash' => $this->closing_cash,
            'difference' => $this->difference,
            'status' => $this->status,
            'note' => $this->note,
            'opened_at' => $this->opened_at,
            'closed_at' => $this->closed_at,
        ];
    }
}
