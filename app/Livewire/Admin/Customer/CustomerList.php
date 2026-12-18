<?php

namespace App\Livewire\Admin\Customer;

use App\Models\Client;
use App\Models\Customer;
use App\Models\CustomerGroup;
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
#[Title('Customer')]
class CustomerList extends Component
{
    use WithPagination;

    public const SORTS = [
        'newest' => ['created_at', 'desc'],
        'oldest' => ['created_at', 'asc'],
        'name' => ['name_en', 'asc'],
        'spent' => ['total_spent', 'desc'],
        'orders' => ['total_orders', 'desc'],
        'recent' => ['last_purchase_at', 'desc'],
    ];

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = ''; // '', '1', '0'

    #[Url(except: '')]
    public string $groupFilter = '';

    #[Url(except: '')]
    public string $clientFilter = '';

    #[Url(except: 'newest')]
    public string $sort = 'newest';

    public int $perPage = 10;

    // Form state
    public bool $showForm = false;
    public ?int $editingId = null;

    public string $client_id = '';
    public string $customer_group_id = '';
    public string $name_en = '';
    public string $name_kh = '';
    public string $phone = '';
    public string $email = '';
    public string $address = '';
    public string $birthday = '';
    public string $note = '';
    public string $discount_type = '';
    public string $discount_value = '';
    public bool $is_default = false;
    public bool $is_active = true;

    public ?int $confirmingDeleteId = null;

    /* ---------------------------------------------------------------
     | Tenant helpers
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

    private function customerQuery()
    {
        return $this->isMaster() ? Customer::withoutGlobalScopes() : Customer::query();
    }

    private function tenant(string $model)
    {
        if (! $this->isMaster()) {
            return $model::query();
        }

        $q = $model::withoutGlobalScopes();

        return $this->client_id !== ''
            ? $q->where('client_id', (int) $this->client_id)
            : $q->whereRaw('1 = 0');
    }

    /* --------------------------------------------------------------- */

    #[Computed]
    public function clientOptions()
    {
        if (! $this->isMaster()) {
            return collect();
        }

        return Client::query()
            ->orderBy('name_en')
            ->get(['id', 'name_en', 'name_kh']);
    }

    #[Computed]
    public function clientNames(): array
    {
        return $this->clientOptions
            ->mapWithKeys(fn($c) => [$c->id => $c->name_en ?? ('#' . $c->id)])
            ->all();
    }

    #[Computed]
    public function groups()
    {
        $current = $this->customer_group_id !== '' ? (int) $this->customer_group_id : null;

        return $this->tenant(CustomerGroup::class)
            ->where(fn($q) => $q->where('is_active', true)->when($current, fn($w) => $w->orWhere('id', $current)))
            ->orderBy('name_en')
            ->get(['id', 'name_en', 'is_default', 'is_active']);
    }

    #[Computed]
    public function filterGroups()
    {
        $q = $this->isMaster() ? CustomerGroup::withoutGlobalScopes() : CustomerGroup::query();

        if ($this->isMaster() && $this->clientFilter !== '' && ctype_digit($this->clientFilter)) {
            $q->where('client_id', (int) $this->clientFilter);
        }

        return $q->orderBy('name_en')->get(['id', 'client_id', 'name_en']);
    }

    #[Computed]
    public function editing(): ?Customer
    {
        return $this->editingId ? $this->customerQuery()->find($this->editingId) : null;
    }

