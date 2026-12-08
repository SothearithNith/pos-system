<?php

namespace App\Livewire\Admin\Catalog;

use App\Models\Category;
use App\Models\Client;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Category')]
class CategoryList extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = ''; // '', '1', '0'

    #[Url(except: '')]
    public string $clientFilter = '';

    /** '' = all, 'main' = top-level only, 'sub' = sub-categories only */
    #[Url(except: '')]
    public string $level = '';

    /** 'table' = flat paginated table, 'list' = tree (main category with sub-categories indented) */
    #[Url(except: 'table')]
    public string $view = 'table';

    public int $perPage = 10;

    // Form state (field names match CategoryRequest)
    public bool $showForm = false;
    public ?int $editingId = null;

    public string $client_id = '';
    public string $parent_id = '';
    public string $name_en = '';
    public string $name_kh = '';
    public bool $is_active = true;

    public ?int $confirmingDeleteId = null;

    /* ---------------------------------------------------------------
     | Scope: users bound to a client only see/manage that client's
     | categories. Users without a client (platform) see everything.
     * ------------------------------------------------------------- */

    #[Computed]
    public function scopedClientId(): ?int
    {
        return auth()->user()->client_id ?: null;
    }

    private function baseQuery()
    {
        return Category::query()
            ->when($this->scopedClientId, fn($q, $id) => $q->where('client_id', $id));
    }

    private function findAuthorized(int $id): Category
    {
        $category = Category::findOrFail($id);

        if ($this->scopedClientId && $category->client_id !== $this->scopedClientId) {
            abort(403, 'You can only access your own categories.');
        }

        return $category;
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
            : Client::query()->whereIn('id', Category::query()->select('client_id'))->orderBy('name_en')->get(['id', 'name_en']);
    }

    /**
     * Parent choices for the form: categories of the chosen client, shown as a
     * path ("Drinks › Coffee"). When editing, the category itself and all of its
     * descendants are left out so a category can never be moved under itself.
     */
    #[Computed]
    public function parentOptions()
    {
        if ($this->client_id === '') {
            return collect();
        }

        $all = Category::query()
            ->where('client_id', (int) $this->client_id)
            ->get(['id', 'parent_id', 'name_en']);

        $byId = $all->keyBy('id');
        $exclude = $this->editingId
            ? array_merge([$this->editingId], $this->descendantIds($all, $this->editingId))
            : [];

        return $all
            ->reject(fn($c) => in_array($c->id, $exclude, true))
            ->map(function ($c) use ($byId) {
                $path = [$c->name_en];
                $cur = $c;
                $guard = 0;

                while ($cur->parent_id && isset($byId[$cur->parent_id]) && $guard++ < 50) {
                    $cur = $byId[$cur->parent_id];
                    array_unshift($path, $cur->name_en);
                }

                return ['id' => $c->id, 'label' => implode(' › ', $path)];
            })
            ->sortBy('label', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    /** All descendant ids of $id, given a collection with id + parent_id. */
    private function descendantIds(Collection $all, int $id): array
    {
        $children = $all->groupBy('parent_id');
        $found = [];
        $queue = [$id];

        while ($queue) {
            $current = array_shift($queue);

            foreach ($children[$current] ?? [] as $child) {
                if (! in_array($child->id, $found, true)) {
                    $found[] = $child->id;
                    $queue[] = $child->id;
                }
            }
        }

        return $found;
    }

    /* ---------------------------------------------------------------
     | Validation (mirrors CategoryRequest)
     * ------------------------------------------------------------- */

    protected function rules(): array
    {
        $clientId = (int) $this->client_id;
        $parentId = $this->parent_id !== '' ? (int) $this->parent_id : null;

        return [
            'client_id' => ['required', 'integer', Rule::exists('clients', 'id')],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('client_id', $clientId),
                function (string $attribute, mixed $value, \Closure $fail) use ($clientId) {
                    if (! $this->editingId || ! $value) {
                        return;
                    }

                    $all = Category::where('client_id', $clientId)->get(['id', 'parent_id']);

                    if ((int) $value === $this->editingId) {
                        $fail(__('A category cannot be its own parent.'));
                    } elseif (in_array((int) $value, $this->descendantIds($all, $this->editingId), true)) {
                        $fail(__('A category cannot be moved under its own child.'));
                    }
                },
            ],
            'name_en' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories', 'name_en')
                    ->where('client_id', $clientId)
                    ->where(fn($q) => $parentId ? $q->where('parent_id', $parentId) : $q->whereNull('parent_id'))
                    ->ignore($this->editingId),
            ],
            'name_kh' => ['nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    protected function messages(): array
    {
        return [
            'client_id.required' => __('Please select a client.'),
            'parent_id.exists' => __('The selected parent category does not exist or belongs to another client.'),
            'name_en.required' => __('The English category name is required.'),
            'name_en.unique' => __('This category name already exists under the selected parent.'),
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
    public function updatedClientFilter(): void
    {
        $this->resetPage();
    }
    public function updatedLevel(): void
    {
        $this->resetPage();
    }
    public function updatedPerPage(): void
    {
        $this->resetPage();
    }
    public function updatedView(): void
    {
        $this->view = $this->view === 'list' ? 'list' : 'table';
        $this->resetPage();
    }

    /** Parents belong to one client, so changing client clears the parent. */
    public function updatedClientId(): void
    {
        $this->parent_id = '';
    }

    /* ---------------------------------------------------------------
     | Form actions
     * ------------------------------------------------------------- */

    public function create(): void
    {
        $this->resetForm();
        $this->client_id = (string) ($this->scopedClientId ?? $this->clientFilter);
        $this->showForm = true;
    }

    /** "Add sub-category" shortcut from a row. */
    public function createChild(int $parentId): void
    {
        $parent = $this->findAuthorized($parentId);

        $this->resetForm();
        $this->client_id = (string) $parent->client_id;
        $this->parent_id = (string) $parent->id;
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $category = $this->findAuthorized($id);

        $this->resetForm();
        $this->editingId = $category->id;
        $this->client_id = (string) $category->client_id;
        $this->parent_id = (string) ($category->parent_id ?? '');
        $this->name_en = (string) $category->name_en;
        $this->name_kh = (string) $category->name_kh;
        $this->is_active = (bool) $category->is_active;
        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function save(): void
    {
        $existing = $this->editingId ? $this->findAuthorized($this->editingId) : null;

        // The owner never changes after creation; client users stay inside their own client.
        if ($existing) {
            $this->client_id = (string) $existing->client_id;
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
        $data['client_id'] = (int) $data['client_id'];
        $data['parent_id'] = $data['parent_id'] !== null ? (int) $data['parent_id'] : null;

        if ($existing) {
            unset($data['client_id']);
            $existing->update($data);
            $message = __('Category updated successfully.');
        } else {
            Category::create($data);
            $message = __('Category created successfully.');
        }

        $this->closeForm();
        $this->dispatch('notify', type: 'success', message: $message);
    }

    public function toggleStatus(int $id): void
    {
        $category = $this->findAuthorized($id);
        $category->update(['is_active' => ! $category->is_active]);

        $this->dispatch('notify', type: 'success', message: $category->is_active
            ? __('Category activated successfully.')
            : __('Category deactivated successfully.'));
    }

    public function confirmDelete(int $id): void
    {
        $this->findAuthorized($id);
        $this->confirmingDeleteId = $id;
    }

    public function delete(): void
    {
        $category = $this->findAuthorized((int) $this->confirmingDeleteId);

        if ($category->children()->exists()) {
            $this->confirmingDeleteId = null;
            $this->dispatch('notify', type: 'error', message: __('This category has sub-categories. Move or delete them first.'));
            return;
        }

        try {
            $category->delete();
        } catch (QueryException) {
            $this->confirmingDeleteId = null;
            $this->dispatch('notify', type: 'error', message: __('This category is still in use and cannot be deleted.'));
            return;
        }

        $this->confirmingDeleteId = null;
        $this->dispatch('notify', type: 'success', message: __('Category deleted successfully.'));
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'client_id', 'parent_id', 'name_en', 'name_kh', 'is_active']);
        $this->resetValidation();
    }

    /* ---------------------------------------------------------------
     | Rendering
     * ------------------------------------------------------------- */

    public function render()
    {
        $base = $this->baseQuery();

        $stats = [
            'total' => (clone $base)->count(),
            'active' => (clone $base)->where('is_active', true)->count(),
            'inactive' => (clone $base)->where('is_active', false)->count(),
            'clients' => (clone $base)->distinct()->count('client_id'),
        ];

        // Platform users always see categories grouped under their client.
        $isGrouped = ! $this->scopedClientId;
        $mode = $this->view === 'list' ? 'list' : 'table';

        $filtered = fn() => (clone $base)
            ->when($isGrouped && $this->clientFilter !== '', fn($q) => $q->where('client_id', (int) $this->clientFilter))
            ->when($this->level === 'main', fn($q) => $q->whereNull('parent_id'))
            ->when($this->level === 'sub', fn($q) => $q->whereNotNull('parent_id'))
            ->when($this->status !== '', fn($q) => $q->where('is_active', $this->status === '1'))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%' . trim($this->search) . '%';
                $q->where(function ($q) use ($term) {
                    $q->where('name_en', 'ilike', $term)
                        ->orWhere('name_kh', 'ilike', $term)
                        ->orWhereHas('client', fn($c) => $c->where('name_en', 'ilike', $term)->orWhere('name_kh', 'ilike', $term));
                });
            });

        $orderByClient = fn($q) => $q
            ->orderBy(Client::select('name_en')->whereColumn('clients.id', 'categories.client_id'))
            ->orderBy('name_en');

        $clientCols = 'client:id,name_en,name_kh,logo,is_active';

        if ($mode === 'table') {
            $categories = $filtered()
                ->with([$clientCols, 'parent:id,name_en'])
                ->withCount('children')
                ->when($isGrouped, $orderByClient, fn($q) => $q->orderBy('name_en'))
                ->paginate($this->perPage);

            $groups = $isGrouped
                ? $categories->getCollection()->groupBy('client_id')
                : collect([0 => $categories->getCollection()]);

            return view('livewire.admin.catalog.category-list', compact('categories', 'groups', 'stats', 'isGrouped', 'mode'));
        }

        /* ---- Tree mode: paginate main categories, show their whole subtree ---- */

        // Light map of every category in scope (id, parent, client) to walk the tree.
        $all = (clone $base)
            ->when($isGrouped && $this->clientFilter !== '', fn($q) => $q->where('client_id', (int) $this->clientFilter))
            ->get(['id', 'parent_id', 'client_id'])
            ->keyBy('id');

        $rootOf = function (int $id) use ($all) {
            $guard = 0;

            while (isset($all[$id]) && $all[$id]->parent_id && isset($all[$all[$id]->parent_id]) && $guard++ < 50) {
                $id = $all[$id]->parent_id;
            }

            return $id;
        };

        // Every match (a sub-category too) pulls in the main category it lives under.
        $rootIds = $filtered()->pluck('id')->map(fn($id) => $rootOf($id))->unique()->values();

        $categories = Category::query()
            ->whereIn('id', $rootIds)
            ->with($clientCols)
            ->when($isGrouped, $orderByClient, fn($q) => $q->orderBy('name_en'))
            ->paginate($this->perPage);

        // Collect the ids of every node under the roots of this page.
        $childMap = $all->groupBy('parent_id');
        $ids = [];
        $queue = $categories->getCollection()->pluck('id')->all();

        while ($queue) {
            $id = array_shift($queue);
            $ids[] = $id;

            foreach ($childMap[$id] ?? [] as $child) {
                $queue[] = $child->id;
            }
        }

        $full = Category::query()
            ->whereIn('id', $ids)
            ->with($clientCols)
            ->withCount('children')
            ->get();

        $byId = $full->keyBy('id');
        $fullChildren = $full->groupBy('parent_id')
            ->map(fn($g) => $g->sortBy('name_en', SORT_NATURAL | SORT_FLAG_CASE)->values());

        // Flatten depth-first into [category, depth] rows.
        $rows = collect();
        $walk = function ($category, int $depth) use (&$walk, &$rows, $fullChildren) {
            $rows->push(['category' => $category, 'depth' => $depth]);

            foreach ($fullChildren[$category->id] ?? [] as $child) {
                $walk($child, $depth + 1);
            }
        };

        foreach ($categories->getCollection() as $root) {
            if (isset($byId[$root->id])) {
                $walk($byId[$root->id], 0);
            }
        }

        $groups = $isGrouped
            ? $rows->groupBy(fn($r) => $r['category']->client_id)
            : collect([0 => $rows]);

        return view('livewire.admin.catalog.category-list', compact('categories', 'groups', 'stats', 'isGrouped', 'mode'));
    }
}
