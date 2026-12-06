<?php

namespace App\Livewire\Admin\Setting\Clients;

use App\Models\Client;
use App\Services\ImageUploadService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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

    public ?int $confirmingDeleteId = null;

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

        return $rules;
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

        $validated = $this->validate();

        // Livewire does not run ConvertEmptyStringsToNull, so do it here.
        $data = collect($validated)
            ->except('logo')
            ->map(fn($v) => $v === '' ? null : $v)
            ->all();

        if ($this->logo) {
            $data['logo'] = $imageService->upload($this->logo, 'clients/logos');
        }

        if ($this->editingId) {
            $this->findAuthorized($this->editingId)->update($data);
            $message = __('Client updated successfully.');
        } else {
            $data['created_by'] = auth()->id();

            DB::transaction(function () use ($data) {
                $client = Client::create($data);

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
