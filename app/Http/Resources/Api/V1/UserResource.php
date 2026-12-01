<?php

namespace App\Http\Resources\Api\V1;

use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isMaster = is_null($this->client_id);

        return [
            'id'        => $this->id,
            'username'  => $this->username,
            'name_en'   => $this->name_en,
            'name_kh'   => $this->name_kh,
            'is_active' => $this->is_active,
            'is_master' => $isMaster,
            'client_id' => $this->client_id,

            'client' => $this->whenLoaded('client', fn() => $this->client ? [
                'id'            => $this->client->id,
                'name_en'       => $this->client->name_en,
                'name_kh'       => $this->client->name_kh,
                'logo'          => $this->client->logo,
                'base_currency' => $this->client->base_currency,
                'expired_at'    => $this->client->expired_at,
            ] : null),

            'role_id' => $this->whenLoaded('roles', fn() => $this->roles->first()?->id),
            'role'    => $this->whenLoaded('roles', function () {
                $role = $this->roles->first();

                return $role ? [
                    'id'          => $role->id,
                    'name'        => $role->name,
                    'name_kh'     => $role->name_kh,
                    'client_id'   => $role->client_id,
                    'is_system'   => (bool) $role->is_system,
                    'is_platform' => (bool) $role->is_platform,
                ] : null;
            }),

            // Client-only fields
            $this->mergeWhen(! $isMaster, fn() => [
                'has_pos_pin'         => ! empty($this->pos_pin),
                'default_location_id' => $this->default_location_id,

                'default_location' => $this->whenLoaded('defaultLocation', fn() => $this->defaultLocation ? [
                    'id'      => $this->defaultLocation->id,
                    'name_en' => $this->defaultLocation->name_en,
                    'name_kh' => $this->defaultLocation->name_kh,
                ] : null),

                'locations' => $this->whenLoaded('locations', fn() => $this->locations->map(fn($l) => [
                    'id'      => $l->id,
                    'name_en' => $l->name_en,
                    'name_kh' => $l->name_kh,
                ])->values()),
            ]),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
