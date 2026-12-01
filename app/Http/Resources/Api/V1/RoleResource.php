<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $actorClientId = $request->user()?->client_id;

        // can the logged-in user edit this role?
        $editable = $actorClientId
            ? (! $this->is_system && (int) $this->client_id === (int) $actorClientId)
            : true;

        return [
            'id' => $this->id,
            'client_id' => $this->client_id,
            'name' => $this->name,
            'name_kh' => $this->name_kh,
            'is_system' => (bool) $this->is_system,
            'is_platform' => (bool) $this->is_platform,
            'is_active' => (bool) $this->is_active,
            'is_editable' => $editable,
            'is_deletable' => $editable && ! $this->is_system,

            'client' => $this->whenLoaded('client', fn() => $this->client ? [
                'id' => $this->client->id,
                'name_en' => $this->client->name_en,
                'name_kh' => $this->client->name_kh,
            ] : null),

            'permissions_count' => $this->whenCounted('permissions'),
            'users_count' => $this->whenCounted('users'),

            // permission names, e.g. ["sales.view", "sales.create"]
            'permissions' => $this->whenLoaded(
                'permissions',
                fn() => $this->permissions->pluck('name')->values()
            ),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
