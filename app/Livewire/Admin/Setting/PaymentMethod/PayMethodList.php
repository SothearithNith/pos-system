<?php

namespace App\Livewire\Admin\Setting\PaymentMethod;

use App\Models\Client;
use App\Models\PaymentMethod;
use Illuminate\Database\QueryException;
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
#[Title('Payment Method')]
class PayMethodList extends Component
{
    use WithPagination;

    public const TYPES = ['cash', 'bank', 'qr', 'card', 'wallet', 'credit', 'other'];

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';        // '', '1', '0'

    #[Url(except: '')]
    public string $typeFilter = '';    // '' or one of TYPES

    /** '', 'default' (shared by every client) or a client id — platform users only */
    #[Url(except: '')]
    public string $clientFilter = '';

    public int $perPage = 10;

    // Form state (field names match PaymentMethodRequest)
    public bool $showForm = false;
    public bool $readonly = false;       // viewing a shared method the user may not change
    public ?int $editingId = null;

    public string $client_id = '';       // '' = shared by every client
    public string $code = '';
    public string $name_en = '';
    public string $name_kh = '';
    public string $type = 'cash';
    public bool $is_cash = false;
    public bool $is_default = false;
    public string $sort_order = '0';
    public bool $is_active = true;

    public ?int $confirmingDeleteId = null;

    /* ---------------------------------------------------------------
     | Scope: client users see shared methods + their own, and can only change their own
     * ------------------------------------------------------------- */

    #[Computed]
    public function scopedClientId(): ?int
    {
        return auth()->user()->client_id ?: null;
    }

    private function baseQuery()
    {
        $cid = $this->scopedClientId;

        return PaymentMethod::query()
            ->when($cid, fn($q) => $q->where(fn($w) => $w->where('client_id', $cid)->orWhereNull('client_id')));
    }

    private function findVisible(int $id): PaymentMethod
    {
        return $this->baseQuery()->findOrFail($id);
    }

    private function canManage(PaymentMethod $m): bool
    {
        $cid = $this->scopedClientId;

        return ! $cid || (int) $m->client_id === $cid;
    }

    private function findManageable(int $id): PaymentMethod
    {
        $m = $this->findVisible($id);

        abort_unless($this->canManage($m), 403, 'Shared payment methods cannot be changed.');

        return $m;
    }

    /* ---------------------------------------------------------------
     | Lookups
     * ------------------------------------------------------------- */

    #[Computed]
    public function filterClients()
    {
        return $this->scopedClientId ? collect() : Client::query()->orderBy('name_en')->get(['id', 'name_en']);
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

    /* ---------------------------------------------------------------
     | Validation (mirrors PaymentMethodRequest)
     * ------------------------------------------------------------- */

    protected function rules(): array
    {
        $clientId = $this->client_id !== '' ? (int) $this->client_id : null;

        return [
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('payment_methods', 'code')
                    ->where(fn($q) => $clientId === null ? $q->whereNull('client_id') : $q->where('client_id', $clientId))
                    ->ignore($this->editingId)
            ],
            'name_en' => ['required', 'string', 'max:255'],
            'name_kh' => ['nullable', 'string', 'max:255'],
            'type' => ['required', 'string', 'max:30', Rule::in(self::TYPES)],
            'is_cash' => ['boolean'],
            'is_default' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
            'client_id' => ['nullable', 'integer', Rule::exists('clients', 'id')],
        ];
    }

