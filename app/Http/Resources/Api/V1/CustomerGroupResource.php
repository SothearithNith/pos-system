<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerGroupResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name_en' => $this->name_en,
            'name_kh' => $this->name_kh,
            'discount_type' => $this->discount_type,
            'discount_value' => $this->discount_value,
            'min_total_spent' => $this->min_total_spent,
            'is_default' => $this->is_default,
            'is_active' => $this->is_active,
            'customers_count' => $this->whenCounted('customers'),
        ];
    }
}
