<?php

namespace App\Livewire\Admin\Purchase;

use App\Models\Client;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Supplier')]
class SupplierList extends Component
{
    use WithPagination;

    /** Global supplier used by stock opening when no supplier is sent. */
    public const GENERAL_SUPPLIER_CODE = 'GS0000007';

    // ---- Filters ----
    public string $search = '';
    public string $status = '';
    public $clientFilter = '';
    public int $perPage = 10;

    // ---- Form ----
    public bool $showForm = false;
    public ?int $editingId = null;
    public ?int $confirmingDeleteId = null;
    public $client_id = '';
    public $code = '';
    public $name_en = '';
    public $name_kh = '';
    public $contact_person = '';
    public $phone = '';
    public $email = '';
    public $address = '';
    public $tin_no = '';
    public $note = '';
    public bool $is_active = true;

    /* ------------------------------------------------------------------ */
    /*  Scope                                                              */
    /* ------------------------------------------------------------------ */

    /** null = platform/master user. Adjust to your auth setup. */
    #[Computed]
    public function scopedClientId(): ?int
    {
        $id = auth()->user()?->client_id;

        return $id ? (int) $id : null;
    }

    #[Computed]
    public function filterClients()
    {
        return Client::orderBy('name_en')->get(['id', 'name_en', 'name_kh']);
    }

    #[Computed]
    public function clientOptions()
    {
        return Client::where('is_active', true)->orderBy('name_en')->get(['id', 'name_en', 'name_kh']);
    }

    protected function scoped()
    {
        return Supplier::query()->availableTo($this->scopedClientId);
    }

    /**
     * System supplier: nobody can change it.
     * General supplier (no client_id): client users can only use it.
     */
    public function canManage(Supplier $supplier): bool
    {
        if ($supplier->isSystem() || $supplier->code === self::GENERAL_SUPPLIER_CODE) {
            return false;
        }

        return ! $this->scopedClientId
            || (int) $supplier->client_id === $this->scopedClientId;
    }

    protected function findManageable(int $id): Supplier
    {
        $supplier = $this->scoped()->findOrFail($id);

        abort_unless($this->canManage($supplier), 403);

        return $supplier;
    }

    /* ------------------------------------------------------------------ */
    /*  Hooks                                                              */
    /* ------------------------------------------------------------------ */

    public function updated($property): void
    {
        if (in_array($property, ['search', 'status', 'clientFilter', 'perPage'])) {
            $this->resetPage();
        }
    }

    /* ------------------------------------------------------------------ */
    /*  Form                                                               */
    /* ------------------------------------------------------------------ */

    protected function effectiveClientId()
    {
        return $this->scopedClientId ?? ($this->client_id !== '' ? $this->client_id : null);
    }

    protected function rules(): array
    {
        $clientId = $this->effectiveClientId();

        return [
            'client_id' => ['nullable', 'exists:clients,id'],
            'code' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('suppliers', 'code')
                    ->where(fn($q) => $clientId
                        ? $q->where(fn($w) => $w->where('client_id', $clientId)->orWhereNull('client_id'))
                        : $q)
                    ->ignore($this->editingId),
            ],
            'name_en' => ['required', 'string', 'max:255'],
            'name_kh' => ['nullable', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'tin_no' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ];
    }

    protected function messages(): array
    {
        return [
            'name_en.required' => __('English name is required.'),
            'code.unique' => __('This supplier code already exists.'),
            'email.email' => __('Enter a valid email address.'),
        ];
    }

