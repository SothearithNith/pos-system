<?php

namespace App\Livewire\Admin\Sale;

use App\Models\CashRegister;
use App\Models\Client;
use App\Models\StockLocation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Cash Register')]
class CashList extends Component
{
    use WithPagination;

    // Filters
    #[Url(as: 'q', history: false)]
    public string $search = '';

    #[Url(history: false)]
    public string $status = '';          // '' | '1' | '0'

    #[Url(history: false)]
    public string $clientFilter = '';    // platform only

    #[Url(history: false)]
    public string $locationFilter = '';

    public int $perPage = 10;

    // Form state
    public bool $showForm = false;
    public ?int $editingId = null;
    public ?int $confirmingDeleteId = null;

    public $client_id = '';
    public $location_id = '';
    public string $code = '';
    public string $name_en = '';
    public string $name_kh = '';
    public bool $is_active = true;

    /* ----------------------------------------------------------------- */
    /* Scope helpers                                                     */
    /* ----------------------------------------------------------------- */

    #[Computed]
    public function scopedClientId(): ?int
    {
        return Auth::user()?->client_id ? (int) Auth::user()->client_id : null;
    }

    #[Computed]
    public function clients()
    {
        return $this->scopedClientId
            ? collect()
            : Client::orderBy('name_en')->get(['id', 'name_en', 'name_kh', 'is_active']);
    }

    /** Locations for the toolbar filter (needs a client in platform mode). */
    #[Computed]
    public function filterLocations()
    {
        $clientId = $this->scopedClientId ?? ($this->clientFilter !== '' ? (int) $this->clientFilter : null);

        return $clientId
            ? StockLocation::where('client_id', $clientId)->orderBy('name_en')->get(['id', 'code', 'name_en'])
            : collect();
    }

    /** Locations for the create / edit form. */
    #[Computed]
    public function locationOptions()
    {
        $clientId = $this->effectiveClientId();

        return $clientId
            ? StockLocation::where('client_id', $clientId)->orderBy('name_en')->get(['id', 'code', 'name_en'])
            : collect();
    }

    private function effectiveClientId(): ?int
    {
        if ($this->scopedClientId) {
            return $this->scopedClientId;
        }

        if ($this->editingId) {
            return CashRegister::whereKey($this->editingId)->value('client_id');
        }

        return $this->client_id !== '' ? (int) $this->client_id : null;
    }

    private function scopedQuery(): Builder
    {
        return CashRegister::query()
            ->when($this->scopedClientId, fn($q, $id) => $q->where('client_id', $id))
            ->when(
                ! $this->scopedClientId && $this->clientFilter !== '',
                fn($q) => $q->where('client_id', (int) $this->clientFilter)
            );
    }

    private function findManageable(int $id): CashRegister
    {
        return CashRegister::query()
            ->when($this->scopedClientId, fn($q, $cid) => $q->where('client_id', $cid))
            ->findOrFail($id);
    }

    /* ----------------------------------------------------------------- */
    /* Lifecycle                                                         */
    /* ----------------------------------------------------------------- */

