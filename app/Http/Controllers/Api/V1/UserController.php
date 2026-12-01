<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UserRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    private array $relations = [
        'client',
        'defaultLocation',
        'locations',
        'roles:id,name,name_kh,client_id,is_system,is_platform',
    ];

    /** Client users can only see/manage users of their own client. */
    private function ensureInScope(Request $request, User $user): void
    {
        $actorClientId = $request->user()->client_id;

        if ($actorClientId && $user->client_id !== $actorClientId) {
            abort(404);
        }
    }

    /**
     * GET /api/v1/users
     * Filters: client_id, type=master|client, role_id, is_active, search, per_page
     */
    public function index(Request $request): JsonResponse
    {
        $actorClientId = $request->user()->client_id;

        $users = User::query()
            ->with($this->relations)
            ->when($actorClientId, fn($q) => $q->where('client_id', $actorClientId))
            ->when(
                ! $actorClientId && $request->filled('client_id'),
                fn($q) => $q->where('client_id', $request->client_id)
            )
            ->when(
                ! $actorClientId && $request->input('type') === 'master',
                fn($q) => $q->whereNull('client_id')
            )
            ->when(
                ! $actorClientId && $request->input('type') === 'client',
                fn($q) => $q->whereNotNull('client_id')
            )
            ->when(
                $request->filled('role_id'),
                fn($q) => $q->whereHas('roles', fn($r) => $r->where('roles.id', $request->role_id))
            )
            ->when(
                $request->has('is_active'),
                fn($q) => $q->where('is_active', $request->boolean('is_active'))
            )
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->search . '%';
                $q->where(fn($w) => $w
                    ->where('name_en', 'ilike', $term)
                    ->orWhere('name_kh', 'ilike', $term)
                    ->orWhere('username', 'ilike', $term));
            })
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 10));

        return response()->json([
            'data' => UserResource::collection($users->getCollection()),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page'    => $users->lastPage(),
                'per_page'     => $users->perPage(),
                'total'        => $users->total(),
            ],
            'message' => 'Users retrieved successfully.',
        ]);
    }

    /** POST /api/v1/users */
    public function store(UserRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data) {
            $user = User::create(Arr::except($data, ['role_id', 'locations']));

            $user->syncRoles([(int) $data['role_id']]);

            if (! empty($data['locations'])) {
                $user->locations()->sync($data['locations']);
            }

            return $user;
        });

        return response()->json([
            'data'    => new UserResource($user->load($this->relations)),
            'message' => 'User created successfully.',
        ], 201);
    }

    /** GET /api/v1/users/{user} */
    public function show(Request $request, User $user): JsonResponse
    {
        $this->ensureInScope($request, $user);

        return response()->json([
            'data'    => new UserResource($user->load($this->relations)),
            'message' => 'User retrieved successfully.',
        ]);
    }

    /** PUT|PATCH /api/v1/users/{user} */
    public function update(UserRequest $request, User $user): JsonResponse
    {
        $this->ensureInScope($request, $user);

        $data = $request->validated();

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $newClientId   = array_key_exists('client_id', $data) ? $data['client_id'] : $user->client_id;
        $isMaster      = is_null($newClientId);
        $clientChanged = array_key_exists('client_id', $data) && $data['client_id'] != $user->client_id;

        // null = leave locations unchanged, array = sync to this list
        $locations = null;

        if ($isMaster) {
            // Master: no locations, no pos_pin
            $data['default_location_id'] = null;
            $data['pos_pin']             = null;
            $locations                   = [];
        } elseif ($clientChanged) {
            // Moved to another client: old locations are invalid
            $data['default_location_id'] = $data['default_location_id'] ?? null;
            $locations                   = $data['locations'] ?? [];
        } elseif (array_key_exists('locations', $data)) {
            $locations = $data['locations'];
        }

        DB::transaction(function () use ($user, $data, $locations) {
            $user->update(Arr::except($data, ['role_id', 'locations']));

            if (array_key_exists('role_id', $data)) {
                $user->syncRoles([(int) $data['role_id']]);
            }

            if ($locations !== null) {
                $user->locations()->sync($locations);
            }

            // Deactivated users lose API access immediately
            if (array_key_exists('is_active', $data) && ! $data['is_active']) {
                $user->tokens()->delete();
            }
        });

        return response()->json([
            'data'    => new UserResource($user->fresh($this->relations)),
            'message' => 'User updated successfully.',
        ]);
    }

    /** DELETE /api/v1/users/{user} */
    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->ensureInScope($request, $user);

        if ($request->user()->id === $user->id) {
            return response()->json(['message' => 'You cannot delete your own account.'], 422);
        }

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->roles()->detach();
            $user->locations()->detach();
            $user->delete();
        });

        return response()->json(['message' => 'User deleted successfully.']);
    }
}
