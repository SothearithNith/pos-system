<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserLocationController extends Controller
{
    /** GET /users/{user}/locations */
    public function show(Request $request, int $user): JsonResponse
    {
        $u = User::where('client_id', $request->user()->client_id)->findOrFail($user);

        return response()->json(['data' => [
            'user_id'             => $u->id,
            'default_location_id' => $u->default_location_id,
            'location_ids'        => $u->locations()->pluck('stock_locations.id'),
        ]]);
    }

    /** PUT /users/{user}/locations: replaces the list */
    public function update(Request $request, int $user): JsonResponse
    {
        $clientId = $request->user()->client_id;
        $u        = User::where('client_id', $clientId)->findOrFail($user);
        $exists   = Rule::exists('stock_locations', 'id')->where('client_id', $clientId);

        $data = $request->validate([
            'location_ids'        => ['present', 'array'],
            'location_ids.*'      => ['integer', $exists],
            'default_location_id' => ['nullable', 'integer', $exists],
        ]);

        $ids = collect($data['location_ids']);

        // the default location must also be an allowed location
        if (! empty($data['default_location_id'])) {
            $ids->push($data['default_location_id']);
        }

        DB::transaction(function () use ($u, $ids, $data) {
            $u->locations()->sync($ids->unique()->values()->all());

            if (array_key_exists('default_location_id', $data)) {
                $u->forceFill(['default_location_id' => $data['default_location_id']])->save();
            }
        });

        return $this->show($request, $user);
    }
}
