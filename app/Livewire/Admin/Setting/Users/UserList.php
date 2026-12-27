<?php

namespace App\Livewire\Admin\Setting\Users;

use App\Livewire\Concerns\WithAlerts;
use App\Models\Client;
use App\Models\StockLocation;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Users')]
class UserList extends Component
{
    use WithPagination, WithAlerts;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = ''; // '', '1', '0'

    /** '', 'master' (no client), or a client id */
    #[Url(except: '')]
    public string $clientFilter = '';

    #[Url(except: '')]
    public string $roleFilter = '';

    /** 'client' = clients with their users indented (Master users first), 'list' = users only */
    #[Url(except: 'client')]
    public string $view = 'client';

    public int $perPage = 10;

    // Form state (field names match UserRequest)
    public bool $showForm = false;
    public ?int $editingId = null;

    public string $client_id = '';          // '' = Master user
    public string $name_en = '';
    public string $name_kh = '';
    public string $username = '';
    public string $password = '';
    public string $role_id = '';
    public bool $is_active = true;
    public string $pos_pin = '';
    public string $default_location_id = '';
    public array $locations = [];
    public bool $hasPin = false;            // the user already has a POS PIN (blank = keep it)

    public ?int $confirmingDeleteId = null;

    /* ---------------------------------------------------------------
     | Scope: client users only see / manage users of their own client
     | (same rule as UserController::ensureInScope).
     * ------------------------------------------------------------- */

    #[Computed]
    public function scopedClientId(): ?int
    {
        return auth()->user()->client_id ?: null;
    }

    private function baseQuery()
    {
        return User::query()
            ->when($this->scopedClientId, fn($q, $id) => $q->where('client_id', $id));
    }

    private function findAuthorized(int $id): User
    {
        $user = User::findOrFail($id);

        if ($this->scopedClientId && $user->client_id !== $this->scopedClientId) {
            abort(404);
        }

        return $user;
    }

    private function roleModel(): string
    {
        return config('permission.models.role');
    }

    #[Computed]
    public function filterClients()
    {
        return $this->scopedClientId
            ? collect()
            : Client::query()->orderBy('name_en')->get(['id', 'name_en']);
    }

    #[Computed]
    public function filterRoles()
    {
        $role = $this->roleModel();

        return $role::query()
            ->where('guard_name', 'web')
            ->where('is_active', true)
            ->when($this->scopedClientId, fn($q, $cid) => $q
                ->where('is_platform', false)
                ->where(fn($w) => $w->whereNull('client_id')->orWhere('client_id', $cid)))
            // only roles that at least one user has
            ->whereHas('users', fn($q) => $q
                ->when($this->scopedClientId, fn($u, $cid) => $u->where('client_id', $cid)))
            ->orderBy('name')
            ->get(['id', 'name', 'name_kh'])
            ->map(function ($r) {
                $label = app()->getLocale() === 'km' && $r->name_kh ? $r->name_kh : $r->name;

                return (object) [
                    'id' => $r->id,
                    'value' => $r->id,
                    'name' => $label,
                    'label' => $label,
                ];
            });
    }

    #[Computed]
    public function clientOptions()
    {
        return $this->scopedClientId
            ? collect()
            : Client::query()
            ->where(fn($q) => $q->where('is_active', true)
                ->when($this->client_id !== '', fn($q) => $q->orWhere('id', (int) $this->client_id)))
            ->orderBy('name_en')
            ->get(['id', 'name_en', 'name_kh']);
    }

    /** Same role rules as UserRequest: Master -> platform roles, client -> default roles + that client's roles. */
    #[Computed]
    public function roleOptions()
    {
        $role = $this->roleModel();
        $clientId = $this->client_id !== '' ? (int) $this->client_id : null;

        return $role::query()
            ->where('guard_name', 'web')
            ->where('is_active', true)
            ->when(
                $clientId === null,
                fn($q) => $q->where('is_platform', true)->whereNull('client_id'),
                fn($q) => $q->where('is_platform', false)
                    ->where(fn($w) => $w->whereNull('client_id')->orWhere('client_id', $clientId)),
            )
            ->orderBy('name')
            ->get(['id', 'name', 'name_kh', 'client_id']);
    }

    /** Active stock locations of the chosen client */
    #[Computed]
    public function locationOptions()
    {
        if ($this->client_id === '') {
            return collect();
        }

        return StockLocation::query()
            ->with('branch:id,name_en')
            ->where('client_id', (int) $this->client_id)
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name_en')
            ->get(['id', 'branch_id', 'code', 'name_en', 'name_kh', 'is_default']);
    }

