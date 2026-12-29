<?php

namespace App\Livewire\Admin\Catalog\Taxes;

use App\Livewire\Concerns\WithAlerts;
use App\Models\Client;
use App\Models\Tax;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Tax')]
class TaxList extends Component
{
    use AuthorizesRequests, WithPagination, WithAlerts;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $scopeFilter = '';

    public int $perPage = 10;

    public TaxForm $form;
    public bool $showForm = false;
    public ?int $confirmingDeleteId = null;

    #[Computed]
    public function scopedClientId(): ?int
    {
        return auth()->user()->client_id ?: null;
    }

    /** Own taxes plus shared ones. Platform users see everything. */
    private function visibleQuery()
    {
        return Tax::query()->when(
            $this->scopedClientId,
            fn($q, $id) => $q->where(fn($w) => $w->where('client_id', $id)->orWhereNull('client_id'))
        );
    }

    private function findManageable(int $id): Tax
    {
        $tax = Tax::findOrFail($id);

        if ($this->scopedClientId && (int) $tax->client_id !== $this->scopedClientId) {
            abort(403, 'You can only manage your own taxes.');
        }

        return $tax;
    }

    #[Computed]
    public function clientOptions()
    {
        if ($this->scopedClientId) {
            return collect();
        }

        return Client::query()
            ->where(fn($q) => $q->where('is_active', true)
                ->when($this->form->client_id !== '', fn($q) => $q->orWhere('id', (int) $this->form->client_id)))
            ->orderBy('name_en')
            ->get(['id', 'name_en', 'name_kh']);
    }

    #[Computed]
    public function filterClients()
    {
        return $this->scopedClientId
            ? collect()
            : Client::query()->whereIn('id', Tax::query()->whereNotNull('client_id')->select('client_id'))
            ->orderBy('name_en')->get(['id', 'name_en']);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status', 'scopeFilter', 'perPage'])) {
            $this->resetPage();
        }
    }

    public function create(): void
    {
        $this->authorize('taxes.create');
        $this->resetForm();

        $this->form->client_id = $this->scopedClientId
            ? (string) $this->scopedClientId
            : (ctype_digit($this->scopeFilter) ? $this->scopeFilter : '');

        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorize('taxes.edit');
        $tax = $this->findManageable($id);

        $this->resetForm();
        $this->form->setTax($tax);
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function save(): void
    {
        $isEdit = (bool) $this->form->tax;
        $this->authorize($isEdit ? 'taxes.edit' : 'taxes.create');

        if ($isEdit) {
            $this->findManageable($this->form->tax->id);
        }

        $this->form->save($this->scopedClientId);
        $this->closeForm();

        $this->toast('success', $isEdit ? __('Tax updated successfully.') : __('Tax created successfully.'));
    }

    public function setDefault(int $id): void
    {
        $this->authorize('taxes.edit');
        $tax = $this->findManageable($id);

        DB::transaction(function () use ($tax) {
            $tax->update(['is_default' => true, 'is_active' => true]);
            TaxForm::clearOtherDefaults($tax);
        });

        $this->toast('success', __('Default tax updated.'));
    }

    public function toggleStatus(int $id): void
    {
        $this->authorize('taxes.edit');
        $tax = $this->findManageable($id);
        $active = ! $tax->is_active;

        // An inactive tax cannot stay the default.
        $tax->update(['is_active' => $active, 'is_default' => $active && $tax->is_default]);

        $this->toast('success', $active
            ? __('Tax activated successfully.')
            : __('Tax deactivated successfully.'));
    }

    public function confirmDelete(int $id): void
    {
        $this->authorize('taxes.delete');
        $this->findManageable($id);
        $this->confirmingDeleteId = $id;
    }

    public function delete(): void
    {
        $this->authorize('taxes.delete');
        $tax = $this->findManageable((int) $this->confirmingDeleteId);
        $this->confirmingDeleteId = null;

        try {
            $tax->delete();
        } catch (QueryException) {
            $this->toast('error', __('This tax is still in use and cannot be deleted.'));
            return;
        }

        $this->toast('success', __('Tax deleted successfully.'));
    }

    private function resetForm(): void
    {
        $this->form->reset();
        $this->resetValidation();
    }

    public function render()
    {
        $base = $this->visibleQuery();

        $stats = [
            'total' => (clone $base)->count(),
            'active' => (clone $base)->where('is_active', true)->count(),
            'inactive' => (clone $base)->where('is_active', false)->count(),
            'shared' => (clone $base)->whereNull('client_id')->count(),
        ];

        $isGrouped = ! $this->scopedClientId;

        $taxes = (clone $base)
            ->with('client:id,name_en,name_kh,logo,is_active')
            ->when($this->scopeFilter === 'shared', fn($q) => $q->whereNull('client_id'))
            ->when($this->scopeFilter === 'mine' && $this->scopedClientId, fn($q) => $q->where('client_id', $this->scopedClientId))
            ->when($isGrouped && ctype_digit($this->scopeFilter), fn($q) => $q->where('client_id', (int) $this->scopeFilter))
            ->when($this->status !== '', fn($q) => $q->where('is_active', $this->status === '1'))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->where(fn($q) => $q
                    ->where('name_en', 'ilike', $term)
                    ->orWhere('name_kh', 'ilike', $term)
                    ->orWhere('code', 'ilike', $term));
            })
            ->orderByRaw('client_id is not null')
            ->when($isGrouped, fn($q) => $q
                ->orderBy(Client::select('name_en')->whereColumn('clients.id', 'taxes.client_id')))
            ->orderByDesc('is_default')
            ->orderBy('name_en')
            ->paginate($this->perPage);

        $groups = $isGrouped
            ? $taxes->getCollection()->groupBy(fn($t) => $t->client_id ?? 0)
            : collect([0 => $taxes->getCollection()]);

        return view('livewire.admin.catalog.taxes.tax-list', compact('taxes', 'groups', 'stats', 'isGrouped'));
    }
}
