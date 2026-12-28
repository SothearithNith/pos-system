<?php

namespace App\Livewire\Admin\Setting\Branch;

use App\Livewire\Concerns\WithAlerts;
use App\Models\Branch;
use App\Models\Client;
use App\Services\ImageUploadService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Branch List')]
class BranchList extends Component
{
    use WithFileUploads, WithPagination, WithAlerts;

    private const LOGO_DIR = 'clients/branches/logos';

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = ''; // '', '1', '0'

    #[Url(except: '')]
    public string $clientFilter = '';

    /** 'client' = clients with their branches indented, 'list' = branches only */
    #[Url(except: 'client')]
    public string $view = 'client';

    public int $perPage = 10;

    // Form state (field names match BranchesRequest)
    public bool $showForm = false;
    public ?int $editingId = null;

    public string $name_en = '';
    public string $name_kh = '';
    public string $abbreviation = '';
    public string $phone = '';
    public string $address = '';
    public string $client_id = '';
    public bool $is_active = true;
    public $logo = null;
    public bool $remove_logo = false;
    public ?string $existingLogo = null;

    public ?int $confirmingDeleteId = null;
    #[Computed]
    public function scopedClientId(): ?int
    {
        return auth()->user()->client_id ?: null;
    }

    private function baseQuery()
    {
        return Branch::query()
            ->when($this->scopedClientId, fn($q, $id) => $q->where('client_id', $id));
    }

    private function findAuthorized(int $id): Branch
    {
        $branch = Branch::findOrFail($id);

        if ($this->scopedClientId && $branch->client_id !== $this->scopedClientId) {
            abort(403, 'You can only access your own branches.');
        }

        return $branch;
    }

    #[Computed]
    public function clientOptions()
    {
        if ($this->scopedClientId) {
            return collect();
        }

        return Client::query()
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
            : Client::query()->has('branches')->orderBy('name_en')->get(['id', 'name_en']);
    }

