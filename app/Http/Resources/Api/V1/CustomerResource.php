<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'customer_group_id' => $this->customer_group_id,
            'group' => new CustomerGroupResource($this->whenLoaded('group')),
            'code' => $this->code,
            'name_en' => $this->name_en,
            'name_kh' => $this->name_kh,
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $this->address,
            'birthday' => $this->birthday?->format('Y-m-d'),
            'note' => $this->note,
            'discount_type' => $this->discount_type,
            'discount_value' => $this->discount_value,
            'total_spent' => $this->total_spent,
            'total_orders' => $this->total_orders,
            'total_discount' => $this->total_discount,
            'first_purchase_at' => $this->first_purchase_at,
            'last_purchase_at' => $this->last_purchase_at,
            'is_default' => (bool) $this->is_default,
            'is_active' => (bool) $this->is_active,
        ];
    }
}
