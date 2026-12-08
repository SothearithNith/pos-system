<?php

namespace App\Livewire\Admin\Customer;

use App\Models\Client;
use App\Models\CustomerGroup;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Customer groups')]
class GroupCustomerList extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    /** '', 'active', 'inactive' */
    #[Url(except: '')]
    public string $status = '';

    public int $perPage = 10;

    // Form state (field names match CustomerGroupRequest)
    public bool $showForm = false;
    public ?int $editingId = null;

    /** Master admin only: which client the group belongs to. */
    public string $client_id = '';

    public string $name_en = '';
    public string $name_kh = '';
    public string $discount_type = '';
    public string $discount_value = '';
    public string $min_total_spent = '';
    public bool $is_default = false;
    public bool $is_active = true;

    public ?int $confirmingDeleteId = null;

    /* ---------------------------------------------------------------
     | Tenant helpers (client user vs master admin)
     * ------------------------------------------------------------- */

    private function isMaster(): bool
    {
        $user = auth()->user();

        if (method_exists($user, 'isMasterAdmin')) {
            return (bool) $user->isMasterAdmin();
        }

        return empty($user->client_id);
    }

    private function effectiveClientId(): ?int
    {
        if ($this->isMaster()) {
            return $this->client_id !== '' ? (int) $this->client_id : null;
        }

        return (int) auth()->user()->client_id;
    }

    /** Client users get the normal (scoped) query, master admin sees every client. */
    private function groupQuery()
    {
        return $this->isMaster() ? CustomerGroup::withoutGlobalScopes() : CustomerGroup::query();
    }

    #[Computed]
    public function clientNames(): array
    {
        if (! $this->isMaster()) {
            return [];
        }

        return Client::query()->orderBy('id')->get()
            ->mapWithKeys(fn($c) => [$c->id => $c->name ?? $c->name_en ?? ('#' . $c->id)])
            ->all();
    }

    #[Computed]
    public function editing(): ?CustomerGroup
    {
        return $this->editingId
            ? $this->groupQuery()->withCount(['customers', 'discounts'])->find($this->editingId)
            : null;
    }

    /* ---------------------------------------------------------------
     | Validation (mirrors CustomerGroupRequest)
     * ------------------------------------------------------------- */

    protected function rules(): array
    {
        $clientId = $this->effectiveClientId();

        return [
            'client_id' => $this->isMaster()
                ? ['required', 'integer', 'exists:clients,id']
                : ['nullable'],
            'name_en' => [
                'required',
                'string',
                'max:255',
                Rule::unique('customer_groups', 'name_en')->where('client_id', $clientId)->ignore($this->editingId),
            ],
            'name_kh' => ['nullable', 'string', 'max:255'],
            'discount_type' => [
                'nullable',
                Rule::requiredIf((float) $this->discount_value > 0),
                Rule::in(['percent', 'fixed']),
            ],
            'discount_value' => [
                'nullable',
                'numeric',
                'min:0',
                Rule::when($this->discount_type === 'percent', ['max:100']),
            ],
            'min_total_spent' => ['nullable', 'numeric', 'min:0'],
            'is_default' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }

    protected function messages(): array
    {
        return [
            'client_id.required' => __('Please select a client.'),
            'name_en.required' => __('The English name is required.'),
            'name_en.unique' => __('This customer group name already exists.'),
            'discount_type.required' => __('Please select a discount type when entering a discount value.'),
            'discount_value.max' => __('The percentage discount cannot exceed 100%.'),
            'min_total_spent.min' => __('The minimum total spent must be at least 0.'),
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
    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    /* ---------------------------------------------------------------
     | Form actions
     * ------------------------------------------------------------- */

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $g = $this->groupQuery()->findOrFail($id);

        $num = fn($v) => $v !== null && (float) $v != 0 ? (string) (float) $v : '';

        $this->resetForm();
        $this->editingId = $g->id;
        $this->client_id = $this->isMaster() ? (string) $g->client_id : '';
        $this->name_en = (string) $g->name_en;
        $this->name_kh = (string) $g->name_kh;
        $this->discount_type = (string) ($g->discount_type ?? '');
        $this->discount_value = $num($g->discount_value);
        $this->min_total_spent = $num($g->min_total_spent);
        $this->is_default = (bool) $g->is_default;
        $this->is_active = (bool) $g->is_active;

        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function save(): void
    {
        // the default group must always be usable
        if ($this->is_default) {
            $this->is_active = true;
        }

        $v = $this->validate();

        $clientId = $this->effectiveClientId();
        $hasDiscount = (float) ($v['discount_value'] ?? 0) > 0;

        // discount_value / min_total_spent are NOT NULL (default 0): never send null
        $data = [
            'name_en' => $v['name_en'],
            'name_kh' => ($v['name_kh'] ?? '') !== '' ? $v['name_kh'] : null,
            'discount_type' => $hasDiscount ? $v['discount_type'] : null,
            'discount_value' => $hasDiscount ? $v['discount_value'] : 0,
            'min_total_spent' => ($v['min_total_spent'] ?? '') !== '' ? $v['min_total_spent'] : 0,
            'is_default' => (bool) ($v['is_default'] ?? false),
            'is_active' => (bool) ($v['is_active'] ?? true),
        ];

        $editing = $this->editingId;

        DB::transaction(function () use ($data, $clientId) {
            if ($this->editingId) {
                $group = $this->groupQuery()->findOrFail($this->editingId);
                $clientId = $group->client_id; // the client of an existing group never changes
            }

            // only one default group per client
            if ($data['is_default']) {
                CustomerGroup::withoutGlobalScopes()
                    ->where('client_id', $clientId)
                    ->where('is_default', true)
                    ->when($this->editingId, fn($q) => $q->whereKeyNot($this->editingId))
                    ->update(['is_default' => false]);
            }

            if ($this->editingId) {
                $group->update($data);
            } else {
                $group = new CustomerGroup($data);
                $group->client_id = $clientId;
                $group->save();
            }
        });

        $message = $editing ? __('Customer group updated successfully.') : __('Customer group created successfully.');

        $this->closeForm();
        $this->dispatch('notify', type: 'success', message: $message);
    }

    public function toggleStatus(int $id): void
    {
        $g = $this->groupQuery()->withCount('discounts')->findOrFail($id);

        if ($g->is_default && $g->is_active) {
            $this->dispatch('notify', type: 'error', message: __('The default group cannot be deactivated.'));
            return;
        }

        $g->update(['is_active' => ! $g->is_active]);

        $this->dispatch('notify', type: 'success', message: $g->is_active
            ? __('Customer group activated successfully.')
            : __('Customer group deactivated successfully.'));
    }

    public function confirmDelete(int $id): void
    {
        $g = $this->groupQuery()->withCount('discounts')->findOrFail($id);

        if ($g->is_default) {
            $this->dispatch('notify', type: 'error', message: __('The default group cannot be deleted.'));
            return;
        }

        // discounts.customer_group_id is nullOnDelete: deleting would silently make
        // those discounts apply to EVERYONE, so it is blocked until they are changed.
        if ($g->discounts_count > 0) {
            $this->dispatch('notify', type: 'error', message: __('This group is used by :n discount(s). Change or delete them first.', ['n' => $g->discounts_count]));
            return;
        }

        $this->confirmingDeleteId = $id;
    }

    public function delete(): void
    {
        $g = $this->groupQuery()->withCount('discounts')->findOrFail((int) $this->confirmingDeleteId);

        if ($g->is_default || $g->discounts_count > 0) {
            $this->confirmingDeleteId = null;
            $this->dispatch('notify', type: 'error', message: __('This group cannot be deleted.'));
            return;
        }

        $g->delete(); // customers.customer_group_id is nullOnDelete: members just lose their group
        $this->confirmingDeleteId = null;

        $this->dispatch('notify', type: 'success', message: __('Customer group deleted successfully.'));
    }

    private function resetForm(): void
    {
        $this->reset([
            'editingId',
            'client_id',
            'name_en',
            'name_kh',
            'discount_type',
            'discount_value',
            'min_total_spent',
            'is_default',
            'is_active',
        ]);
        $this->resetValidation();
    }

    public function render()
    {
        $base = $this->groupQuery();

        $stats = [
            'total' => (clone $base)->count(),
            'active' => (clone $base)->where('is_active', true)->count(),
            'inactive' => (clone $base)->where('is_active', false)->count(),
        ];

        $groups = (clone $base)
            ->withCount(['customers', 'discounts'])
            ->when($this->status === 'active', fn($q) => $q->where('is_active', true))
            ->when($this->status === 'inactive', fn($q) => $q->where('is_active', false))
            ->when(trim($this->search) !== '', function ($q) {
                $s = '%' . trim($this->search) . '%';
                $q->where(fn($w) => $w->where('name_en', 'ilike', $s)->orWhere('name_kh', 'ilike', $s));
            })
            ->orderBy('min_total_spent')
            ->paginate($this->perPage);

        return view('livewire.admin.customer.group-customer-list', [
            'groups' => $groups,
            'stats' => $stats,
            'isMaster' => $this->isMaster(),
            'clientNames' => $this->clientNames,
        ]);
    }
}