    protected function rules(): array
    {
        return [
            'name_en' => ['required', 'string', Rule::unique('branches', 'name_en')->ignore($this->editingId)],
            'name_kh' => ['nullable', 'string'],
            'abbreviation' => ['required', 'string'],
            'phone' => ['nullable', 'string'],
            'address' => ['nullable', 'string'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'client_id' => ['required', 'integer', 'exists:clients,id', $this->branchLimitRule()],
            'is_active' => ['boolean'],
        ];
    }

    /** Checked here so a full plan is rejected before the logo is uploaded. */
    private function branchLimitRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            $current = $this->editingId ? Branch::whereKey($this->editingId)->value('client_id') : null;

            if ((int) $value === (int) $current) {
                return;
            }

            $client = Client::with('plan')->find((int) $value);

            if ($client?->branchLimitReached()) {
                $fail(__('The branch limit of this plan is reached (:max). Change the plan to add more branches.', ['max' => $client->maxBranches()]));
            }
        };
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }
    public function updatedStatus(): void
    {
        $this->resetPage();
    }
    public function updatedClientFilter(): void
    {
        $this->resetPage();
    }
    public function updatedView(): void
    {
        $this->view = $this->view === 'list' ? 'list' : 'client';
        $this->resetPage();
    }
    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        if ($this->scopedClientId && Client::with('plan')->find($this->scopedClientId)?->branchLimitReached()) {
            $this->toast('error', __('Your plan has reached its branch limit.'));
            return;
        }

        $this->resetForm();
        $this->client_id = (string) ($this->scopedClientId ?? $this->clientFilter);
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $branch = $this->findAuthorized($id);

        $this->resetForm();
        $this->editingId = $branch->id;
        $this->name_en = (string) $branch->name_en;
        $this->name_kh = (string) $branch->name_kh;
        $this->abbreviation = (string) $branch->abbreviation;
        $this->phone = (string) $branch->phone;
        $this->address = (string) $branch->address;
        $this->client_id = (string) $branch->client_id;
        $this->is_active = (bool) $branch->is_active;
        $this->existingLogo = $branch->logo ? app(ImageUploadService::class)->url($branch->logo) : null;
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    /** Same intent as the API's `remove_logo` flag. */
    public function clearLogo(): void
    {
        $this->logo = null;
        $this->existingLogo = null;
        $this->remove_logo = true;
    }

    public function save(ImageUploadService $imageService): void
    {
        $existing = $this->editingId ? $this->findAuthorized($this->editingId) : null;

        // Client-bound users can only work inside their own client.
        if ($this->scopedClientId) {
            $this->client_id = (string) $this->scopedClientId;
        }

        $validated = $this->validate();

        // Livewire does not run ConvertEmptyStringsToNull, so do it here.
        $data = collect($validated)
            ->except('logo')
            ->map(fn($v) => $v === '' ? null : $v)
            ->all();
        $data['client_id'] = (int) $data['client_id'];

        $oldLogo = null;

        if ($this->logo) {
            $oldLogo = $existing?->logo;
            $data['logo'] = $imageService->upload($this->logo, self::LOGO_DIR);
        } elseif ($existing && $this->remove_logo) {
            $oldLogo = $existing->logo;
            $data['logo'] = null;
        }

        if ($existing) {
            $existing->update($data);

            // Delete the old file only after the DB update succeeded
            if ($oldLogo) {
                $imageService->delete($oldLogo);
            }

            $message = __('Branch updated successfully.');
        } else {
            $data['created_by'] = auth()->id();

            DB::transaction(function () use ($data) {
                $branch = Branch::create($data);

                // Every branch must have a default stock location
                $branch->stockLocations()->create([
                    'client_id' => $branch->client_id,
                    'code' => $branch->abbreviation . '-MAIN',
                    'name_en' => $branch->name_en . ' Main Stock',
                    'name_kh' => 'ស្តុកចម្បង',
                    'is_default' => true,
                    'is_active' => true,
                    'created_by' => $branch->created_by,
                ]);
            });

            $message = __('Branch created successfully.');
        }

        $this->closeForm();
        $this->toast('success', $message);
    }

    public function toggleStatus(int $id): void
    {
        $branch = $this->findAuthorized($id);
        $branch->update(['is_active' => ! $branch->is_active]);
        $message = $branch->is_active
            ? __('Branch activated successfully.')
            : __('Branch deactivated successfully.');
        $this->toast('success', $message);
    }

    public function confirmDelete(int $id): void
    {
        $this->findAuthorized($id);
        $this->confirmingDeleteId = $id;
    }

    public function delete(ImageUploadService $imageService): void
    {
        $branch = $this->findAuthorized((int) $this->confirmingDeleteId);
        $logo = $branch->logo;

        try {
            $branch->delete();
        } catch (QueryException) {
            $this->confirmingDeleteId = null;
            $this->toast('error',  __('This branch is still in use and cannot be deleted.'));
            return;
        }

        if ($logo) {
            $imageService->delete($logo);
        }

        $this->confirmingDeleteId = null;
        $this->toast('success',  __('Branch deleted successfully.'));
    }

    private function resetForm(): void
    {
        $this->reset([
            'editingId',
            'name_en',
            'name_kh',
            'abbreviation',
            'phone',
            'address',
            'client_id',
            'is_active',
            'logo',
            'remove_logo',
            'existingLogo',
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
            'clients' => (clone $base)->distinct()->count('client_id'),
        ];

        // 'client' groups branches under their client (platform users only);
        // 'list' shows branches only. Client-bound users always get the plain list.
        $isGrouped = ! $this->scopedClientId && $this->view !== 'list';
        $mode = $isGrouped ? 'client' : 'list';

        $branches = (clone $base)
            ->with('client:id,name_en,name_kh,logo,is_active')
            ->withCount('stockLocations')
            ->when(! $this->scopedClientId && $this->clientFilter !== '', fn($q) => $q->where('client_id', (int) $this->clientFilter))
            ->when($this->status !== '', fn($q) => $q->where('is_active', $this->status === '1'))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($q) use ($term) {
                    $q->where('name_en', 'like', $term)
                        ->orWhere('name_kh', 'like', $term)
                        ->orWhere('abbreviation', 'like', $term)
                        ->orWhere('phone', 'like', $term)
                        ->orWhereHas('client', fn($c) => $c->where('name_en', 'like', $term)->orWhere('name_kh', 'like', $term));
                });
            })
            ->when(
                $isGrouped,
                fn($q) => $q
                    ->orderBy(Client::select('name_en')->whereColumn('clients.id', 'branches.client_id'))
                    ->orderBy('name_en'),
                fn($q) => $q->orderByDesc('id'),
            )
            ->paginate($this->perPage);

        // Group the current page by client (keeps the DB ordering)
        $groups = $isGrouped
            ? $branches->getCollection()->groupBy('client_id')
            : collect([0 => $branches->getCollection()]);

        return view('livewire.admin.setting.branch.branch-list', compact('branches', 'groups', 'stats', 'isGrouped', 'mode'));
    }
}