    /* ---------------------------------------------------------------
     | Validation (mirrors UserRequest)
     * ------------------------------------------------------------- */

    protected function rules(): array
    {
        $isUpdate = (bool) $this->editingId;
        $clientId = $this->client_id !== '' ? (int) $this->client_id : null;
        $isMaster = $clientId === null;

        $rules = [
            'client_id' => ['nullable', 'integer', Rule::exists('clients', 'id')],
            'name_en' => ['required', 'string', 'max:255'],
            'name_kh' => ['nullable', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'max:100',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($this->editingId),
            ],
            'password' => [$isUpdate ? 'nullable' : 'required', 'string', 'min:8', 'max:255'],
            'is_active' => ['boolean'],
            'role_id' => [
                'required',
                'integer',
                Rule::exists('roles', 'id')->where(function ($q) use ($isMaster, $clientId) {
                    $q->where('guard_name', 'web')->where('is_active', true);

                    if ($isMaster) {
                        $q->where('is_platform', true)->whereNull('client_id');
                    } else {
                        $q->where('is_platform', false)
                            ->where(fn($w) => $w->whereNull('client_id')->orWhere('client_id', $clientId));
                    }
                }),
            ],
        ];

        if (! $isMaster) {
            $location = Rule::exists('stock_locations', 'id')->where(
                fn($q) => $q->where('client_id', $clientId)->where('is_active', true)
            );

            // A POS PIN is needed as soon as the user has a default location
            $pinRequired = $this->default_location_id !== '';
            $pinPresence = (! $pinRequired || ($isUpdate && $this->hasPin)) ? 'nullable' : 'required';

            $rules += [
                'pos_pin' => [$pinPresence, 'digits_between:4,6'],
                'default_location_id' => ['nullable', 'integer', $location],
                'locations' => ['array'],
                'locations.*' => ['integer', 'distinct', $location],
            ];
        }

        return $rules;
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
    public function updatedRoleFilter(): void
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

    /** Roles and locations belong to one client: reset them when the client changes. */
    public function updatedClientId(): void
    {
        $this->role_id = '';
        $this->default_location_id = '';
        $this->locations = [];
        $this->resetValidation();
    }

    /* ---------------------------------------------------------------
     | Form actions
     * ------------------------------------------------------------- */

    public function create(): void
    {
        $this->resetForm();

        if ($this->scopedClientId) {
            $this->client_id = (string) $this->scopedClientId;
        } elseif ($this->clientFilter !== '' && $this->clientFilter !== 'master') {
            $this->client_id = $this->clientFilter;
        }

        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $user = $this->findAuthorized($id);

        $this->resetForm();
        $this->editingId = $user->id;
        $this->client_id = (string) ($user->client_id ?? '');
        $this->name_en = (string) $user->name_en;
        $this->name_kh = (string) $user->name_kh;
        $this->username = (string) $user->username;
        $this->is_active = (bool) $user->is_active;
        $this->role_id = (string) ($user->roles()->value('roles.id') ?? '');
        $this->hasPin = ! empty($user->pos_pin);

        if ($user->client_id) {
            // Only active locations can be kept (the API rejects inactive ones)
            $active = StockLocation::where('client_id', $user->client_id)->where('is_active', true)->pluck('id');

            $this->locations = $user->locations()->pluck('stock_locations.id')
                ->filter(fn($lid) => $active->contains($lid))
                ->map(fn($lid) => (string) $lid)->values()->all();

            $this->default_location_id = $user->default_location_id && $active->contains($user->default_location_id)
                ? (string) $user->default_location_id
                : '';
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
        $existing = $this->editingId ? $this->findAuthorized($this->editingId) : null;

        // Client users can only manage users of their own client
        if ($this->scopedClientId) {
            $this->client_id = (string) $this->scopedClientId;
        }

        $validated = $this->validate();

        $data = collect(Arr::except($validated, ['role_id', 'locations']))
            ->map(fn($v) => $v === '' ? null : $v)
            ->all();

        $data['client_id'] = $this->client_id !== '' ? (int) $this->client_id : null;
        $isMaster = $data['client_id'] === null;
        $locations = array_map('intval', $validated['locations'] ?? []);

        // blank password on edit = keep the current one
        if (empty($data['password'])) {
            unset($data['password']);
        }

        if ($isMaster) {
            // Master: no locations, no POS PIN
            $data['default_location_id'] = null;
            $data['pos_pin'] = null;
            $locations = [];
        } else {
            $data['default_location_id'] = $data['default_location_id'] ?? null;

            // blank PIN on edit = keep the current one
            if (empty($data['pos_pin'])) {
                unset($data['pos_pin']);
            }
        }

        $roleId = (int) $validated['role_id'];

        DB::transaction(function () use ($existing, $data, $roleId, $locations) {
            $user = $existing ?? User::create($data);

            if ($existing) {
                $user->update($data);
            }

            $user->syncRoles([$roleId]);
            $user->locations()->sync($locations);

            // Deactivated users lose API access immediately
            if ($existing && array_key_exists('is_active', $data) && ! $data['is_active']) {
                $user->tokens()->delete();
            }
        });

        $message = $existing ? __('User updated successfully.') : __('User created successfully.');

        $this->closeForm();
        $this->toast('success', $message);
    }

    public function toggleStatus(int $id): void
    {
        $user = $this->findAuthorized($id);

        if ($user->id === auth()->id()) {
            $this->toast('error', __('You cannot deactivate your own account.'));
            return;
        }

        DB::transaction(function () use ($user) {
            $user->update(['is_active' => ! $user->is_active]);

            // Deactivated users lose API access immediately
            if (! $user->is_active) {
                $user->tokens()->delete();
            }
        });

        $message = $user->is_active
            ? __('User activated successfully.')
            : __('User deactivated successfully.');

        $this->toast('success', $message);
    }

    public function confirmDelete(int $id): void
    {
        $user = $this->findAuthorized($id);

        if ($user->id === auth()->id()) {
            $this->toast('error',  __('You cannot delete your own account.'));
            return;
        }

        $this->confirmingDeleteId = $id;
    }

    public function delete(): void
    {
        $user = $this->findAuthorized((int) $this->confirmingDeleteId);

        $this->confirmingDeleteId = null;

        if ($user->id === auth()->id()) {
            $this->toast('error',  __('You cannot delete your own account.'));
            return;
        }

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->roles()->detach();
            $user->locations()->detach();
            $user->delete();
        });
        $this->toast('success',  __('User deleted successfully.'));
    }

