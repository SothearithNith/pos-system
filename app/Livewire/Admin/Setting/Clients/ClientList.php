<?php

namespace App\Livewire\Admin\Setting\Clients;

use App\Livewire\Admin\Setting\PaymentMethod\PayMethodList;
use App\Models\Client;
use App\Models\PaymentMethod;
use App\Services\ImageUploadService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Client List')]
class ClientList extends Component
{
    use WithFileUploads, WithPagination;

    /** Same list as ClientController::PLATFORM_ONLY_FIELDS */
    private const PLATFORM_ONLY_FIELDS = ['is_active', 'created_by', 'expired_at', 'base_currency'];

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = ''; // '', '1', '0'

    public int $perPage = 10;

    // Form state
    public bool $showForm = false;
    public ?int $editingId = null;

    public string $name_en = '';
    public string $name_kh = '';
    public string $tin_no = '';
    public string $contact = '';
    public string $address = '';
    public string $base_currency = 'USD';
    public string $expired_at = '';
    public bool $is_active = true;
    public $logo = null;
    public ?string $existingLogo = null;

    /** Payment methods of the client (columns of payment_methods that the form edits). */
    public array $methods = [];

    public ?int $confirmingDeleteId = null;

    /** Every new client starts with these (unless shared methods already exist), so sales can be completed. */
    private const DEFAULT_METHODS = [
        ['code' => 'CASH', 'name_en' => 'Cash', 'type' => 'cash', 'is_cash' => true, 'is_default' => true],
        ['code' => 'KHQR', 'name_en' => 'KHQR', 'type' => 'qr', 'is_cash' => false, 'is_default' => false],
    ];

    /* ---------------------------------------------------------------
     | Permissions (mirrors the API controller)
     * ------------------------------------------------------------- */

    #[Computed]
    public function isPlatform(): bool
    {
        return auth()->user()->can('clients.create');
    }

    private function findAuthorized(int $id): Client
    {
        $client = Client::findOrFail($id);

        if (! $this->isPlatform && auth()->user()->client_id !== $client->id) {
            abort(403, 'You can only access your own client.');
        }

        return $client;
    }

    private function authorizePlatform(): void
    {
        abort_unless($this->isPlatform, 403, 'Only platform users can perform this action.');
    }

    /* ---------------------------------------------------------------
     | Validation (mirrors ClientRequest)
     * ------------------------------------------------------------- */

