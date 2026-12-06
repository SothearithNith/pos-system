<?php

namespace App\Livewire\Admin\Setting\StockLocation;

use App\Models\Branch;
use App\Models\Client;
use App\Models\StockLocation;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Stock Locations')]
class StockLocationList extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = ''; // '', '1', '0'

    #[Url(except: '')]
    public string $clientFilter = '';

    #[Url(except: '')]
    public string $branchFilter = '';

    /** 'table' = grouped table, 'list' = client heading with indented locations */
    #[Url(except: 'table')]
    public string $view = 'table';

    public int $perPage = 10;

    // Form state (field names match StockLocationRequest)
    public bool $showForm = false;
    public ?int $editingId = null;

    public string $client_id = '';
    public string $branch_id = '';
    public string $code = '';
    public string $name_en = '';
    public string $name_kh = '';
    public bool $is_default = false;
    public bool $is_active = true;

    public ?int $confirmingDeleteId = null;

    /* ---------------------------------------------------------------
     | Scope: users bound to a client only see/manage that client's
     | stock locations. Users without a client (platform) see everything.
     * ------------------------------------------------------------- */

    #[Computed]
    public function scopedClientId(): ?int
    {
        return auth()->user()->client_id ?: null;
    }

    private function baseQuery()
    {
        return StockLocation::query()
            ->when($this->scopedClientId, fn($q, $id) => $q->where('client_id', $id));
    }

    private function findAuthorized(int $id): StockLocation
    {
        $location = StockLocation::findOrFail($id);

        if ($this->scopedClientId && $location->client_id !== $this->scopedClientId) {
            abort(403, 'You can only access your own stock locations.');
        }

        return $location;
    }

    #[Computed]
    public function clientOptions()
    {
        if ($this->scopedClientId) {
            return collect();
        }

        return Client::query()
            ->where(fn($q) => $q->where('is_active', true)
                ->when($this->client_id !== '', fn($q) => $q->orWhere('id', (int) $this->client_id)))
            ->orderBy('name_en')
            ->get(['id', 'name_en', 'name_kh']);
    }

    /** Branches of the client chosen in the form. */
    #[Computed]
    public function branchOptions()
    {
        if ($this->client_id === '') {
            return collect();
        }

        return Branch::query()
            ->where('client_id', (int) $this->client_id)
            ->orderBy('name_en')
            ->get(['id', 'name_en', 'name_kh']);
    }

    #[Computed]
    public function filterClients()
    {
        return $this->scopedClientId
            ? collect()
            : Client::query()->has('stockLocations')->orderBy('name_en')->get(['id', 'name_en']);
    }

    /** Branches for the toolbar filter (needs a client to be known). */
    #[Computed]
    public function filterBranches()
    {
        $clientId = $this->scopedClientId ?: ($this->clientFilter !== '' ? (int) $this->clientFilter : null);

        if (! $clientId) {
            return collect();
        }

        return Branch::query()->where('client_id', $clientId)->orderBy('name_en')->get(['id', 'name_en']);
    }

    /* ---------------------------------------------------------------
     | Validation (mirrors StockLocationRequest)
     * ------------------------------------------------------------- */

    protected function rules(): array
    {
        // The owner never changes after creation, save() pins client_id first.
        $clientId = (int) $this->client_id;

        return [
            'client_id' => ['required', 'integer', Rule::exists('clients', 'id')],
            'branch_id' => [
                'nullable',
                'integer',
                Rule::exists('branches', 'id')->where('client_id', $clientId),
            ],
            'name_en' => ['required', 'string', 'max:255'],
            'name_kh' => ['nullable', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:30',
                'alpha_dash',
                Rule::unique('stock_locations', 'code')
                    ->where('client_id', $clientId)
                    ->ignore($this->editingId),
            ],
            'is_default' => ['boolean'],
            'is_active' => ['boolean'],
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
    public function updatedBranchFilter(): void
    {
        $this->resetPage();
    }
    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function updatedClientFilter(): void
    {
        $this->branchFilter = '';
        $this->resetPage();
    }

    public function updatedView(): void
    {
        $this->view = $this->view === 'list' ? 'list' : 'table';
        $this->resetPage();
    }

    /** Branches belong to one client, so changing client clears the branch. */
    public function updatedClientId(): void
    {
        $this->branch_id = '';
    }

    /* ---------------------------------------------------------------
     | Form actions
     * ------------------------------------------------------------- */

    public function create(): void
    {
        $this->resetForm();
        $this->client_id = (string) ($this->scopedClientId ?? $this->clientFilter);
        $this->branch_id = $this->branchFilter;
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $location = $this->findAuthorized($id);

        $this->resetForm();
        $this->editingId = $location->id;
        $this->client_id = (string) $location->client_id;
        $this->branch_id = (string) ($location->branch_id ?? '');
        $this->code = (string) $location->code;
        $this->name_en = (string) $location->name_en;
        $this->name_kh = (string) $location->name_kh;
        $this->is_default = (bool) $location->is_default;
        $this->is_active = (bool) $location->is_active;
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

        // Client-bound users stay inside their own client; the owner never changes on edit.
        if ($existing) {
            $this->client_id = (string) $existing->client_id;
        } elseif ($this->scopedClientId) {
            $this->client_id = (string) $this->scopedClientId;
        }

        $this->code = strtoupper(trim($this->code));

        $validated = $this->validate();

        // Livewire does not run ConvertEmptyStringsToNull, so do it here.
        $data = collect($validated)
            ->map(fn($v) => $v === '' ? null : $v)
            ->all();
        $data['client_id'] = (int) $data['client_id'];
        $data['branch_id'] = $data['branch_id'] !== null ? (int) $data['branch_id'] : null;

        // A default location must be usable.
        if (! empty($data['is_default'])) {
            $data['is_active'] = true;
        }

        // The current default cannot be switched off from the edit form either.
        if ($existing && $existing->is_default && empty($data['is_default'])) {
            $data['is_default'] = true;
            $data['is_active'] = true;
        }

        if ($existing) {
            unset($data['client_id']);

            DB::transaction(function () use ($existing, $data) {
                if (! empty($data['is_default'])) {
                    StockLocation::where('client_id', $existing->client_id)
                        ->where('id', '!=', $existing->id)
                        ->update(['is_default' => false]);
                }

                $existing->update($data);
            });

            $message = __('Stock location updated successfully.');
        } else {
            $data['created_by'] = auth()->id();

            DB::transaction(function () use ($data) {
                if (! empty($data['is_default'])) {
                    StockLocation::where('client_id', $data['client_id'])->update(['is_default' => false]);
                }

                StockLocation::create($data);
            });

            $message = __('Stock location created successfully.');
        }

        $this->closeForm();
        $this->dispatch('notify', type: 'success', message: $message);
    }

    public function toggleStatus(int $id): void
    {
        $location = $this->findAuthorized($id);

        if ($location->is_active && $location->is_default) {
            $this->dispatch('notify', type: 'error', message: __('The default location cannot be deactivated. Set another default first.'));
            return;
        }

        $location->update(['is_active' => ! $location->is_active]);

        $this->dispatch('notify', type: 'success', message: $location->is_active
            ? __('Stock location activated successfully.')
            : __('Stock location deactivated successfully.'));
    }

    public function setDefault(int $id): void
    {
        $location = $this->findAuthorized($id);

        DB::transaction(function () use ($location) {
            StockLocation::where('client_id', $location->client_id)
                ->where('id', '!=', $location->id)
                ->update(['is_default' => false]);

            $location->update(['is_default' => true, 'is_active' => true]);
        });

        $this->dispatch('notify', type: 'success', message: __('Default stock location updated.'));
    }

    public function confirmDelete(int $id): void
    {
        $this->findAuthorized($id);
        $this->confirmingDeleteId = $id;
    }

    public function delete(): void
    {
        $location = $this->findAuthorized((int) $this->confirmingDeleteId);

        $inUse = DB::table('stocks')->where('location_id', $location->id)->exists()
            || DB::table('stock_movements')->where('location_id', $location->id)->exists()
            || DB::table('stock_adjustments')->where('location_id', $location->id)->exists()
            || DB::table('users')->where('default_location_id', $location->id)->exists();

        if ($inUse) {
            $this->confirmingDeleteId = null;
            $this->dispatch('notify', type: 'error', message: __('This location is in use. Deactivate it instead of deleting.'));
            return;
        }

        try {
            $location->delete();
        } catch (QueryException) {
            $this->confirmingDeleteId = null;
            $this->dispatch('notify', type: 'error', message: __('This location is still in use and cannot be deleted.'));
            return;
        }

        $this->confirmingDeleteId = null;
        $this->dispatch('notify', type: 'success', message: __('Stock location deleted successfully.'));
    }

    private function resetForm(): void
    {
        $this->reset([
            'editingId',
            'client_id',
            'branch_id',
            'code',
            'name_en',
            'name_kh',
            'is_default',
            'is_active',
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
            'clients' => (clone $base)->distinct()->count('client_id'),
        ];

        // Platform users always see locations grouped under their client.
        $isGrouped = ! $this->scopedClientId;
        $mode = $isGrouped && $this->view === 'list' ? 'list' : 'table';

        $locations = (clone $base)
            ->with(['client:id,name_en,name_kh,logo,is_active', 'branch:id,name_en,name_kh'])
            ->when(! $this->scopedClientId && $this->clientFilter !== '', fn($q) => $q->where('client_id', (int) $this->clientFilter))
            ->when($this->branchFilter !== '', fn($q) => $q->where('branch_id', (int) $this->branchFilter))
            ->when($this->status !== '', fn($q) => $q->where('is_active', $this->status === '1'))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($q) use ($term) {
                    $q->where('name_en', 'ilike', $term)
                        ->orWhere('name_kh', 'ilike', $term)
                        ->orWhere('code', 'ilike', $term)
                        ->orWhereHas('branch', fn($b) => $b->where('name_en', 'ilike', $term)->orWhere('name_kh', 'ilike', $term))
                        ->orWhereHas('client', fn($c) => $c->where('name_en', 'ilike', $term)->orWhere('name_kh', 'ilike', $term));
                });
            })
            ->when(
                $isGrouped,
                fn($q) => $q
                    ->orderBy(Client::select('name_en')->whereColumn('clients.id', 'stock_locations.client_id'))
                    ->orderByDesc('is_default')
                    ->orderBy('name_en'),
                fn($q) => $q->orderByDesc('is_default')->orderByDesc('id'),
            )
            ->paginate($this->perPage);

        // Group the current page by client (keeps the DB ordering)
        $groups = $isGrouped
            ? $locations->getCollection()->groupBy('client_id')
            : collect([0 => $locations->getCollection()]);

        return view('livewire.admin.setting.stock-location.stock-location-list', compact('locations', 'groups', 'stats', 'isGrouped', 'mode'));
    }
}
