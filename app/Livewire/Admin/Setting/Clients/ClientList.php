<?php

namespace App\Livewire\Admin\Setting\Clients;

use App\Livewire\Admin\Setting\PaymentMethod\PayMethodList;
use App\Livewire\Concerns\WithAlerts;
use App\Models\Client;
use App\Models\PaymentMethod;
use App\Models\Plan;
use App\Services\ImageUploadService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Client List')]
class ClientList extends Component
{
    use WithFileUploads, WithPagination, WithAlerts;

    private const PLATFORM_ONLY_FIELDS = ['plan_id', 'is_active', 'created_by', 'plan_expires_at', 'base_currency'];

    private const DEFAULT_METHODS = [
        ['code' => 'CASH', 'name_en' => 'Cash', 'type' => 'cash', 'is_cash' => true, 'is_default' => true],
        ['code' => 'KHQR', 'name_en' => 'KHQR', 'type' => 'qr', 'is_cash' => false, 'is_default' => false],
    ];

    #[Url(except: '')]
    public string $search = '';
    #[Url(except: '')]
    public string $status = '';
    #[Url(except: '')]
    public ?string $planFilter = '';
    public int $perPage = 10;

    public bool $showForm = false;
    public ?int $editingId = null;
    public ?string $plan_id = null;
    public string $name_en = '';
    public string $name_kh = '';
    public string $tin_no = '';
    public string $contact = '';
    public string $address = '';
    public string $base_currency = 'USD';
    public string $plan_expires_at = '';
    public bool $is_active = true;
    public $logo = null;
    public ?string $existingLogo = null;
    public array $methods = [];

    /** Client whose plan popup is open. */
    public ?int $planClientId = null;
    public string $planClientName = '';

    #[Computed]
    public function isPlatform(): bool
    {
        return auth()->user()->can('clients.create');
    }

    #[Computed]
    public function plans()
    {
        return Plan::orderBy('price_monthly')->get();
    }

    /** Options for x-searchable-select. $keep stays listed even if that plan is inactive. */
    public function planOptions(int|string|null $keep = null)
    {
        $km = app()->getLocale() === 'km';

        return $this->plans
            ->filter(fn($p) => $p->is_active || (string) $p->id === (string) $keep)
            ->map(function ($p) use ($km) {
                $name = $km ? ($p->name_kh ?: $p->name_en) : $p->name_en;

                return (object) ['id' => (string) $p->id, 'name' => $name, 'name_en' => $name, 'name_kh' => $p->name_kh];
            })
            ->values();
    }

    #[Computed]
    public function sharedMethods(): bool
    {
        return $this->hasSharedMethods();
    }

    private function findAuthorized(int $id): Client
    {
        $client = Client::findOrFail($id);
        abort_if(! $this->isPlatform && (int) auth()->user()->client_id !== $client->id, 403, 'You can only access your own client.');

        return $client;
    }

    private function authorizePlatform(): void
    {
        abort_unless($this->isPlatform, 403, 'Only platform users can perform this action.');
    }

    private function planError(?Plan $plan, int $branches): ?string
    {
        if (! $plan || $plan->max_branches === null || $branches <= $plan->max_branches) {
            return null;
        }

        return __('This plan allows :max branches, but the client has :count.', ['max' => $plan->max_branches, 'count' => $branches]);
    }

    protected function rules(): array
    {
        $rules = [
            'plan_id' => ['nullable', 'exists:plans,id', function ($attribute, $value, $fail) {
                $branches = $this->editingId ? Client::findOrFail($this->editingId)->branches()->count() : 1;

                if ($error = $this->planError(Plan::find($value), $branches)) {
                    $fail($error);
                }
            }],
            'name_en' => ['required', 'string', 'max:255', Rule::unique('clients', 'name_en')->ignore($this->editingId)],
            'name_kh' => ['nullable', 'string', 'max:255'],
            'tin_no' => ['nullable', 'string', 'max:255', Rule::unique('clients', 'tin_no')->ignore($this->editingId)],
            'contact' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'base_currency' => ['required', 'string', Rule::in(['USD', 'KHR'])],
            'plan_expires_at' => ['nullable', 'date'],
            'is_active' => ['boolean'],
        ];

        if (! $this->isPlatform) {
            $rules = collect($rules)->except(self::PLATFORM_ONLY_FIELDS)->all();
        }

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

        for ($code = $base, $n = 2; in_array($code, $taken, true); $n++) {
            $code = $base . $n;
        }

        return $code;
    }

