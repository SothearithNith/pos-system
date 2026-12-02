<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DiscountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                  => $this->id,
            'code'                => $this->code,
            'name_en'             => $this->name_en,
            'name_kh'             => $this->name_kh,
            'type'                => $this->type,
            'value'               => $this->value,
            'scope'               => $this->scope,
            'customer_group_id'   => $this->customer_group_id,
            'group'               => new CustomerGroupResource($this->whenLoaded('group')),
            'min_order_amount'    => $this->min_order_amount,
            'max_discount_amount' => $this->max_discount_amount,
            'starts_at'           => $this->starts_at,
            'ends_at'             => $this->ends_at,
            'usage_limit'         => $this->usage_limit,
            'used_count'          => $this->used_count,
            'is_active'           => $this->is_active,
            'products'            => $this->whenLoaded('products', fn() => $this->products->map(fn($p) => [
                'id' => $p->id,
                'name_en' => $p->name_en,
                'name_kh' => $p->name_kh,
            ])),
            'categories'          => $this->whenLoaded('categories', fn() => $this->categories->map(fn($c) => [
                'id' => $c->id,
                'name_en' => $c->name_en,
                'name_kh' => $c->name_kh,
            ])),
        ];
    }
}
