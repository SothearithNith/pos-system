<?php

namespace App\Livewire\Admin\Setting\Unit;

use App\Livewire\Concerns\WithAlerts;
use App\Models\Client;
use App\Models\Unit;
use Illuminate\Database\QueryException;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Unit List')]
class UnitList extends Component
{
    use WithPagination, WithAlerts;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = ''; // '', '1', '0'

    #[Url(except: '')]
    public string $clientFilter = '';

    /** 'client' = grouped under clients, 'list' = units only */
    #[Url(except: 'client')]
    public string $view = 'client';

    public int $perPage = 10;

    // Form state
    public bool $showForm = false;
    public ?int $editingId = null;
    public string $client_id = '';
    public string $name_en = '';
    public string $name_kh = '';
    public string $short_name = '';
    public bool $allow_decimal = false;
    public bool $is_active = true;

    public ?int $confirmingDeleteId = null;

    #[Computed]
    public function scopedClientId(): ?int
    {
        return auth()->user()->client_id ?: null;
    }

    /** What the user can see: company users get their own units plus the shared ones. */
    private function baseQuery()
    {
        return Unit::query()
            ->when($this->scopedClientId, fn($q, $id) => $q->where(
                fn($w) => $w->where('client_id', $id)->orWhereNull('client_id')
            ));
    }

    /** What the user can change: company users only their own units, never shared ones. */
    private function findAuthorized(int $id): Unit
    {
        return Unit::query()
            ->when($this->scopedClientId, fn($q, $clientId) => $q->where('client_id', $clientId))
            ->findOrFail($id);
    }

    #[Computed]
    public function clientOptions()
    {
        return $this->scopedClientId
            ? collect()
            : Client::query()
            // keep the unit's current client in the list, even if it is inactive
            ->where(fn($q) => $q->where('is_active', true)
                ->when($this->client_id !== '', fn($q) => $q->orWhere('id', (int) $this->client_id)))
            ->orderBy('name_en')
            ->get(['id', 'name_en', 'name_kh']);
    }

    #[Computed]
    public function filterClients()
    {
        return $this->scopedClientId
            ? collect()
            : Client::query()->whereIn('id', Unit::query()->select('client_id'))->orderBy('name_en')->get(['id', 'name_en']);
    }

    protected function rules(): array
    {
        // Names only need to be unique inside one client, or among the shared units
        $unique = fn(string $column) => Rule::unique('units', $column)
            ->where('client_id', $this->client_id === '' ? null : (int) $this->client_id)
            ->ignore($this->editingId);

        return [
            'client_id' => ['nullable', 'integer', 'exists:clients,id', $this->clientMoveRule()], // empty = shared
            'name_en' => ['required', 'string', 'max:255', $unique('name_en')],
            'name_kh' => ['nullable', 'string', 'max:255'],
            'short_name' => ['required', 'string', 'max:20', $unique('short_name')],
            'allow_decimal' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }

    /** A unit with products can only be moved to "shared", so no product is left with another client's unit. */
    private function clientMoveRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            if (! $this->editingId) {
                return;
            }

            $unit = $this->findAuthorized($this->editingId);

            if ((int) $value !== (int) $unit->client_id && $unit->products()->exists()) {
                $fail(__('This unit has products, so it can only be changed to shared.'));
            }
        };
    }

    public function updated(string $property): void
    {
        if ($property === 'view') {
            $this->view = $this->view === 'list' ? 'list' : 'client';
        }

        if (in_array($property, ['search', 'status', 'clientFilter', 'view', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        $this->resetForm();
        $this->client_id = (string) ($this->scopedClientId ?? $this->clientFilter);
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $unit = $this->findAuthorized($id);

        $this->resetForm();
        $this->editingId = $unit->id;
        $this->client_id = (string) $unit->client_id;
        $this->name_en = (string) $unit->name_en;
        $this->name_kh = (string) $unit->name_kh;
        $this->short_name = (string) $unit->short_name;
        $this->allow_decimal = (bool) $unit->allow_decimal;
        $this->is_active = (bool) $unit->is_active;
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

        // Company users can only work inside their own client; platform users may choose
        if ($this->scopedClientId) {
            $this->client_id = (string) $this->scopedClientId;
        }

        $this->name_en = trim($this->name_en);
        $this->name_kh = trim($this->name_kh);
        $this->short_name = trim($this->short_name);

        $data = $this->validate();
        $data['client_id'] = $data['client_id'] ? (int) $data['client_id'] : null;
        $data['name_kh'] = $data['name_kh'] ?: null;

        $existing ? $existing->update($data) : Unit::create($data);

        $message = $existing ? __('Unit updated successfully.') : __('Unit created successfully.');
        $this->closeForm();
        $this->toast('success', $message);
    }

    public function toggleStatus(int $id): void
    {
        $unit = $this->findAuthorized($id);
        $unit->update(['is_active' => ! $unit->is_active]);

        $this->toast('success', $unit->is_active ? __('Unit activated successfully.') : __('Unit deactivated successfully.'));
    }

    public function confirmDelete(int $id): void
    {
        $this->findAuthorized($id);
        $this->confirmingDeleteId = $id;
    }

    public function delete(): void
    {
        $unit = $this->findAuthorized((int) $this->confirmingDeleteId);
        $this->confirmingDeleteId = null;
        $inUse = __('This unit is still in use and cannot be deleted.');

        if ($unit->products()->exists()) {
            $this->toast('error', $inUse);
            return;
        }

        try {
            $unit->delete();
        } catch (QueryException) {
            $this->toast('error', $inUse);
            return;
        }

        $this->toast('success', __('Unit deleted successfully.'));
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'client_id', 'name_en', 'name_kh', 'short_name', 'allow_decimal', 'is_active']);
        $this->resetValidation();
    }

    public function render()
    {
        $base = $this->baseQuery();

        $stats = [
            'total' => (clone $base)->count(),
            'active' => (clone $base)->where('is_active', true)->count(),
            'inactive' => (clone $base)->where('is_active', false)->count(),
            'decimal' => (clone $base)->where('allow_decimal', true)->count(),
        ];

        $isGrouped = ! $this->scopedClientId && $this->view !== 'list';
        $perPage = in_array($this->perPage, [10, 25, 50, 100], true) ? $this->perPage : 10;

        $units = (clone $base)
            ->with('client:id,name_en,name_kh')
            ->withCount('products')
            ->when(! $this->scopedClientId && $this->clientFilter !== '', fn($q) => $q->where('client_id', (int) $this->clientFilter))
            ->when($this->status !== '', fn($q) => $q->where('is_active', $this->status === '1'))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->where(fn($w) => $w->whereLike('name_en', $term)
                    ->orWhereLike('name_kh', $term)
                    ->orWhereLike('short_name', $term)
                    ->orWhereHas('client', fn($c) => $c->whereLike('name_en', $term)->orWhereLike('name_kh', $term)));
            })
            ->when(
                $isGrouped,
                fn($q) => $q
                    ->orderBy(Client::select('name_en')->whereColumn('clients.id', 'units.client_id'))
                    ->orderBy('client_id')
                    ->orderBy('name_en'),
                fn($q) => $q->orderByDesc('id'),
            )
            ->paginate($perPage);

        $groups = $isGrouped ? $units->getCollection()->groupBy('client_id') : collect();

        return view('livewire.admin.setting.unit.unit-list', compact('units', 'groups', 'stats', 'isGrouped'));
    }
}
