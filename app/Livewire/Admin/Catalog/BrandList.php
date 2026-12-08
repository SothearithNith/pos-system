<?php

namespace App\Livewire\Admin\Catalog;

use App\Models\Client;
use App\Models\Brand;
use App\Services\ImageUploadService;
use Illuminate\Database\QueryException;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Brand')]
class BrandList extends Component
{
    use WithFileUploads, WithPagination;

    private const LOGO_DIR = 'brands/logos';

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = ''; // '', '1', '0'

    /** '' = all, 'default' = default brands, 'mine' = own brands (client users), '<id>' = one client (platform) */
    #[Url(except: '')]
    public string $scopeFilter = '';

    public int $perPage = 10;

    // Form state (field names match BrandRequest)
    public bool $showForm = false;
    public ?int $editingId = null;

    public string $client_id = ''; // '' = default brand (shared by every client)
    public string $name_en = '';
    public string $name_kh = '';
    public bool $is_active = true;
    public $logo = null;
    public bool $remove_logo = false;
    public ?string $existingLogo = null;

    public ?int $confirmingDeleteId = null;

    /* ---------------------------------------------------------------
     | Scope
     | - Platform users (no client) manage default brands (client_id NULL)
     |   and can see/manage every client's brands.
     | - Client users see the default brands (read-only) plus their own
     |   brands, and can only create/edit/delete their own.
     * ------------------------------------------------------------- */

    #[Computed]
    public function scopedClientId(): ?int
    {
        return auth()->user()->client_id ?: null;
    }

    /** Brands the current user can see. */
    private function visibleQuery()
    {
        return Brand::query()->when(
            $this->scopedClientId,
            fn($q, $id) => $q->where(fn($w) => $w->where('client_id', $id)->orWhereNull('client_id'))
        );
    }

    /** A brand the current user may change (never a default brand for client users). */
    private function findManageable(int $id): Brand
    {
        $brand = Brand::findOrFail($id);

        if ($this->scopedClientId && (int) $brand->client_id !== $this->scopedClientId) {
            abort(403, 'You can only manage your own brands.');
        }

        return $brand;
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
            : Client::query()->whereIn('id', Brand::query()->whereNotNull('client_id')->select('client_id'))
            ->orderBy('name_en')->get(['id', 'name_en']);
    }

    /* ---------------------------------------------------------------
     | Validation (mirrors BrandRequest)
     * ------------------------------------------------------------- */

    private function ownerId(): ?int
    {
        return $this->client_id !== '' ? (int) $this->client_id : null;
    }