    private function resetForm(): void
    {
        $this->reset([
            'editingId',
            'client_id',
            'name_en',
            'name_kh',
            'username',
            'password',
            'role_id',
            'is_active',
            'pos_pin',
            'default_location_id',
            'locations',
            'hasPin',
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
            'masters' => (clone $base)->whereNull('client_id')->count(),
        ];

        // 'client' groups users under their client, Master users first (platform users only);
        // 'list' shows users only. Client users always get the plain list.
        $isGrouped = ! $this->scopedClientId && $this->view !== 'list';
        $mode = $isGrouped ? 'client' : 'list';

        $users = (clone $base)
            ->with([
                'client:id,name_en,name_kh,logo,is_active',
                'roles:id,name,name_kh,client_id,is_system,is_platform',
                'defaultLocation:id,name_en,name_kh',
            ])
            ->withCount('locations')
            ->when(! $this->scopedClientId && $this->clientFilter === 'master', fn($q) => $q->whereNull('client_id'))
            ->when(! $this->scopedClientId && ctype_digit($this->clientFilter), fn($q) => $q->where('client_id', (int) $this->clientFilter))
            ->when($this->roleFilter !== '', fn($q) => $q->whereHas('roles', fn($r) => $r->where('roles.id', (int) $this->roleFilter)))
            ->when($this->status !== '', fn($q) => $q->where('is_active', $this->status === '1'))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->where(fn($w) => $w
                    ->where('name_en', 'ilike', $term)
                    ->orWhere('name_kh', 'ilike', $term)
                    ->orWhere('username', 'ilike', $term));
            })
            ->when(
                $isGrouped,
                fn($q) => $q
                    ->orderByRaw('client_id IS NOT NULL')   // Master users first
                    ->orderBy(Client::select('name_en')->whereColumn('clients.id', 'users.client_id'))
                    ->orderBy('name_en'),
                fn($q) => $q->orderByDesc('id'),
            )
            ->paginate($this->perPage);

        // Group the current page by client (Master users share the '' key)
        $groups = $isGrouped
            ? $users->getCollection()->groupBy(fn($u) => $u->client_id ?? 'master')
            : collect([0 => $users->getCollection()]);

        return view('livewire.admin.setting.users.user-list', compact('users', 'groups', 'stats', 'isGrouped', 'mode'));
    }
}
