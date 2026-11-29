<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ClientRequest;
use App\Http\Resources\Api\V1\ClientResource;
use App\Models\Client;
use App\Services\ImageUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $clients = Client::query()
            ->with(['createdBy.roles', 'branches'])
            ->when($request->has('is_active'), function ($query) use ($request) {
                $query->where('is_active', $request->boolean('is_active'));
            })
            ->orderBy('id', 'desc')
            ->paginate($request->input('per_page', 10));

        return ClientResource::collection($clients)
            ->additional([
                'message' => 'Clients retrieved successfully.',
            ]);
    }

    public function show(Client $client)
    {
        $client->load(['createdBy.roles', 'branches']);

        return (new ClientResource($client))
            ->additional([
                'message' => 'Client retrieved successfully with ID ' . $client->id . '.',
            ]);
    }

    public function store(
        ClientRequest $request,
        ImageUploadService $imageService
    ) {
        $data = $request->validated();

        if ($request->hasFile('logo')) {
            $data['logo'] = $imageService->upload(
                $request->file('logo'),
                'clients/logos'
            );
        }

        $client = DB::transaction(function () use ($data) {
            $client = Client::create($data);

            $client->branches()->create([
                'name_en' => 'Head Office',
                'name_kh' => 'ទីស្នាក់ការកណ្តាល',
                'abbreviation' => 'HO',
                'logo' => null,
                'phone' => null,
                'address' => $client->address,
                'is_active' => true,
                'created_by' => $client->created_by,
            ]);

            return $client;
        });

        $client->load(['createdBy.roles', 'branches']);

        return (new ClientResource($client))
            ->additional([
                'message' => 'Client created successfully.',
            ]);
    }

    public function update(
        ClientRequest $request,
        Client $client,
        ImageUploadService $imageService
    ) {
        $data = $request->validated();

        if ($request->hasFile('logo')) {
            $data['logo'] = $imageService->upload(
                $request->file('logo'),
                'clients/logos'
            );
        }

        $client->update($data);

        $client->load(['createdBy.roles', 'branches']);

        return (new ClientResource($client))
            ->additional([
                'message' => 'Client updated successfully.',
            ]);
    }

    public function toggleStatus(Client $client)
    {
        $client->update([
            'is_active' => !$client->is_active,
        ]);

        $status = $client->is_active ? 'activated' : 'deactivated';

        $client->load(['createdBy.roles', 'branches']);

        return (new ClientResource($client))
            ->additional([
                'message' => "Client {$status} successfully.",
            ]);
    }

    public function destroy(Client $client)
    {
        $id = $client->id;

        $client->delete();

        return response()->json([
            'message' => 'Client deleted successfully with ID ' . $id . '.',
        ]);
    }
}
