<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ClientRequest;
use App\Http\Resources\Api\V1\ClientResource;
use App\Models\Client;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $client = Client::query()
            ->with('createdBy.roles')
            ->when($request->has('is_active'), function ($query) use ($request) {
                $query->where('is_active', $request->boolean('is_active'));
            })
            ->orderBy('id', 'desc')
            ->paginate($request->input('per_page', 10));
        return ClientResource::collection($client)
            ->additional([
                'message' => 'Size retrieved successfully.'
            ]);
    }

    public function show(Client $client)
    {
        $client->load('createdBy.roles');

        return (new ClientResource($client))->additional([
            'message' => 'Client retrieved successfully with ID ' . $client->id . '.',
        ]);
    }

    public function store(ClientRequest $request)
    {
        $client = Client::create($request->validated());
        return (new ClientResource($client))
            ->additional(['Client created successfully.']);
    }
}