    protected function rules(): array
    {
        $ownerId = $this->ownerId();

        return [
            'client_id' => ['nullable', 'integer', Rule::exists('clients', 'id')],
            'name_en' => [
                'required',
                'string',
                'max:255',
                // unique inside the same owner (default brands, or one client)
                Rule::unique('brands', 'name_en')
                    ->where(fn($q) => $ownerId ? $q->where('client_id', $ownerId) : $q->whereNull('client_id'))
                    ->ignore($this->editingId),
                // a client brand cannot repeat a default brand
                function (string $attribute, mixed $value, \Closure $fail) use ($ownerId) {
                    if ($ownerId && Brand::whereNull('client_id')->where('name_en', $value)->exists()) {
                        $fail(__('This brand is already available as a default brand.'));
                    }
                },
            ],
            'name_kh' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    protected function messages(): array
    {
        return [
            'name_en.required' => __('The English name is required.'),
            'name_en.unique' => __('This brand name already exists.'),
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
    public function updatedScopeFilter(): void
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

        $this->client_id = $this->scopedClientId
            ? (string) $this->scopedClientId
            : (ctype_digit($this->scopeFilter) ? $this->scopeFilter : '');

        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $brand = $this->findManageable($id);

        $this->resetForm();
        $this->editingId = $brand->id;
        $this->client_id = (string) ($brand->client_id ?? '');
        $this->name_en = (string) $brand->name_en;
        $this->name_kh = (string) $brand->name_kh;
        $this->is_active = (bool) $brand->is_active;
        $this->existingLogo = $brand->logo ? app(ImageUploadService::class)->url($brand->logo) : null;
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
        $existing = $this->editingId ? $this->findManageable($this->editingId) : null;

        // The owner never changes after creation; client users always own what they create.
        if ($existing) {
            $this->client_id = (string) ($existing->client_id ?? '');
        } elseif ($this->scopedClientId) {
            $this->client_id = (string) $this->scopedClientId;
        }

        $this->name_en = trim($this->name_en);
        $this->name_kh = trim($this->name_kh);

        $validated = $this->validate();

        // Livewire does not run ConvertEmptyStringsToNull, so do it here.
        $data = collect($validated)
            ->except('logo')
            ->map(fn($v) => $v === '' ? null : $v)
            ->all();
        $data['client_id'] = $data['client_id'] !== null ? (int) $data['client_id'] : null;

        $oldLogo = null;

        if ($this->logo) {
            $oldLogo = $existing?->logo;
            $data['logo'] = $imageService->upload($this->logo, self::LOGO_DIR);
        } elseif ($existing && $this->remove_logo) {
            $oldLogo = $existing->logo;
            $data['logo'] = null;
        }

        if ($existing) {
            unset($data['client_id']);
            $existing->update($data);

            // Delete the old file only after the DB update succeeded
            if ($oldLogo) {
                $imageService->delete($oldLogo);
            }

            $message = __('Brand updated successfully.');
        } else {
            Brand::create($data);
            $message = __('Brand created successfully.');
        }

        $this->closeForm();
        $this->dispatch('notify', type: 'success', message: $message);
    }

    public function toggleStatus(int $id): void
    {
        $brand = $this->findManageable($id);
        $brand->update(['is_active' => ! $brand->is_active]);

        $this->dispatch('notify', type: 'success', message: $brand->is_active
            ? __('Brand activated successfully.')
            : __('Brand deactivated successfully.'));
    }

    public function confirmDelete(int $id): void
    {
        $this->findManageable($id);
        $this->confirmingDeleteId = $id;
    }

    public function delete(ImageUploadService $imageService): void
    {
        $brand = $this->findManageable((int) $this->confirmingDeleteId);
        $logo = $brand->logo;

        try {
            $brand->delete();
        } catch (QueryException) {
            $this->confirmingDeleteId = null;
            $this->dispatch('notify', type: 'error', message: __('This brand is still in use and cannot be deleted.'));
            return;
        }

        if ($logo) {
            $imageService->delete($logo);
        }

        $this->confirmingDeleteId = null;
        $this->dispatch('notify', type: 'success', message: __('Brand deleted successfully.'));
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'client_id', 'name_en', 'name_kh', 'is_active', 'logo', 'remove_logo', 'existingLogo']);
        $this->resetValidation();
    }

    public function render()
    {
        $base = $this->visibleQuery();

        $stats = [
            'total' => (clone $base)->count(),
            'active' => (clone $base)->where('is_active', true)->count(),
            'inactive' => (clone $base)->where('is_active', false)->count(),
            'default' => (clone $base)->whereNull('client_id')->count(),
        ];

        // Platform users see brands grouped: default brands first, then each client.
        $isGrouped = ! $this->scopedClientId;

        $brands = (clone $base)
            ->with('client:id,name_en,name_kh,logo,is_active')
            ->when($this->scopeFilter === 'default', fn($q) => $q->whereNull('client_id'))
            ->when($this->scopeFilter === 'mine' && $this->scopedClientId, fn($q) => $q->where('client_id', $this->scopedClientId))
            ->when($isGrouped && ctype_digit($this->scopeFilter), fn($q) => $q->where('client_id', (int) $this->scopeFilter))
            ->when($this->status !== '', fn($q) => $q->where('is_active', $this->status === '1'))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->where(fn($q) => $q
                    ->where('name_en', 'ilike', $term)
                    ->orWhere('name_kh', 'ilike', $term));
            })
            ->orderByRaw('client_id is not null') // default brands first
            ->when(
                $isGrouped,
                fn($q) => $q
                    ->orderBy(Client::select('name_en')->whereColumn('clients.id', 'brands.client_id'))
                    ->orderBy('name_en'),
                fn($q) => $q->orderByDesc('id'),
            )
            ->paginate($this->perPage);

        // Group the current page (0 = default brands), keeping the DB ordering
        $groups = $isGrouped
            ? $brands->getCollection()->groupBy(fn($s) => $s->client_id ?? 0)
            : collect([0 => $brands->getCollection()]);

        return view('livewire.admin.catalog.brand-list', compact('brands', 'groups', 'stats', 'isGrouped'));
    }
}
