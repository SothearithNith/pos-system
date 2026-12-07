<?php

namespace App\Livewire\Admin\Customer;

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

    /** sort option => [column, direction] (same columns the API allows) */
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
    public string $status = '';       // '', '1', '0'

    #[Url(except: '')]
    public string $groupFilter = '';  // '' or a customer group id

    #[Url(except: 'newest')]
    public string $sort = 'newest';

    public int $perPage = 10;

    // Form state (field names match CustomerRequest)
    public bool $showForm = false;
    public ?int $editingId = null;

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
    public bool $is_active = true;

    public ?int $confirmingDeleteId = null;

    /* --------------------------------------------------------------- */

    #[Computed]
    public function groups()
    {
        return CustomerGroup::query()->orderBy('name_en')->get(['id', 'name_en', 'is_default']);
    }

    /** The customer being edited (for the read-only purchase summary in the form). */
    #[Computed]
    public function editing(): ?Customer
    {
        return $this->editingId ? Customer::query()->find($this->editingId) : null;
    }

    protected function rules(): array
    {
        $clientId = auth()->user()->client_id;

        return [
            'customer_group_id' => ['nullable', Rule::exists('customer_groups', 'id')->where('client_id', $clientId)],
            'name_en' => ['required', 'string', 'max:255'],
            'name_kh' => ['nullable', 'string', 'max:255'],
            'phone' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('customers', 'phone')->where('client_id', $clientId)->ignore($this->editingId)
            ],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'birthday' => ['nullable', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string'],
            'discount_type' => ['nullable', 'required_with:discount_value', Rule::in(['percent', 'fixed'])],
            'discount_value' => [
                'nullable',
                'numeric',
                'min:0',
                Rule::when($this->discount_type === 'percent', ['max:100'])
            ],
            'is_active' => ['boolean'],
        ];
    }

    protected function messages(): array
    {
        return [
            'customer_group_id.exists' => __('The selected customer group does not exist or does not belong to your client.'),
            'name_en.required' => __('The English name is required.'),
            'phone.unique' => __('This phone number already exists.'),
            'email.email' => __('Please enter a valid email address.'),
            'birthday.date' => __('Please enter a valid birthday.'),
            'birthday.before_or_equal' => __('The birthday cannot be a future date.'),
            'discount_type.required_with' => __('Please select a discount type when entering a discount value.'),
            'discount_value.numeric' => __('The discount value must be a valid number.'),
            'discount_value.max' => __('The percentage discount cannot exceed 100%.'),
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

    public function updatedSort(): void
    {
        if (! isset(self::SORTS[$this->sort])) {
            $this->sort = 'newest';
        }
        $this->resetPage();
    }

    public function create(): void
    {
        $this->resetForm();

        // same fallback as the API: the default group when none is chosen
        $this->customer_group_id = (string) ($this->groupFilter !== '' && ctype_digit($this->groupFilter)
            ? $this->groupFilter
            : ($this->groups->firstWhere('is_default', true)?->id ?? ''));

        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $c = Customer::query()->findOrFail($id);

        $this->resetForm();
        $this->editingId = $c->id;
        $this->customer_group_id = (string) ($c->customer_group_id ?? '');
        $this->name_en = (string) $c->name_en;
        $this->name_kh = (string) $c->name_kh;
        $this->phone = (string) $c->phone;
        $this->email = (string) $c->email;
        $this->address = (string) $c->address;
        $this->birthday = (string) $c->birthday?->format('Y-m-d');
        $this->note = (string) $c->note;
        $this->discount_type = (string) $c->discount_type;
        $this->discount_value = $c->discount_value !== null ? (string) (float) $c->discount_value : '';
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

        foreach (['customer_group_id', 'name_kh', 'phone', 'email', 'address', 'birthday', 'note', 'discount_type'] as $f) {
            $v[$f] = ($v[$f] ?? '') !== '' ? $v[$f] : null;
        }
        $v['discount_value'] = ($v['discount_value'] ?? '') !== '' ? $v['discount_value'] : null;

        if ($v['discount_value'] === null) {
            $v['discount_type'] = null;
        }

        DB::transaction(function () use (&$v) {
            if ($this->editingId) {
                Customer::query()->findOrFail($this->editingId)->update($v);

                return;
            }

            if (empty($v['customer_group_id'])) {
                $v['customer_group_id'] = CustomerGroup::where('is_default', true)->value('id');
            }

            // the code is generated in the Customer model (creating event)
            Customer::create($v);
        });

        $message = $this->editingId ? __('Customer updated successfully.') : __('Customer created successfully.');

        $this->closeForm();
        $this->dispatch('notify', type: 'success', message: $message);
    }

    public function toggleStatus(int $id): void
    {
        $c = Customer::query()->findOrFail($id);
        $c->update(['is_active' => ! $c->is_active]);

        $this->dispatch('notify', type: 'success', message: $c->is_active
            ? __('Customer activated successfully.')
            : __('Customer deactivated successfully.'));
    }

    public function confirmDelete(int $id): void
    {
        Customer::query()->findOrFail($id);
        $this->confirmingDeleteId = $id;
    }

    public function delete(): void
    {
        $c = Customer::query()->findOrFail((int) $this->confirmingDeleteId);
        $this->confirmingDeleteId = null;

        try {
            $c->delete();
        } catch (QueryException) {
            // has sales: keep the history, deactivate instead
            $this->dispatch('notify', type: 'error', message: __('This customer has sales history. Deactivate the customer instead.'));
            return;
        }

        $this->dispatch('notify', type: 'success', message: __('Customer deleted successfully.'));
    }

    private function resetForm(): void
    {
        $this->reset([
            'editingId',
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
            'is_active'
        ]);
        $this->resetValidation();
    }

    public function render()
    {
        $base = Customer::query();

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
            ->orderBy($col, $dir)
            ->orderByDesc('id')
            ->paginate($this->perPage);

        return view('livewire.admin.customer.customer-list', compact('customers', 'stats'));
    }
}