    protected function rules(): array
    {
        $clientId = $this->effectiveClientId();

        return [
            'client_id' => $this->isMaster()
                ? ['required', 'integer', 'exists:clients,id']
                : ['nullable'],
            'customer_group_id' => ['nullable', Rule::exists('customer_groups', 'id')->where('client_id', $clientId)],
            'name_en' => ['required', 'string', 'max:255'],
            'name_kh' => ['nullable', 'string', 'max:255'],
            'phone' => [
                $this->is_default ? 'nullable' : 'required',
                'string',
                'max:30',
                Rule::unique('customers', 'phone')->where('client_id', $clientId)->ignore($this->editingId),
            ],

            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'birthday' => ['nullable', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string'],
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
            'is_default' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }

    protected function messages(): array
    {
        return [
            'client_id.required' => __('Please select a client.'),
            'client_id.exists' => __('The selected client does not exist.'),
            'customer_group_id.exists' => __('The selected customer group does not exist or does not belong to this client.'),
            'name_en.required' => __('The English name is required.'),
            'phone.unique' => __('This phone number already exists.'),
            'email.email' => __('Please enter a valid email address.'),
            'birthday.date' => __('Please enter a valid birthday.'),
            'birthday.before_or_equal' => __('The birthday cannot be a future date.'),
            'discount_type.required' => __('Please select a discount type when entering a discount value.'),
            'discount_value.numeric' => __('The discount value must be a valid number.'),
            'discount_value.max' => __('The percentage discount cannot exceed 100%.'),
            'phone.required' => __('The phone number is required for non-default customers.'),

        ];
    }

    /* --------------------------------------------------------------- */

    public function updatedSearch(): void
    {
        $this->resetPage();
    }
    public function updatedStatus(): void
    {
        $this->resetPage();
    }
    public function updatedGroupFilter(): void
    {
        $this->resetPage();
    }
    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function updatedClientFilter(): void
    {
        $this->groupFilter = '';
        $this->resetPage();
    }

    public function updatedSort(): void
    {
        if (! isset(self::SORTS[$this->sort])) {
            $this->sort = 'newest';
        }
        $this->resetPage();
    }

    public function updatedClientId(): void
    {
        $this->customer_group_id = $this->client_id !== ''
            ? (string) (CustomerGroup::withoutGlobalScopes()
                ->where('client_id', (int) $this->client_id)
                ->where('is_default', true)
                ->value('id') ?? '')
            : '';
        $this->resetValidation();
    }

    public function updatedIsDefault(bool $value): void
    {
        if ($value) {
            $this->is_active = true;
            $this->resetErrorBag('phone');
        }
    }


    public function create(): void
    {
        $this->resetForm();

        if (! $this->isMaster()) {
            $this->customer_group_id = (string) ($this->groupFilter !== '' && ctype_digit($this->groupFilter)
                ? $this->groupFilter
                : ($this->tenant(CustomerGroup::class)->where('is_default', true)->value('id') ?? ''));
        }

        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $c = $this->customerQuery()->findOrFail($id);

        $this->resetForm();
        $this->editingId = $c->id;
        $this->client_id = $this->isMaster() ? (string) $c->client_id : '';
        $this->customer_group_id = (string) ($c->customer_group_id ?? '');
        $this->name_en = (string) $c->name_en;
        $this->name_kh = (string) $c->name_kh;
        $this->phone = (string) $c->phone;
        $this->email = (string) $c->email;
        $this->address = (string) $c->address;
        $this->birthday = (string) $c->birthday?->format('Y-m-d');
        $this->note = (string) $c->note;
        $this->discount_type = (string) $c->discount_type;
        $this->discount_value = $c->discount_value !== null && (float) $c->discount_value > 0
            ? (string) (float) $c->discount_value
            : '';
        $this->is_default = (bool) $c->is_default;
        $this->is_active = (bool) $c->is_active;

        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function save(): void
    {
        $v = $this->validate();

        $clientId = $this->effectiveClientId();
        unset($v['client_id']);

        foreach (['customer_group_id', 'name_kh', 'phone', 'email', 'address', 'birthday', 'note'] as $f) {
            $v[$f] = ($v[$f] ?? '') !== '' ? $v[$f] : null;
        }

        $hasDiscount = (float) ($v['discount_value'] ?? 0) > 0;
        $v['discount_value'] = $hasDiscount ? $v['discount_value'] : 0;
        $v['discount_type'] = $hasDiscount ? $v['discount_type'] : null;

        // Default customer must always be active
        if (! empty($v['is_default'])) {
            $v['is_active'] = true;
        }

        $editing = $this->editingId;

        DB::transaction(function () use (&$v, $clientId) {
            // Enforce only ONE default customer per client
            if (! empty($v['is_default'])) {
                Customer::withoutGlobalScopes()
                    ->where('client_id', $clientId)
                    ->when($this->editingId, fn($q, $id) => $q->where('id', '!=', $id))
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }

            if ($this->editingId) {
                $this->customerQuery()->findOrFail($this->editingId)->update($v);

                return;
            }

            if (empty($v['customer_group_id'])) {
                $v['customer_group_id'] = CustomerGroup::withoutGlobalScopes()
                    ->where('client_id', $clientId)
                    ->where('is_default', true)
                    ->value('id');
            }

            $customer = new Customer($v);
            $customer->client_id = $clientId;
            $customer->save();
        });

        $message = $editing ? __('Customer updated successfully.') : __('Customer created successfully.');

        $this->closeForm();
        $this->dispatch('notify', type: 'success', message: $message);
    }

    /** One-click action to set a customer as the client's only default customer */
    public function setDefault(int $id): void
    {
        $c = $this->customerQuery()->findOrFail($id);

        if ($c->is_default) {
            return;
        }

        DB::transaction(function () use ($c) {
            Customer::withoutGlobalScopes()
                ->where('client_id', $c->client_id)
                ->where('is_default', true)
                ->update(['is_default' => false]);

            $c->update([
                'is_default' => true,
                'is_active' => true,
            ]);
        });

        $this->dispatch('notify', type: 'success', message: __(':name is now the default customer.', ['name' => $c->name_en]));
    }

    public function toggleStatus(int $id): void
    {
        $c = $this->customerQuery()->findOrFail($id);

        if ($c->is_default && $c->is_active) {
            $this->dispatch('notify', type: 'error', message: __('Cannot deactivate the default customer. Set another customer as default first.'));

            return;
        }

        $c->update(['is_active' => ! $c->is_active]);

        $this->dispatch('notify', type: 'success', message: $c->is_active
            ? __('Customer activated successfully.')
            : __('Customer deactivated successfully.'));
    }

    public function confirmDelete(int $id): void
    {
        $c = $this->customerQuery()->findOrFail($id);

        if ($c->is_default) {
            $this->dispatch('notify', type: 'error', message: __('Cannot delete the default customer. Set another customer as default first.'));

            return;
        }

        $this->confirmingDeleteId = $id;
    }

    public function delete(): void
    {
        $c = $this->customerQuery()->findOrFail((int) $this->confirmingDeleteId);
        $this->confirmingDeleteId = null;

        if ($c->is_default) {
            $this->dispatch('notify', type: 'error', message: __('Cannot delete the default customer.'));

            return;
        }

        try {
            $c->delete();
        } catch (QueryException) {
            $this->dispatch('notify', type: 'error', message: __('This customer has sales history. Deactivate the customer instead.'));

            return;
        }

        $this->dispatch('notify', type: 'success', message: __('Customer deleted successfully.'));
    }

    private function resetForm(): void
    {
        $this->reset([
            'editingId',
            'client_id',
            'customer_group_id',
            'name_en',
            'name_kh',
            'phone',
            'email',
            'address',
            'birthday',
            'note',
            'discount_type',
            'discount_value',
            'is_default',
        ]);
        $this->is_active = true;
        $this->resetValidation();
    }

    public function render()
    {
        $base = $this->customerQuery()
            ->when(
                $this->isMaster() && $this->clientFilter !== '' && ctype_digit($this->clientFilter),
                fn($q) => $q->where('client_id', (int) $this->clientFilter)
            );

        $stats = [
            'total' => (clone $base)->count(),
            'active' => (clone $base)->where('is_active', true)->count(),
            'inactive' => (clone $base)->where('is_active', false)->count(),
            'spent' => (float) (clone $base)->sum('total_spent'),
        ];

        [$col, $dir] = self::SORTS[$this->sort] ?? self::SORTS['newest'];

        $customers = (clone $base)
            ->with('group:id,name_en')
            ->when($this->groupFilter !== '' && ctype_digit($this->groupFilter), fn($q) => $q->where('customer_group_id', (int) $this->groupFilter))
            ->when($this->status !== '', fn($q) => $q->where('is_active', $this->status === '1'))
            ->when(trim($this->search) !== '', function ($q) {
                $s = '%' . trim($this->search) . '%';
                $q->where(fn($w) => $w->where('name_en', 'ilike', $s)
                    ->orWhere('name_kh', 'ilike', $s)
                    ->orWhere('phone', 'ilike', $s)
                    ->orWhere('code', 'ilike', $s)
                    ->orWhere('email', 'ilike', $s));
            })
            ->orderByDesc('is_default') // default customer always pinned first
            ->orderBy($col, $dir)
            ->orderByDesc('id')
            ->paginate($this->perPage);

        return view('livewire.admin.customer.customer-list', [
            'customers' => $customers,
            'stats' => $stats,
            'isMaster' => $this->isMaster(),
            'clientNames' => $this->clientNames,
        ]);
    }
}