    protected function messages(): array
    {
        return [
            'code.required' => __('Payment method code is required.'),
            'code.unique' => __('This payment method code already exists.'),
            'name_en.required' => __('Payment method English name is required.'),
            'type.in' => __('Invalid payment method type.'),
            'client_id.exists' => __('The selected client does not exist.'),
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
    public function updatedTypeFilter(): void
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
        }

        $this->sort_order = (string) (((int) $this->baseQuery()->max('sort_order')) + 1);
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $m = $this->findVisible($id);

        $this->resetForm();
        $this->editingId = $m->id;
        $this->readonly = ! $this->canManage($m);
        $this->client_id = (string) ($m->client_id ?? '');   // the owner never changes after creation
        $this->code = (string) $m->code;
        $this->name_en = (string) $m->name_en;
        $this->name_kh = (string) $m->name_kh;
        $this->type = (string) $m->type;
        $this->is_cash = (bool) $m->is_cash;
        $this->is_default = (bool) $m->is_default;
        $this->sort_order = (string) ($m->sort_order ?? 0);
        $this->is_active = (bool) $m->is_active;

        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function updatedType(): void
    {
        // picking "cash" is the common case for the cash flag; the user can still change it
        $this->is_cash = $this->type === 'cash';
    }

    public function save(): void
    {
        if ($this->readonly) {
            return;
        }

        $existing = $this->editingId ? $this->findManageable($this->editingId) : null;

        if ($existing) {
            $this->client_id = (string) ($existing->client_id ?? '');
        } elseif ($this->scopedClientId) {
            $this->client_id = (string) $this->scopedClientId;
        }

        $v = $this->validate();
        $clientId = $this->client_id !== '' ? (int) $this->client_id : null;

        $data = Arr::only($v, ['code', 'name_en', 'type', 'is_cash', 'is_default', 'is_active']);
        $data['name_kh'] = ($v['name_kh'] ?? '') !== '' ? $v['name_kh'] : null;
        $data['sort_order'] = (int) ($v['sort_order'] ?? 0);

        DB::transaction(function () use ($existing, $data, $clientId) {
            $method = $existing
                ? tap($existing)->update($data)
                : PaymentMethod::query()->create($data + ['client_id' => $clientId]);

            // only one default method per owner
            if ($data['is_default']) {
                $this->sameOwner($clientId)->where('id', '!=', $method->id)->update(['is_default' => false]);
            }
        });

        $message = $existing ? __('Payment method updated successfully.') : __('Payment method created successfully.');

        $this->closeForm();
        $this->dispatch('notify', type: 'success', message: $message);
    }

    private function sameOwner(?int $clientId)
    {
        return PaymentMethod::query()->when(
            $clientId === null,
            fn($q) => $q->whereNull('client_id'),
            fn($q) => $q->where('client_id', $clientId),
        );
    }

    public function toggleStatus(int $id): void
    {
        $m = $this->findManageable($id);
        $m->update(['is_active' => ! $m->is_active]);

        $this->dispatch('notify', type: 'success', message: $m->is_active
            ? __('Payment method activated successfully.')
            : __('Payment method deactivated successfully.'));
    }

    public function makeDefault(int $id): void
    {
        $m = $this->findManageable($id);

        DB::transaction(function () use ($m) {
            $this->sameOwner($m->client_id ? (int) $m->client_id : null)->where('id', '!=', $m->id)->update(['is_default' => false]);
            $m->update(['is_default' => true]);
        });

        $this->dispatch('notify', type: 'success', message: __('Default payment method updated.'));
    }

    public function confirmDelete(int $id): void
    {
        $this->findManageable($id);
        $this->confirmingDeleteId = $id;
    }

    public function delete(): void
    {
        $m = $this->findManageable((int) $this->confirmingDeleteId);
        $this->confirmingDeleteId = null;

        try {
            $m->delete();
        } catch (QueryException) {
            // already used by sales / shifts: keep the history, deactivate instead
            $this->dispatch(
                'notify',
                type: 'error',
                message: __('This payment method is already used. Deactivate it instead.')
            );
            return;
        }

        $this->dispatch('notify', type: 'success', message: __('Payment method deleted successfully.'));
    }

    private function resetForm(): void
    {
        $this->reset([
            'editingId',
            'readonly',
            'client_id',
            'code',
            'name_en',
            'name_kh',
            'type',
            'is_cash',
            'is_default',
            'sort_order',
            'is_active'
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
            'cash' => (clone $base)->where('is_cash', true)->count(),
        ];

        $methods = (clone $base)
            ->with('client:id,name_en,name_kh,logo,is_active')
            ->when(! $this->scopedClientId && $this->clientFilter === 'default', fn($q) => $q->whereNull('client_id'))
            ->when(! $this->scopedClientId && ctype_digit($this->clientFilter), fn($q) => $q->where('client_id', (int) $this->clientFilter))
            ->when($this->status !== '', fn($q) => $q->where('is_active', $this->status === '1'))
            ->when(in_array($this->typeFilter, self::TYPES, true), fn($q) => $q->where('type', $this->typeFilter))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->where(fn($w) => $w->where('code', 'ilike', $term)
                    ->orWhere('name_en', 'ilike', $term)
                    ->orWhere('name_kh', 'ilike', $term));
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate($this->perPage);

        $actor = $this->scopedClientId;
        $manageable = $methods->getCollection()->mapWithKeys(fn($m) => [
            $m->id => ! $actor || (int) $m->client_id === $actor,
        ]);

        return view('livewire.admin.setting.payment-method.pay-method-list', compact('methods', 'stats', 'manageable'));
    }
}
