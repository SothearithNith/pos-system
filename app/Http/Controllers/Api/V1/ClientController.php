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
    /** Fields a client Admin must never change on their own client. */
    private const PLATFORM_ONLY_FIELDS = ['is_active', 'created_by', 'expired_at', 'base_currency'];

    /**
     * Platform users are the only ones holding clients.create (see RoleSeeder::PLATFORM_ONLY).
     * Everyone else is limited to their own client.
     */
    private function isPlatform(Request $request): bool
    {
        return $request->user()->can('clients.create');
    }

    private function authorizeOwnClient(Request $request, Client $client): void
    {
        if (! $this->isPlatform($request) && $request->user()->client_id !== $client->id) {
            abort(403, 'You can only access your own client.');
        }
    }

    private function authorizePlatform(Request $request): void
    {
        abort_unless($this->isPlatform($request), 403, 'Only platform users can perform this action.');
    }

    public function index(Request $request)
    {
        $clients = Client::query()
            ->with(['createdBy.roles', 'branches'])
            ->when(! $this->isPlatform($request), function ($query) use ($request) {
                $query->where('id', $request->user()->client_id);
            })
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

    public function show(Request $request, Client $client)
    {
        $this->authorizeOwnClient($request, $client);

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
        $this->authorizePlatform($request);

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
        $this->authorizeOwnClient($request, $client);

        $data = $request->validated();

        // Client admins can edit profile info only, not status/expiry/currency/owner.
        if (! $this->isPlatform($request)) {
            $data = collect($data)->except(self::PLATFORM_ONLY_FIELDS)->all();
        }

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

    public function toggleStatus(Request $request, Client $client)
    {
        $this->authorizePlatform($request);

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

    public function destroy(Request $request, Client $client)
    {
        $this->authorizePlatform($request);

        $id = $client->id;

        $client->delete();

        return response()->json([
            'message' => 'Client deleted successfully with ID ' . $id . '.',
        ]);
    }
}
