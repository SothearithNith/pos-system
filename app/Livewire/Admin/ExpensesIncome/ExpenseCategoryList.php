<?php

namespace App\Livewire\Admin\ExpensesIncome;

use App\Livewire\Concerns\WithAlerts;
use App\Models\Client;
use App\Models\ExpenseCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Expense Categories')]
class ExpenseCategoryList extends Component
{
    use WithAlerts;
    use WithPagination;

    public string $search = '';

    public string $status = ''; // '', 'active', 'inactive'

    public ?string $clientFilter = ''; // platform admin only

    public ?string $formClientId = ''; // platform admin only

    public bool $showForm = false;

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public ?int $deletingId = null;

    public string $name_en = '';

    public string $name_kh = '';

    public string $description = '';

    public bool $is_active = true;

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status', 'clientFilter'])) {
            $this->resetPage();
        }
    }

    private function clientId(): ?int
    {
        return auth()->user()->client_id;
    }

    /** Shop users get their own rows plus shared ones. Platform admin gets all. */
    private function query(): Builder
    {
        return ExpenseCategory::query()
            ->when($this->clientId(), fn ($q, $id) => $q->where(
                fn ($w) => $w->where('client_id', $id)->orWhereNull('client_id')
            ));
    }

    /** The list and the count tiles, narrowed by the admin's client filter. */
    private function filtered(): Builder
    {
        return $this->query()->when(
            ! $this->clientId() && $this->clientFilter,
            fn ($q) => $q->where('client_id', (int) $this->clientFilter)
        );
    }

    private function findOwn(int $id): ExpenseCategory
    {
        // Used by edit, toggle and delete: shop users cannot change shared rows.
        return ExpenseCategory::query()
            ->when($this->clientId(), fn ($q, $clientId) => $q->where('client_id', $clientId))
            ->findOrFail($id);
    }

    public function create(): void
    {
        $this->resetForm();
        $this->formClientId = $this->clientFilter; // preselect the filtered client
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $category = $this->findOwn($id);

        $this->resetForm();
        $this->editingId = $category->id;
        $this->name_en = $category->name_en;
        $this->name_kh = $category->name_kh ?? '';
        $this->description = $category->description ?? '';
        $this->is_active = $category->is_active;
        $this->showForm = true;
    }

    public function save(): void
    {
        // A shop user always saves to their own shop. An edit never changes the owner.
        $clientId = $this->editingId
            ? $this->findOwn($this->editingId)->client_id
            : ($this->clientId() ?? ($this->formClientId ? (int) $this->formClientId : null));

        if (! $this->editingId && ! $this->clientId()) {
            $this->validate(
                ['formClientId' => ['nullable', 'exists:clients,id']],
                attributes: ['formClientId' => __('Client')]
            );
        }

        $data = $this->validate([
            'name_en' => [
                'required', 'string', 'max:255',
                Rule::unique('expense_categories', 'name_en')
                    ->where(fn ($q) => $q->where(fn ($w) => $clientId
                        ? $w->where('client_id', $clientId)->orWhereNull('client_id')
                        : $w->whereNull('client_id')))
                    ->whereNull('deleted_at')
                    ->ignore($this->editingId),
            ],
            'name_kh' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ]);

        $data['name_kh'] = $data['name_kh'] ?: null;
        $data['description'] = $data['description'] ?: null;

        if ($this->editingId) {
            $this->findOwn($this->editingId)->update($data);
        } else {
            ExpenseCategory::create($data + [
                'client_id' => $clientId,
                'slug' => $this->uniqueSlug($data['name_en']),
            ]);
        }

        $this->alert('success', __('Success'), $this->editingId ? __('Category updated.') : __('Category created.'));
        $this->closeModal();
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;

        for ($i = 2; ExpenseCategory::withTrashed()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    public function toggle(int $id): void
    {
        $category = $this->findOwn($id);
        $category->update(['is_active' => ! $category->is_active]);

        $this->alert('success', __('Success'), __('Status updated.'));
    }

    public function askDelete(int $id): void
    {
        $this->deletingId = $this->findOwn($id)->id;
    }

    public function delete(): void
    {
        if (! $this->deletingId) {
            return;
        }

        $this->findOwn($this->deletingId)->delete();

        $this->alert('success', __('Success'), __('Category deleted.'));
        $this->closeModal();
    }

    public function closeModal(): void
    {
        $this->showForm = false;
        $this->deletingId = null;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset('editingId', 'name_en', 'name_kh', 'description', 'is_active', 'formClientId');
        $this->resetValidation();
    }

    public function render()
    {
        $counts = $this->filtered()
            ->selectRaw('is_active, count(*) as total')
            ->groupBy('is_active')
            ->pluck('total', 'is_active');

        $categories = $this->filtered()
            ->with('client')
            ->when(trim($this->search), fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('name_en', 'like', "%{$s}%")
                ->orWhere('name_kh', 'like', "%{$s}%")
                ->orWhere('description', 'like', "%{$s}%")))
            ->when($this->status, fn ($q, $s) => $q->where('is_active', $s === 'active'))
            ->latest('id')
            ->paginate(10);

        return view('livewire.admin.expenses-income.expense-category-list', [
            'categories' => $categories,
            'activeCount' => (int) ($counts[1] ?? 0),
            'inactiveCount' => (int) ($counts[0] ?? 0),
            'isAdmin' => ! $this->clientId(),
            'clients' => $this->clientId() ? [] : Client::orderBy('name_en')
                ->get(['id', 'name_en'])
                ->map(fn ($c) => ['id' => $c->id, 'name_en' => $c->name_en])
                ->all(),
        ]);
    }
}
