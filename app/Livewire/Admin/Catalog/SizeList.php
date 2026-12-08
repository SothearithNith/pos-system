<?php

namespace App\Livewire\Admin\Catalog;

use App\Models\Client;
use App\Models\Size;
use Illuminate\Database\QueryException;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Size')]
class SizeList extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = ''; // '', '1', '0'

    /** '' = all, 'default' = default sizes, 'mine' = own sizes (client users), '<id>' = one client (platform) */
    #[Url(except: '')]
    public string $scopeFilter = '';

    public int $perPage = 10;

    // Form state (field names match SizeRequest)
    public bool $showForm = false;
    public ?int $editingId = null;

    public string $client_id = ''; // '' = default size (shared by every client)
    public string $name_en = '';
    public string $name_kh = '';
    public bool $is_active = true;

    public ?int $confirmingDeleteId = null;
    #[Computed]
    public function scopedClientId(): ?int
    {
        return auth()->user()->client_id ?: null;
    }

    /** Sizes the current user can see. */
    private function visibleQuery()
    {
        return Size::query()->when(
            $this->scopedClientId,
            fn($q, $id) => $q->where(fn($w) => $w->where('client_id', $id)->orWhereNull('client_id'))
        );
    }

    /** A size the current user may change (never a default size for client users). */
    private function findManageable(int $id): Size
    {
        $size = Size::findOrFail($id);

        if ($this->scopedClientId && (int) $size->client_id !== $this->scopedClientId) {
            abort(403, 'You can only manage your own sizes.');
        }

        return $size;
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
            : Client::query()->whereIn('id', Size::query()->whereNotNull('client_id')->select('client_id'))
            ->orderBy('name_en')->get(['id', 'name_en']);
    }

    /* ---------------------------------------------------------------
     | Validation (mirrors SizeRequest)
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
                // unique inside the same owner (default sizes, or one client)
                Rule::unique('sizes', 'name_en')
                    ->where(fn($q) => $ownerId ? $q->where('client_id', $ownerId) : $q->whereNull('client_id'))
                    ->ignore($this->editingId),
                // a client size cannot repeat a default size
                function (string $attribute, mixed $value, \Closure $fail) use ($ownerId) {
                    if ($ownerId && Size::whereNull('client_id')->where('name_en', $value)->exists()) {
                        $fail(__('This size is already available as a default size.'));
                    }
                },
            ],
            'name_kh' => ['nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    protected function messages(): array
    {
        return [
            'name_en.required' => __('The English name is required.'),
            'name_en.unique' => __('This size name already exists.'),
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
        $size = $this->findManageable($id);

        $this->resetForm();
        $this->editingId = $size->id;
        $this->client_id = (string) ($size->client_id ?? '');
        $this->name_en = (string) $size->name_en;
        $this->name_kh = (string) $size->name_kh;
        $this->is_active = (bool) $size->is_active;
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function save(): void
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
            ->map(fn($v) => $v === '' ? null : $v)
            ->all();
        $data['client_id'] = $data['client_id'] !== null ? (int) $data['client_id'] : null;

        if ($existing) {
            unset($data['client_id']);
            $existing->update($data);
            $message = __('Size updated successfully.');
        } else {
            Size::create($data);
            $message = __('Size created successfully.');
        }

        $this->closeForm();
        $this->dispatch('notify', type: 'success', message: $message);
    }

    public function toggleStatus(int $id): void
    {
        $size = $this->findManageable($id);
        $size->update(['is_active' => ! $size->is_active]);

        $this->dispatch('notify', type: 'success', message: $size->is_active
            ? __('Size activated successfully.')
            : __('Size deactivated successfully.'));
    }

    public function confirmDelete(int $id): void
    {
        $this->findManageable($id);
        $this->confirmingDeleteId = $id;
    }

    public function delete(): void
    {
        $size = $this->findManageable((int) $this->confirmingDeleteId);

        try {
            $size->delete();
        } catch (QueryException) {
            $this->confirmingDeleteId = null;
            $this->dispatch('notify', type: 'error', message: __('This size is still in use and cannot be deleted.'));
            return;
        }

        $this->confirmingDeleteId = null;
        $this->dispatch('notify', type: 'success', message: __('Size deleted successfully.'));
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'client_id', 'name_en', 'name_kh', 'is_active']);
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

        // Platform users see sizes grouped: default sizes first, then each client.
        $isGrouped = ! $this->scopedClientId;

        $sizes = (clone $base)
            ->with('client:id,name_en,name_kh,is_active')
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
            ->orderByRaw('client_id is not null') // default sizes first
            ->when(
                $isGrouped,
                fn($q) => $q
                    ->orderBy(Client::select('name_en')->whereColumn('clients.id', 'sizes.client_id'))
                    ->orderBy('name_en'),
                fn($q) => $q->orderByDesc('id'),
            )
            ->paginate($this->perPage);

        // Group the current page (0 = default sizes), keeping the DB ordering
        $groups = $isGrouped
            ? $sizes->getCollection()->groupBy(fn($s) => $s->client_id ?? 0)
            : collect([0 => $sizes->getCollection()]);

        return view('livewire.admin.catalog.size-list', compact('sizes', 'groups', 'stats', 'isGrouped'));
    }
}
