<?php

namespace App\Livewire\Admin\Setting\Roles;

use App\Livewire\Concerns\WithAlerts;
use App\Models\Client;
use App\Models\Menu;
use App\Models\Role;
use App\Support\PermissionCatalog;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Permission;

#[Layout('layouts.app')]
class RoleList extends Component
{
    use WithPagination, WithAlerts;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = ''; // '', '1', '0'

    /** '', 'platform', 'default' (shared by every client), or a client id */
    #[Url(except: '')]
    public string $clientFilter = '';

    /** 'client' = Platform / Default / each client, roles indented; 'list' = roles only */
    #[Url(except: 'client')]
    public string $view = 'client';

    public int $perPage = 10;

    // Form state (field names match RoleRequest)
    public bool $showForm = false;
    public bool $readonly = false;          // viewing a role the user may not change
    public ?int $editingId = null;
    public bool $editingSystem = false;     // default role: its name is fixed

    public string $client_id = '';          // '' = default / platform role
    public string $name = '';
    public string $name_kh = '';
    public bool $is_platform = false;
    public bool $is_active = true;
    public array $permissions = [];         // permission names, e.g. "sales.view"

    public ?int $confirmingDeleteId = null;

    /* ---------------------------------------------------------------
     | Scope (same rules as RoleController)
     * ------------------------------------------------------------- */

    #[Computed]
    public function scopedClientId(): ?int
    {
        return auth()->user()->client_id ?: null;
    }

    /** Roles the user can see: client users get default roles + their own (platform roles hidden). */
    private function baseQuery()
    {
        $cid = $this->scopedClientId;

        return Role::query()
            ->whereNotIn('id', [1])
            ->where('guard_name', 'web')
            ->when($cid, fn($q) => $q->where(fn($w) => $w
                ->where('client_id', $cid)
                ->orWhere(fn($d) => $d->whereNull('client_id')->where('is_platform', false))));
    }

    private function findVisible(int $id): Role
    {
        $role = Role::findOrFail($id);

        if ($cid = $this->scopedClientId) {
            $visible = (int) $role->client_id === $cid
                || (is_null($role->client_id) && ! $role->is_platform);

            abort_unless($visible, 404);
        }

        return $role;
    }

    /** Client users can only change their own, non-system roles. */
    private function canManage(Role $role): bool
    {
        $cid = $this->scopedClientId;

        return ! $cid || (! $role->is_system && (int) $role->client_id === $cid);
    }

    private function findManageable(int $id): Role
    {
        $role = $this->findVisible($id);

        abort_unless($this->canManage($role), 403, __('Default roles cannot be edited or deleted.'));

        return $role;
    }

    /* ---------------------------------------------------------------
     | Lookups
     * ------------------------------------------------------------- */

    #[Computed]
    public function filterClients()
    {
        return $this->scopedClientId
            ? collect()
            : Client::query()->orderBy('name_en')->get(['id', 'name_en']);
    }

    #[Computed]
    public function clientOptions()
    {
        return $this->scopedClientId
            ? collect()
            : Client::query()->where('is_active', true)->orderBy('name_en')->get(['id', 'name_en', 'name_kh']);
    }

    #[Computed]
    public function editingClientName(): ?string
    {
        return $this->editingId && $this->client_id !== ''
            ? Client::whereKey((int) $this->client_id)->value('name_en')
            : null;
    }

    /** Permission names the user may grant (PermissionCatalog, same as the API). */
    private function grantable(): Collection
    {
        $platform = ! $this->scopedClientId && $this->client_id === '' && $this->is_platform;

        return PermissionCatalog::grantableBy(auth()->user(), $platform)->pluck('name');
    }

