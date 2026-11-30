<?php

namespace App\Http\Resources\Api\V1;

use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentMethodResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $imageService = app(ImageUploadService::class);
        return [
            'id' => $this->id,
            'client_id' => $this->whenLoaded('client', function () use ($imageService) {
                return [
                    'id' => $this->client->id,
                    'name_en' => $this->client->name_en,
                    'name_kh' => $this->client->name_kh,
                    'logo' => $this->client->logo,
                    'logo_url' => $imageService->url($this->client->logo),
                ];
            }),
            'name_en' => $this->name_en,
            'name_kh' => $this->name_kh,
            'type' => $this->type,
            'is_cash' => $this->is_cash,
            'is_default' => $this->is_default,
            'sort_order' => $this->order,
            'is_active' => $this->is_active,
        ];
    }
}