    public function create(): void
    {
        $this->resetForm();
        $this->client_id = $this->scopedClientId ?? '';
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $s = $this->findManageable($id);

        $this->resetForm();
        $this->editingId = $s->id;
        $this->client_id = $s->client_id ?? '';
        $this->code = $s->code;
        $this->name_en = $s->name_en;
        $this->name_kh = $s->name_kh;
        $this->contact_person = $s->contact_person;
        $this->phone = $s->phone;
        $this->email = $s->email;
        $this->address = $s->address;
        $this->tin_no = $s->tin_no;
        $this->note = $s->note;
        $this->is_active = (bool) $s->is_active;

        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function save(): void
    {
        if ($this->scopedClientId) {
            $this->client_id = $this->scopedClientId;
        }

        $this->validate();

        $data = [
            'client_id' => $this->effectiveClientId(),
            'code' => $this->code ?: null,
            'name_en' => $this->name_en,
            'name_kh' => $this->name_kh ?: null,
            'contact_person' => $this->contact_person ?: null,
            'phone' => $this->phone ?: null,
            'email' => $this->email ?: null,
            'address' => $this->address ?: null,
            'tin_no' => $this->tin_no ?: null,
            'note' => $this->note ?: null,
            'is_active' => $this->is_active,
        ];

        if ($this->editingId) {
            unset($data['client_id']);
            $supplier = $this->findManageable($this->editingId);

            $supplier->update($data);
            $message = __('Supplier updated successfully.');
        } else {
            Supplier::create($data);
            $message = __('Supplier created successfully.');
        }

        $this->closeForm();
        $this->dispatch('notify', message: $message, type: 'success');
    }

    public function toggleStatus(int $id): void
    {
        $s = $this->findManageable($id);
        $s->update(['is_active' => ! $s->is_active]);

        $this->dispatch(
            'notify',
            message: $s->is_active ? __('Supplier activated successfully.') : __('Supplier deactivated successfully.'),
            type: 'success'
        );
    }

    public function confirmDelete(int $id): void
    {
        $this->confirmingDeleteId = $this->findManageable($id)->id;
    }

    public function delete(): void
    {
        if (! $this->confirmingDeleteId) {
            return;
        }

        $supplier = $this->findManageable($this->confirmingDeleteId);
        $this->confirmingDeleteId = null;

        // a supplier with purchases must be kept for history
        $inUse = Schema::hasTable('purchases')
            && DB::table('purchases')->where('supplier_id', $supplier->id)->exists();

        if ($inUse) {
            $this->dispatch(
                'notify',
                message: __('This supplier has purchases. Deactivate it instead of deleting.'),
                type: 'error'
            );

            return;
        }

        $supplier->delete();
        $this->dispatch('notify', message: __('Supplier deleted successfully.'), type: 'success');
    }

    protected function resetForm(): void
    {
        $this->reset([
            'editingId',
            'client_id',
            'code',
            'name_en',
            'name_kh',
            'contact_person',
            'phone',
            'email',
            'address',
            'tin_no',
            'note',
        ]);
        $this->is_active = true;
        $this->resetValidation();
    }


    public function render()
    {
        $isPlatform = ! $this->scopedClientId;
        $isGrouped = $isPlatform && $this->clientFilter !== 'default';

        $stats = [
            'total' => $this->scoped()->count(),
            'active' => $this->scoped()->where('is_active', true)->count(),
            'inactive' => $this->scoped()->where('is_active', false)->count(),
            'recent' => $this->scoped()->where('created_at', '>=', now()->startOfMonth())->count(),
        ];

        $suppliers = $this->scoped()
            ->with('client:id,name_en,name_kh,logo,is_active')
            ->when($isPlatform && $this->clientFilter === 'general', fn($q) => $q->whereNull('client_id'))
            ->when(
                $isPlatform && is_numeric($this->clientFilter),
                fn($q) => $q->availableTo((int) $this->clientFilter)
            )
            ->when($this->status !== '', fn($q) => $q->where('is_active', $this->status === '1'))
            ->when($this->search !== '', function ($q) {
                $term = "%{$this->search}%";
                $q->where(fn($w) => $w
                    ->where('name_en', 'ilike', $term)
                    ->orWhere('name_kh', 'ilike', $term)
                    ->orWhere('code', 'ilike', $term)
                    ->orWhere('contact_person', 'ilike', $term)
                    ->orWhere('phone', 'ilike', $term));
            })
            ->when($isGrouped, fn($q) => $q->orderByRaw('client_id is null desc')->orderBy('client_id'))
            ->orderBy('name_en')
            ->paginate($this->perPage);

        return view('livewire.admin.purchase.supplier-list', [
            'suppliers' => $suppliers,
            'groups' => $suppliers->getCollection()->groupBy(fn($s) => $s->client_id ?? 0),
            'isGrouped' => $isGrouped,
            'stats' => $stats,
        ]);
    }
}