    /**
     * Permission matrix laid out like the sidebar menu: one section per menu group
     * (Sales & Cash, Inventory, Settings...), each with a row per child menu.
     *
     * [['key' => 'settings', 'label' => 'Settings', 'icon' => 'bi bi-gear', 'names' => [...all names...],
     *   'rows' => [['module' => 'users', 'label' => 'Users', 'icon' => '...', 'actions' => [['name' => 'users.view', 'action' => 'view']]]]]]
     */
    #[Computed]
    public function sections(): array
    {
        $names = $this->readonly ? collect($this->permissions) : $this->grantable();

        $byModule = $names->unique()->values()
            ->groupBy(fn($n) => Str::before($n, '.'))
            ->map(fn($items) => $items->map(fn($n) => ['name' => $n, 'action' => Str::after($n, '.')])->all());

        $menus = Menu::query()->where('is_active', true)->orderBy('sort_order')
            ->get(['id', 'parent_id', 'name_en', 'icon', 'permission_name']);

        $moduleOf = fn(?string $perm) => $perm ? Str::before($perm, '.') : null;
        $used = [];
        $sections = [];

        $row = function (?string $module, string $label, ?string $icon) use ($byModule, &$used) {
            if (! $module || ! $byModule->has($module) || isset($used[$module])) {
                return null;
            }
            $used[$module] = true;

            return ['module' => $module, 'label' => $label, 'icon' => $icon, 'actions' => $byModule[$module]];
        };

        foreach ($menus->whereNull('parent_id') as $parent) {
            $children = $menus->where('parent_id', $parent->id);
            $rows = [];

            // the group's own permission (e.g. settings.view) = "show this menu"
            $own = $row($moduleOf($parent->permission_name), $children->isEmpty() ? __($parent->name_en) : __('Show menu'), $parent->icon);
            if ($own) {
                $rows[] = $own;
            }

            foreach ($children as $child) {
                if ($r = $row($moduleOf($child->permission_name), __($child->name_en), $child->icon)) {
                    $rows[] = $r;
                }
            }

            if ($rows) {
                $sections[] = [
                    'key' => Str::slug($parent->name_en),
                    'label' => __($parent->name_en),
                    'icon' => $parent->icon,
                    'single' => $children->isEmpty(),
                    'rows' => $rows,
                    'names' => collect($rows)->pluck('actions')->flatten(1)->pluck('name')->all(),
                ];
            }
        }

        // permissions that are not attached to any menu
        $rest = [];
        foreach ($byModule as $module => $actions) {
            if (! isset($used[$module])) {
                $rest[] = ['module' => $module, 'label' => __(Str::headline($module)), 'icon' => 'bi bi-dot', 'actions' => $actions];
            }
        }
        if ($rest) {
            $sections[] = [
                'key' => 'other',
                'label' => __('Other'),
                'icon' => 'bi bi-three-dots',
                'single' => false,
                'rows' => $rest,
                'names' => collect($rest)->pluck('actions')->flatten(1)->pluck('name')->all(),
            ];
        }

        return $sections;
    }

    /* ---------------------------------------------------------------
     | Validation (mirrors RoleRequest)
     * ------------------------------------------------------------- */

    protected function rules(): array
    {
        $isUpdate = (bool) $this->editingId;
        $clientId = $this->client_id !== '' ? (int) $this->client_id : null;

        $name = ['required', 'string', 'max:191'];

        if ($this->editingSystem) {
            // default role names are fixed (sending the same name is fine)
            $name[] = Rule::in([Role::whereKey($this->editingId)->value('name')]);
        } else {
            // unique inside the same client (or among default roles when there is no client)
            $name[] = Rule::unique('roles', 'name')
                ->where('guard_name', 'web')
                ->where(fn($q) => $clientId === null ? $q->whereNull('client_id') : $q->where('client_id', $clientId))
                ->ignore($this->editingId);

            // a client role cannot reuse a default role name
            if ($clientId !== null) {
                $name[] = Rule::unique('roles', 'name')->where('guard_name', 'web')->whereNull('client_id');
            }
        }

        $rules = [
            'name' => $name,
            'name_kh' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['string', 'distinct', Rule::in($this->grantable()->all())],
        ];

        if (! $isUpdate) {
            $rules['client_id'] = ['nullable', 'integer', Rule::exists('clients', 'id')];
            $rules['is_platform'] = ['boolean'];
        }

        return $rules;
    }

    protected function messages(): array
    {
        return [
            'name.required' => __('The role name is required.'),
            'name.unique' => __('This role name already exists.'),
            'name.max' => __('The role name is too long.'),
            'name_kh.max' => __('The Khmer name is too long.'),
            'name.in' => __('The name of a default role cannot be changed.'),
            'client_id.exists' => __('The selected client does not exist.'),
            'permissions.required' => __('Select at least one permission.'),
            'permissions.min' => __('Select at least one permission.'),
            'permissions.*.in' => __('You cannot grant the permission ":input".'),
        ];
    }

    /* ---------------------------------------------------------------
     | Filters
     * ------------------------------------------------------------- */

