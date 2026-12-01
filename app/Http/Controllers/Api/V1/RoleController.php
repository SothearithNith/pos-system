<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RoleRequest;
use App\Http\Resources\Api\V1\RoleResource;
use App\Models\Role;
use App\Support\PermissionCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;

class RoleController extends Controller
{
    private function ensureVisible(Request $request, Role $role): void
    {
        $clientId = $request->user()->client_id;

        if (! $clientId) {
            return;
        }

        $visible = (int) $role->client_id === (int) $clientId
            || (is_null($role->client_id) && ! $role->is_platform);

        abort_unless($visible, 404);
    }

    /** Client users can only change their own, non-system roles. */
    private function ensureManageable(Request $request, Role $role): void
    {
        $this->ensureVisible($request, $role);

        $clientId = $request->user()->client_id;

        if ($clientId && ($role->is_system || (int) $role->client_id !== (int) $clientId)) {
            abort(403, 'Default roles cannot be edited or deleted.');
        }
    }

    private function permissionModels(array $names)
    {
        return Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', $names)
            ->get();
    }

    /**
     * GET /roles
     * Filters: client_id, type=default|client|platform (master only), is_active, search, per_page
     */
    public function index(Request $request)
    {
        $cid = $request->user()->client_id;

        $roles = Role::query()
            ->where('guard_name', 'web')
            ->with('client:id,name_en,name_kh')
            ->withCount(['permissions', 'users'])
            // client users: default roles + own roles (platform roles are hidden)
            ->when($cid, fn($q) => $q->where(fn($w) => $w
                ->where('client_id', $cid)
                ->orWhere(fn($d) => $d->whereNull('client_id')->where('is_platform', false))))
            // master filters
            ->when(
                ! $cid && $request->filled('client_id'),
                fn($q) => $q->where('client_id', $request->client_id)
            )
            ->when(
                ! $cid && $request->input('type') === 'default',
                fn($q) => $q->whereNull('client_id')->where('is_platform', false)
            )
            ->when(
                ! $cid && $request->input('type') === 'platform',
                fn($q) => $q->where('is_platform', true)
            )
            ->when(
                ! $cid && $request->input('type') === 'client',
                fn($q) => $q->whereNotNull('client_id')
            )
            ->when(
                $request->has('is_active'),
                fn($q) => $q->where('is_active', $request->boolean('is_active'))
            )
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->search . '%';
                $q->where(fn($w) => $w
                    ->where('name', 'ilike', $term)
                    ->orWhere('name_kh', 'ilike', $term));
            })
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->paginate($request->integer('per_page', 10));

        return RoleResource::collection($roles)
            ->additional(['message' => 'Roles retrieved successfully.']);
    }

    /**
     * GET /roles/options?client_id=1
     * Roles that can be assigned to a user (used by the user form).
     * - client user: always their own client
     * - master + client_id: roles for that client (default roles + the client's own)
     * - master without client_id: platform roles (for creating a Master user)
     */
    public function options(Request $request): JsonResponse
    {
        $clientId = $request->user()->client_id ?: $request->input('client_id');

        $query = $clientId
            ? Role::availableFor((int) $clientId)
            : Role::query()->where('is_active', true)->where('is_platform', true)->whereNull('client_id');

        $roles = $query
            ->where('guard_name', 'web')
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get(['id', 'client_id', 'name', 'name_kh', 'is_system']);

        return response()->json([
            'data'    => $roles,
            'message' => 'Role options retrieved successfully.',
        ]);
    }

    /**
     * GET /permissions
     * Permission matrix grouped by module, only what the user can grant.
     * Master: add ?is_platform=1 to include platform-only permissions.
     */
    public function permissions(Request $request): JsonResponse
    {
        $actor    = $request->user();
        $platform = ! $actor->client_id && $request->boolean('is_platform');

        $data = PermissionCatalog::grantableBy($actor, $platform)
            ->groupBy(fn($p) => Str::before($p->name, '.'))
            ->map(fn($items, $module) => [
                'module'  => $module,
                'actions' => $items->map(fn($p) => [
                    'id'     => $p->id,
                    'name'   => $p->name,
                    'action' => Str::after($p->name, '.'),
                ])->values(),
            ])
            ->values();

        return response()->json([
            'data'    => $data,
            'message' => 'Permissions retrieved successfully.',
        ]);
    }

    /** GET /roles/{role} */
    public function show(Request $request, Role $role)
    {
        $this->ensureVisible($request, $role);

        $role->load(['client:id,name_en,name_kh', 'permissions:id,name'])
            ->loadCount(['permissions', 'users']);

        return (new RoleResource($role))
            ->additional(['message' => 'Role retrieved successfully.']);
    }

    /** POST /roles */
    public function store(RoleRequest $request)
    {
        $data     = $request->validated();
        $clientId = $data['client_id'] ?? null;

        $role = DB::transaction(function () use ($data, $clientId) {
            // Role::query()->create() on purpose: Spatie's Role::create() refuses the same
            // name even for a different client, but names are unique per client here.
            $role = Role::query()->create([
                'client_id'   => $clientId,
                'name'        => $data['name'],
                'name_kh'     => $data['name_kh'] ?? null,
                'guard_name'  => 'web',
                'is_system'   => is_null($clientId),   // created by Master without a client = default role
                'is_platform' => is_null($clientId) && ! empty($data['is_platform']),
                'is_active'   => $data['is_active'] ?? true,
            ]);

            $role->syncPermissions($this->permissionModels($data['permissions']));

            return $role;
        });

        $role->load(['client:id,name_en,name_kh', 'permissions:id,name'])
            ->loadCount(['permissions', 'users']);

        return (new RoleResource($role))
            ->additional(['message' => 'Role created successfully.'])
            ->response()
            ->setStatusCode(201);
    }

    /** PUT|PATCH /roles/{role} */
    public function update(RoleRequest $request, Role $role)
    {
        $this->ensureManageable($request, $role);

        $data = $request->validated();

        DB::transaction(function () use ($role, $data) {
            $role->update(Arr::only($data, ['name', 'name_kh', 'is_active']));

            if (array_key_exists('permissions', $data)) {
                $role->syncPermissions($this->permissionModels($data['permissions']));
            }
        });

        $role->load(['client:id,name_en,name_kh', 'permissions:id,name'])
            ->loadCount(['permissions', 'users']);

        return (new RoleResource($role))
            ->additional(['message' => 'Role updated successfully.']);
    }

    /** PATCH /roles/{role}/toggle-status */
    public function toggleStatus(Request $request, Role $role)
    {
        $this->ensureManageable($request, $role);

        $role->update(['is_active' => ! $role->is_active]);

        $status = $role->is_active ? 'activated' : 'deactivated';

        $role->load('client:id,name_en,name_kh')->loadCount(['permissions', 'users']);

        return (new RoleResource($role))
            ->additional(['message' => "Role {$status} successfully."]);
    }

    /** DELETE /roles/{role} */
    public function destroy(Request $request, Role $role): JsonResponse
    {
        $this->ensureManageable($request, $role);

        if ($role->is_system) {
            return response()->json(['message' => 'Default roles cannot be deleted.'], 422);
        }

        $inUse = DB::table(config('permission.table_names.model_has_roles'))
            ->where('role_id', $role->id)
            ->exists();

        if ($inUse) {
            return response()->json([
                'message' => 'This role is assigned to users. Reassign them or deactivate the role instead.',
            ], 422);
        }

        $role->delete();

        return response()->json(['message' => 'Role deleted successfully.']);
    }
}