    protected function rules(): array
    {
        $rules = [
            'name_en' => ['required', 'string', Rule::unique('clients', 'name_en')->ignore($this->editingId)],
            'name_kh' => ['nullable', 'string'],
            'tin_no' => ['nullable', 'string', Rule::unique('clients', 'tin_no')->ignore($this->editingId)],
            'contact' => ['nullable', 'string'],
            'address' => ['nullable', 'string'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'base_currency' => ['required', 'string', Rule::in(['USD', 'KHR'])],
            'expired_at' => ['nullable', 'date'],
            'is_active' => ['boolean'],
        ];

        if (! $this->isPlatform) {
            $rules = collect($rules)->except(self::PLATFORM_ONLY_FIELDS)->all();
        }

        // payment methods: a client needs at least one of its own unless shared methods already cover it
        $rules['methods'] = ['array', Rule::when(! $this->hasSharedMethods(), ['required', 'min:1'])];
        $rules['methods.*.name_en'] = ['required', 'string', 'max:255', 'distinct:ignore_case'];
        $rules['methods.*.type'] = ['required', 'string', Rule::in(PayMethodList::TYPES)];
        $rules['methods.*.is_cash'] = ['boolean'];
        $rules['methods.*.is_default'] = ['boolean'];

        return $rules;
    }

    protected function messages(): array
    {
        return [
            'methods.required' => __('Add at least one payment method, or sales cannot be completed.'),
            'methods.min' => __('Add at least one payment method, or sales cannot be completed.'),
            'methods.*.name_en.required' => __('Each payment method needs a name.'),
            'methods.*.name_en.distinct' => __('Payment method names must be different.'),
        ];
    }

    /* ---------------------------------------------------------------
     | Payment methods (form rows)
     * ------------------------------------------------------------- */

    /** Methods with no owner are available to every client (see Settings > Payment methods). */
    #[Computed]
    public function sharedMethods(): bool
    {
        return $this->hasSharedMethods();
    }

    private function hasSharedMethods(): bool
    {
        return PaymentMethod::withoutGlobalScopes()->whereNull('client_id')->where('is_active', true)->exists();
    }

    public function addMethod(): void
    {
        $this->methods[] = [
            'id' => null,
            'code' => null,
            'name_en' => '',
            'type' => 'other',
            'is_cash' => false,
            'is_default' => $this->methods === [],
            'is_active' => true,
        ];
    }

    public function removeMethod(int $index): void
    {
        $wasDefault = ! empty($this->methods[$index]['is_default']);

        unset($this->methods[$index]);
        $this->methods = array_values($this->methods);

        if ($wasDefault && $this->methods) {
            $this->methods[0]['is_default'] = true;
        }

        $this->resetValidation('methods');
    }

    public function setDefaultMethod(int $index): void
    {
        foreach ($this->methods as $i => $_) {
            $this->methods[$i]['is_default'] = $i === $index;
        }
    }

    /** Picking the "cash" type ticks the cash flag, like the payment methods screen. */
    public function updatedMethods($value, $key): void
    {
        [$i, $field] = array_pad(explode('.', (string) $key, 2), 2, null);

        if ($field === 'type' && isset($this->methods[$i])) {
            $this->methods[$i]['is_cash'] = $value === 'cash';
        }
    }

    private function uniqueCode(?string $wanted, string $name, array $taken): string
    {
        $base = strtoupper(preg_replace('/[^A-Z0-9]/i', '', Str::ascii($wanted ?: $name)));
        $base = substr($base !== '' ? $base : 'PM', 0, 24);

        $code = $base;
        for ($n = 2; in_array($code, $taken, true); $n++) {
            $code = $base . $n;
        }

        return $code;
    }

    /** Make the payment_methods rows of this client match the form. Returns names that could not be deleted. */
    private function syncMethods(Client $client): ?string
    {
        $existing = PaymentMethod::withoutGlobalScopes()->where('client_id', $client->id)->get()->keyBy('id');
        $taken = $existing->pluck('code')->map(fn($c) => strtoupper((string) $c))->all();

        $rows = array_values($this->methods);
        $default = collect($rows)->search(fn($r) => ! empty($r['is_default']));
        $default = $default === false ? 0 : $default;

        // one default per owner: clear first, then set it on the chosen row
        PaymentMethod::withoutGlobalScopes()->where('client_id', $client->id)->update(['is_default' => false]);

        $keep = [];

        foreach ($rows as $i => $row) {
            $m = ! empty($row['id']) ? $existing->get($row['id']) : null;

            if (! $m) {
                $m = new PaymentMethod();
                $m->client_id = $client->id;
                $m->code = $this->uniqueCode($row['code'] ?? null, $row['name_en'], $taken);
                $m->is_active = true;
                $taken[] = $m->code;
            }

            $m->name_en = trim($row['name_en']);
            $m->type = $row['type'];
            $m->is_cash = (bool) ($row['is_cash'] ?? false);
            $m->is_default = $i === $default;
            $m->sort_order = $i + 1;
            $m->save();

            $keep[] = $m->id;
        }

        $blocked = [];

        foreach ($existing->except($keep) as $m) {
            try {
                // savepoint: a failed delete (method already used) must not abort the whole save
                DB::transaction(fn() => $m->delete());
            } catch (QueryException) {
                $blocked[] = $m->name_en;
            }
        }

        return $blocked ? implode(', ', $blocked) : null;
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
        $this->authorizePlatform();
        $this->resetForm();
        $this->methods = $this->hasSharedMethods()
            ? []
            : array_map(fn($m) => ['id' => null, 'is_active' => true] + $m, self::DEFAULT_METHODS);
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $client = $this->findAuthorized($id);

        $this->resetForm();
        $this->editingId = $client->id;
        $this->name_en = (string) $client->name_en;
        $this->name_kh = (string) $client->name_kh;
        $this->tin_no = (string) $client->tin_no;
        $this->contact = (string) $client->contact;
        $this->address = (string) $client->address;
        $this->base_currency = (string) $client->base_currency;
        $this->expired_at = $client->expired_at ? \Carbon\Carbon::parse($client->expired_at)->format('Y-m-d') : '';
        $this->is_active = (bool) $client->is_active;
        $this->existingLogo = $client->logo ? Storage::disk('r2')->url($client->logo) : null;
        $this->methods = PaymentMethod::withoutGlobalScopes()->where('client_id', $client->id)
            ->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn($m) => [
                'id' => $m->id,
                'code' => (string) $m->code,
                'name_en' => (string) $m->name_en,
                'type' => (string) ($m->type ?: 'other'),
                'is_cash' => (bool) $m->is_cash,
                'is_default' => (bool) $m->is_default,
                'is_active' => (bool) $m->is_active,
            ])
            ->all();
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function removeLogoPreview(): void
    {
        $this->logo = null;
    }

    public function save(ImageUploadService $imageService): void
    {
        $this->editingId ? $this->authorizeUpdate() : $this->authorizePlatform();

        // ignore rows left blank, then validate what is left
        $this->methods = array_values(array_filter($this->methods, fn($m) => trim($m['name_en'] ?? '') !== ''));

        $validated = $this->validate();

        // Livewire does not run ConvertEmptyStringsToNull, so do it here.
        $data = collect($validated)
            ->except(['logo', 'methods'])
            ->map(fn($v) => $v === '' ? null : $v)
            ->all();

        if ($this->logo) {
            $data['logo'] = $imageService->upload($this->logo, 'clients/logos');
        }

        $blocked = null;

        if ($this->editingId) {
            DB::transaction(function () use ($data, &$blocked) {
                $client = $this->findAuthorized($this->editingId);
                $client->update($data);
                $blocked = $this->syncMethods($client);
            });
            $message = __('Client updated successfully.');
        } else {
            $data['created_by'] = auth()->id();

            DB::transaction(function () use ($data) {
                $client = Client::create($data);

                // Payment methods chosen in the form (Cash + Bank / QR by default)
                $this->syncMethods($client);

                // Default branch for every new client
                $branch = $client->branches()->create([
                    'name_en' => 'Head Office',
                    'name_kh' => 'ទីស្នាក់ការកណ្តាល',
                    'abbreviation' => 'HO',
                    'logo' => null,
                    'phone' => null,
                    'address' => $client->address,
                    'is_active' => true,
                    'created_by' => $client->created_by,
                ]);

                // ...and that branch's default stock location
                // (same as BranchesController::store)
                $branch->stockLocations()->create([
                    'client_id' => $client->id,
                    'code' => $branch->abbreviation . '-MAIN',
                    'name_en' => $branch->name_en . ' Main Stock',
                    'name_kh' => 'ស្តុកចម្បង',
                    'is_default' => true,
                    'is_active' => true,
                    'created_by' => $client->created_by,
                ]);
            });

            $message = __('Client created successfully.');
        }

        $this->closeForm();
        $this->dispatch('notify', type: 'success', message: $message);

        if ($blocked) {
            $this->dispatch('notify', type: 'error', message: __('Kept because they already have payments: :names.', ['names' => $blocked]));
        }
    }

    private function authorizeUpdate(): void
    {
        $this->findAuthorized($this->editingId);
    }

    public function toggleStatus(int $id): void
    {
        $this->authorizePlatform();

        $client = Client::findOrFail($id);
        $client->update(['is_active' => ! $client->is_active]);

        $this->dispatch('notify', type: 'success', message: $client->is_active
            ? __('Client activated successfully.')
            : __('Client deactivated successfully.'));
    }

    public function confirmDelete(int $id): void
    {
        $this->authorizePlatform();
        $this->confirmingDeleteId = $id;
    }

    public function delete(): void
    {
        $this->authorizePlatform();

        Client::findOrFail($this->confirmingDeleteId)->delete();

        $this->confirmingDeleteId = null;
        $this->dispatch('notify', type: 'success', message: __('Client deleted successfully.'));
    }

    private function resetForm(): void
    {
        $this->reset([
            'editingId',
            'name_en',
            'name_kh',
            'tin_no',
            'contact',
            'address',
            'expired_at',
            'logo',
            'existingLogo',
            'methods',
        ]);
        $this->base_currency = 'USD';
        $this->is_active = true;
        $this->resetValidation();
    }

    public function render()
    {
        $clients = Client::query()
            ->withCount('branches')
            ->when(! $this->isPlatform, fn($q) => $q->where('id', auth()->user()->client_id))
            ->when($this->status !== '', fn($q) => $q->where('is_active', $this->status === '1'))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($q) use ($term) {
                    $q->where('name_en', 'like', $term)
                        ->orWhere('name_kh', 'like', $term)
                        ->orWhere('tin_no', 'like', $term)
                        ->orWhere('contact', 'like', $term);
                });
            })
            ->orderByDesc('id')
            ->paginate($this->perPage);

        $stats = $this->isPlatform ? [
            'total' => Client::count(),
            'active' => Client::where('is_active', true)->count(),
            'inactive' => Client::where('is_active', false)->count(),
            'expiring' => Client::whereNotNull('expired_at')
                ->whereBetween('expired_at', [now()->startOfDay(), now()->addDays(30)->endOfDay()])
                ->count(),
        ] : null;

        return view('livewire.admin.setting.clients.client-list', compact('clients', 'stats'));
    }
}