    public function updatedSearch(): void
    {
        $this->resetPage();
    }
    public function updatedStatus(): void
    {
        $this->resetPage();
    }
    public function updatedClientFilter(): void
    {
        $this->resetPage();
    }
    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function updatedView(): void
    {
        $this->view = $this->view === 'list' ? 'list' : 'client';
        $this->resetPage();
    }

    /** The grantable permissions depend on the role's owner and platform flag: drop what no longer applies. */
    private function prunePermissions(): void
    {
        $this->permissions = array_values(array_intersect($this->permissions, $this->grantable()->all()));
    }

    public function updatedClientId(): void
    {
        if ($this->client_id !== '') {
            $this->is_platform = false;
        }

        $this->prunePermissions();
    }

    public function updatedIsPlatform(): void
    {
        $this->prunePermissions();
    }

    /* ---------------------------------------------------------------
     | Permission matrix helpers
     * ------------------------------------------------------------- */

    public function toggleModule(string $module): void
    {
        if ($this->readonly) {
            return;
        }

        $names = $this->grantable()->filter(fn($n) => Str::before($n, '.') === $module)->values();

        $allSelected = $names->isNotEmpty() && $names->every(fn($n) => in_array($n, $this->permissions, true));

        $this->permissions = $allSelected
            ? array_values(array_diff($this->permissions, $names->all()))
            : array_values(array_unique(array_merge($this->permissions, $names->all())));
    }

    /** Tick / untick everything in a menu group (e.g. all of Settings and its children) in one click. */
    public function toggleSection(string $key): void
    {
        if ($this->readonly) {
            return;
        }

        $section = collect($this->sections)->firstWhere('key', $key);
        $names = collect($section['names'] ?? []);

        $allSelected = $names->isNotEmpty() && $names->every(fn($n) => in_array($n, $this->permissions, true));

        $this->permissions = $allSelected
            ? array_values(array_diff($this->permissions, $names->all()))
            : array_values(array_unique(array_merge($this->permissions, $names->all())));
    }

    public function selectAllPermissions(): void
    {
        if (! $this->readonly) {
            $this->permissions = $this->grantable()->values()->all();
        }
    }

    public function clearPermissions(): void
    {
        if (! $this->readonly) {
            $this->permissions = [];
        }
    }

    /* ---------------------------------------------------------------
     | Form actions
     * ------------------------------------------------------------- */