    public function updating($name): void
    {
        if (in_array($name, ['search', 'status', 'clientFilter', 'locationFilter', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function updatedClientFilter(): void
    {
        $this->locationFilter = '';
    }

    public function updatedClientId(): void
    {
        $this->location_id = '';
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'status', 'clientFilter', 'locationFilter');
        $this->resetPage();
    }

    /* ----------------------------------------------------------------- */
    /* Actions                                                           */
    /* ----------------------------------------------------------------- */

    public function create(): void
    {
        $this->resetForm();
        $this->client_id = $this->scopedClientId ?? '';
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $r = $this->findManageable($id);

        $this->resetForm();
        $this->editingId = $r->id;
        $this->client_id = $r->client_id;
        $this->location_id = $r->location_id;
        $this->code = $r->code;
        $this->name_en = $r->name_en;
        $this->name_kh = (string) $r->name_kh;
        $this->is_active = (bool) $r->is_active;
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function save(): void
    {
        $this->code = strtoupper(trim($this->code));
        $clientId = $this->effectiveClientId();

        $data = $this->validate([
            'client_id' => [
                Rule::requiredIf(! $this->scopedClientId && ! $this->editingId),
                'nullable',
                Rule::exists('clients', 'id'),
            ],
            'location_id' => ['required', Rule::exists('stock_locations', 'id')->where('client_id', $clientId)],
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('cash_registers', 'code')->where('client_id', $clientId)->ignore($this->editingId),
            ],
            'name_en' => ['required', 'string', 'max:255'],
            'name_kh' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ], [], [
            'client_id' => __('client'),
            'location_id' => __('location'),
        ]);

        $payload = [
            'location_id' => $data['location_id'],
            'code' => $data['code'],
            'name_en' => $data['name_en'],
            'name_kh' => $data['name_kh'] ?: null,
            'is_active' => $data['is_active'],
        ];

        if ($this->editingId) {
            $this->findManageable($this->editingId)->update($payload);
            $message = __('Cash register updated.');
        } else {
            CashRegister::create($payload + ['client_id' => $clientId]);
            $message = __('Cash register created.');
        }

        $this->closeForm();
        $this->notify($message);
    }

    public function toggleStatus(int $id): void
    {
        $r = $this->findManageable($id);
        $r->update(['is_active' => ! $r->is_active]);

        $this->notify($r->is_active ? __('Cash register activated.') : __('Cash register deactivated.'));
    }

    public function confirmDelete(int $id): void
    {
        $this->confirmingDeleteId = $this->findManageable($id)->id;
    }

    public function delete(): void
    {
        $r = $this->findManageable((int) $this->confirmingDeleteId);
        $this->confirmingDeleteId = null;

        if ($r->shifts()->exists()) {
            $this->notify(__('This register has shifts. Deactivate it instead.'), 'error');

            return;
        }

        $r->delete();
        $this->notify(__('Cash register deleted.'));
    }

    /* ----------------------------------------------------------------- */

    private function resetForm(): void
    {
        $this->reset('editingId', 'client_id', 'location_id', 'code', 'name_en', 'name_kh');
        $this->is_active = true;
        $this->resetValidation();
    }

    private function notify(string $message, string $type = 'success'): void
    {
        $this->dispatch('notify', type: $type, message: $message);
    }

    public function render()
    {
        $isGrouped = ! $this->scopedClientId && $this->clientFilter === '';

        $registers = $this->scopedQuery()
            ->with(['location:id,code,name_en', 'client:id,name_en,name_kh,is_active'])
            ->withCount('shifts')
            ->when($this->search !== '', function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->where(fn($w) => $w
                    ->where('code', 'like', $term)
                    ->orWhere('name_en', 'like', $term)
                    ->orWhere('name_kh', 'like', $term)
                    ->orWhereHas('location', fn($l) => $l->where('name_en', 'like', $term)->orWhere('code', 'like', $term)));
            })
            ->when($this->status !== '', fn($q) => $q->where('is_active', $this->status === '1'))
            ->when($this->locationFilter !== '', fn($q) => $q->where('location_id', (int) $this->locationFilter))
            ->when($isGrouped, fn($q) => $q->orderBy('client_id'))
            ->orderBy('code')
            ->paginate($this->perPage);

        $base = $this->scopedQuery();
        $stats = [
            'total' => (clone $base)->count(),
            'active' => (clone $base)->where('is_active', true)->count(),
            'inactive' => (clone $base)->where('is_active', false)->count(),
            'locations' => (clone $base)->distinct()->count('location_id'),
        ];

        return view('livewire.admin.sale.cash-list', [
            'registers' => $registers,
            'groups' => $registers->getCollection()->groupBy('client_id'),
            'isGrouped' => $isGrouped,
            'stats' => $stats,
            'deleting' => $this->confirmingDeleteId
                ? $this->scopedQuery()->withCount('shifts')->find($this->confirmingDeleteId)
                : null,
        ]);
    }
}