    private function syncMethods(Client $client): ?string
    {
        $existing = PaymentMethod::withoutGlobalScopes()->where('client_id', $client->id)->get()->keyBy('id');
        $taken = $existing->pluck('code')->map(fn($c) => strtoupper((string) $c))->all();

        $rows = array_values($this->methods);
        $default = collect($rows)->search(fn($r) => ! empty($r['is_default']));
        $default = $default === false ? 0 : $default;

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
                DB::transaction(fn() => $m->delete());
            } catch (QueryException) {
                $blocked[] = $m->name_en;
            }
        }

        return $blocked ? implode(', ', $blocked) : null;
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status', 'planFilter', 'perPage'])) {
            $this->resetPage();
        }
    }

    /** Shows a duplicate or empty name before the person presses Save. */
    public function updatedNameEn(): void
    {
        $this->name_en = trim($this->name_en);
        $this->validateOnly('name_en');
    }

    public function updatedTinNo(): void
    {
        $this->validateOnly('tin_no');
    }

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

        foreach (['name_en', 'name_kh', 'tin_no', 'contact', 'address', 'base_currency'] as $field) {
            $this->{$field} = (string) $client->{$field};
        }

        $this->plan_id = $client->plan_id ? (string) $client->plan_id : null;

        $this->plan_expires_at = $client->plan_expires_at?->format('Y-m-d') ?? '';
        $this->is_active = $client->is_active;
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

    /** Quick renew: adds months to the expiry date, or to today if already expired. */
    public function extendExpiry(int $months): void
    {
        $this->authorizePlatform();
        $from = $this->plan_expires_at ? Carbon::parse($this->plan_expires_at)->max(today()) : today();
        $this->plan_expires_at = $from->addMonthsNoOverflow($months)->format('Y-m-d');
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function save(ImageUploadService $imageService): void
    {
        $this->editingId ? $this->findAuthorized($this->editingId) : $this->authorizePlatform();

        $this->methods = array_values(array_filter($this->methods, fn($m) => trim($m['name_en'] ?? '') !== ''));

        $data = collect($this->validate())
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
                $this->syncMethods($client);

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
        $this->dispatch('client-updated');
        $this->toast('success', $message);

        if ($blocked) {
            $this->toast('error', __('Kept because they already have payments: :names.', ['names' => $blocked]));
        }
    }

    public function openPlan(int $id): void
    {
        $this->authorizePlatform();
        $this->resetForm();

        $client = Client::findOrFail($id);
        $this->planClientId = $client->id;
        $this->planClientName = $client->name_en;
        $this->plan_id = $client->plan_id ? (string) $client->plan_id : null;
        $this->plan_expires_at = $client->plan_expires_at?->format('Y-m-d') ?? '';
    }

    public function closePlan(): void
    {
        $this->reset(['planClientId', 'planClientName']);
        $this->resetForm();
    }

    public function savePlan(): void
    {
        $this->authorizePlatform();
        $this->validate([
            'plan_id' => ['nullable', 'exists:plans,id'],
            'plan_expires_at' => ['nullable', 'date'],
        ]);

        $client = Client::withCount('branches')->findOrFail($this->planClientId);
        $plan = blank($this->plan_id) ? null : Plan::findOrFail($this->plan_id);

        if ($error = $this->planError($plan, $client->branches_count)) {
            $this->addError('plan_id', $error);

            return;
        }

        $client->update([
            'plan_id' => $plan?->id,
            'plan_expires_at' => $this->plan_expires_at ?: null,
        ]);

        $this->closePlan();
        $this->toast('success', __('Plan updated.'));
    }

    public function toggleStatus(int $id): void
    {
        $this->authorizePlatform();
        $client = Client::findOrFail($id);
        $client->update(['is_active' => ! $client->is_active]);

        $this->toast('success', $client->is_active
            ? __('Client activated successfully.')
            : __('Client deactivated successfully.'));
    }

    public function confirmDelete(int $id): void
    {
        $this->authorizePlatform();
        $this->confirm('client-delete', __('Delete this client?'), __('This action cannot be undone.'), ['id' => $id], true);
    }

    #[On('client-delete')]
    public function delete(int $id): void
    {
        $this->authorizePlatform();

        try {
            DB::transaction(fn() => Client::findOrFail($id)->delete());
        } catch (QueryException) {
            $this->alert('error', __('Cannot delete'), __('This client has related data. Deactivate it instead.'));

            return;
        }

        $this->resetPage();
        $this->toast('success', __('Client deleted successfully.'));
    }

    private function resetForm(): void
    {
        $this->reset([
            'editingId',
            'plan_id',
            'name_en',
            'name_kh',
            'tin_no',
            'contact',
            'address',
            'plan_expires_at',
            'logo',
            'existingLogo',
            'methods',
            'base_currency',
            'is_active',
        ]);
        $this->resetValidation();
    }

    public function render()
    {
        $term = trim($this->search);

        $clients = Client::query()
            ->with('plan')
            ->withCount('branches')
            ->when(! $this->isPlatform, fn($q) => $q->where('id', auth()->user()->client_id))
            ->when($this->status !== '', fn($q) => $q->where('is_active', $this->status === '1'))
            ->when(filled($this->planFilter), fn($q) => $this->planFilter === 'none'
                ? $q->whereNull('plan_id')
                : $q->where('plan_id', $this->planFilter))
            ->when($term !== '', fn($q) => $q->where(fn($w) => $w
                ->where('name_en', 'like', "%{$term}%")
                ->orWhere('name_kh', 'like', "%{$term}%")
                ->orWhere('tin_no', 'like', "%{$term}%")
                ->orWhere('contact', 'like', "%{$term}%")))
            ->orderByDesc('id')
            ->paginate($this->perPage);

        $stats = $this->isPlatform ? [
            '' => [__('All clients'), Client::count(), 'bi-buildings'],
            '1' => [__('Active'), Client::where('is_active', true)->count(), 'bi-check2-circle'],
            '0' => [__('Inactive'), Client::where('is_active', false)->count(), 'bi-pause-circle'],
            'expiring' => [__('Expiring in 30 days'), Client::whereBetween('plan_expires_at', [today(), today()->addDays(30)->endOfDay()])->count(), 'bi-hourglass-split'],
        ] : [];

        return view('livewire.admin.setting.clients.client-list', compact('clients', 'stats'));
    }
}