    public function create(): void
    {
        $this->resetForm();

        if ($this->scopedClientId) {
            $this->client_id = (string) $this->scopedClientId;
        } elseif (ctype_digit($this->clientFilter)) {
            $this->client_id = $this->clientFilter;
        } elseif ($this->clientFilter === 'platform') {
            $this->is_platform = true;
        }

        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $role = $this->findVisible($id);

        $this->resetForm();
        $this->editingId = $role->id;
        $this->editingSystem = (bool) $role->is_system;
        $this->readonly = ! $this->canManage($role);
        $this->client_id = (string) ($role->client_id ?? ''); // the owner never changes after creation
        $this->name = (string) $role->name;
        $this->name_kh = (string) $role->name_kh;
        $this->is_platform = (bool) $role->is_platform;
        $this->is_active = (bool) $role->is_active;
        $this->permissions = $role->permissions()->pluck('name')->all();

        if (! $this->readonly) {
            // keep only what the user is allowed to grant, so the form validates
            $this->prunePermissions();
        }

        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function save(): void
    {
        if ($this->readonly) {
            return;
        }

        $existing = $this->editingId ? $this->findManageable($this->editingId) : null;

        if ($existing) {
            // owner and platform flag never change after creation
            $this->client_id = (string) ($existing->client_id ?? '');
            $this->is_platform = (bool) $existing->is_platform;
        } elseif ($this->scopedClientId) {
            $this->client_id = (string) $this->scopedClientId;
            $this->is_platform = false;
        }

        $validated = $this->validate();
        $validated['name_kh'] = ($validated['name_kh'] ?? '') !== '' ? $validated['name_kh'] : null;

        $permissionModels = Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', $validated['permissions'])
            ->get();

        DB::transaction(function () use ($existing, $validated, $permissionModels) {
            if ($existing) {
                $existing->update(Arr::only($validated, ['name', 'name_kh', 'is_active']));
                $existing->syncPermissions($permissionModels);

                return;
            }

            $clientId = $this->client_id !== '' ? (int) $this->client_id : null;

            // Role::query()->create() on purpose (same as the API): Spatie's Role::create() refuses
            // the same name for a different client, but names are unique per client here.
            $role = Role::query()->create([
                'client_id' => $clientId,
                'name' => $validated['name'],
                'name_kh' => $validated['name_kh'] ?? null,
                'guard_name' => 'web',
                'is_system' => is_null($clientId),      // no client = default role
                'is_platform' => is_null($clientId) && ! $this->scopedClientId && $this->is_platform,
                'is_active' => $validated['is_active'] ?? true,
            ]);

            $role->syncPermissions($permissionModels);
        });

        $message = $existing ? __('Role updated successfully.') : __('Role created successfully.');

        $this->closeForm();
        $this->toast('success', $message);
    }

    public function toggleStatus(int $id): void
    {
        $role = $this->findManageable($id);
        $role->update(['is_active' => ! $role->is_active]);

        $this->toast('success', $role->is_active
            ? __('Role activated successfully.')
            : __('Role deactivated successfully.'));
    }

    public function confirmDelete(int $id): void
    {
        $role = $this->findManageable($id);

        if ($role->is_system) {
            $this->toast('error', __('Default roles cannot be deleted.'));
            return;
        }

        $this->confirmingDeleteId = $id;
    }

    public function delete(): void
    {
        $role = $this->findManageable((int) $this->confirmingDeleteId);

        $this->confirmingDeleteId = null;

        if ($role->is_system) {
            $this->toast('error', __('Default roles cannot be deleted.'));
            return;
        }

        $inUse = DB::table(config('permission.table_names.model_has_roles'))
            ->where('role_id', $role->id)
            ->exists();

        if ($inUse) {
            $this->toast('error', __('This role is assigned to users. Reassign them or deactivate the role instead.'));
            return;
        }

        $role->delete();

        $this->toast('success', __('Role deleted successfully.'));
    }

    private function resetForm(): void
    {
        $this->reset([
            'editingId',
            'editingSystem',
            'readonly',
            'client_id',
            'name',
            'name_kh',
            'is_platform',
            'is_active',
            'permissions',
        ]);
        $this->resetValidation();
    }

    public function render()
    {
        $base = $this->baseQuery();

        $stats = [
            'total' => (clone $base)->count(),
            'active' => (clone $base)->where('is_active', true)->count(),
            'inactive' => (clone $base)->where('is_active', false)->count(),
            'platform' => (clone $base)->where('is_platform', true)->count(),
        ];

        // 'client' groups roles as Platform / Default / each client (platform users only);
        // 'list' shows roles only. Client users always get the plain list.
        $isGrouped = ! $this->scopedClientId && $this->view !== 'list';
        $mode = $isGrouped ? 'client' : 'list';

        $roles = (clone $base)
            ->with('client:id,name_en,name_kh,logo,is_active')
            ->withCount(['permissions', 'users'])
            ->when(! $this->scopedClientId && $this->clientFilter === 'platform', fn($q) => $q->where('is_platform', true))
            ->when(! $this->scopedClientId && $this->clientFilter === 'default', fn($q) => $q->whereNull('client_id')->where('is_platform', false))
            ->when(! $this->scopedClientId && ctype_digit($this->clientFilter), fn($q) => $q->where('client_id', (int) $this->clientFilter))
            ->when($this->status !== '', fn($q) => $q->where('is_active', $this->status === '1'))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->where(fn($w) => $w->where('name', 'ilike', $term)->orWhere('name_kh', 'ilike', $term));
            })
            ->when(
                $isGrouped,
                fn($q) => $q
                    ->orderByRaw('CASE WHEN is_platform THEN 0 WHEN client_id IS NULL THEN 1 ELSE 2 END')
                    ->orderBy(Client::select('name_en')->whereColumn('clients.id', 'roles.client_id'))
                    ->orderByDesc('is_system')
                    ->orderBy('id'),
                fn($q) => $q->orderByDesc('is_system')->orderBy('id'),
            )
            ->paginate($this->perPage);

        // Group the current page: platform roles, default roles, then each client
        $groups = $isGrouped
            ? $roles->getCollection()->groupBy(fn($r) => $r->is_platform ? 'platform' : ($r->client_id ?? 'default'))
            : collect([0 => $roles->getCollection()]);

        $actor = $this->scopedClientId;
        $manageable = $roles->getCollection()->mapWithKeys(fn($r) => [
            $r->id => ! $actor || (! $r->is_system && (int) $r->client_id === $actor),
        ]);

        return view('livewire.admin.setting.roles.role-list', compact('roles', 'groups', 'stats', 'isGrouped', 'mode', 'manageable'))
            ->title('Roles');
    }
}
