<?php

namespace App\Livewire\Admin\Customer;

use App\Livewire\Concerns\WithAlerts;
use App\Models\Category;
use App\Models\Client;
use App\Models\CustomerGroup;
use App\Models\Discount;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Discounts')]
class DiscoutList extends Component
{
    use WithPagination, WithAlerts;

    #[Url(except: '')]
    public string $search = '';

    /** '', 'live', 'scheduled', 'expired', 'inactive' */
    #[Url(except: '')]
    public string $state = '';

    /** '', 'order', 'product', 'category' */
    #[Url(except: '')]
    public string $scopeFilter = '';

    public int $perPage = 10;

    // Form state (field names match DiscountRequest)
    public bool $showForm = false;
    public ?int $editingId = null;

    /** Master admin only: which client the discount belongs to. */
    public string $client_id = '';

    public string $code = '';
    public string $name_en = '';
    public string $name_kh = '';
    public string $type = 'percent';
    public string $value = '';
    public string $scope = 'order';
    public string $customer_group_id = '';
    public string $min_order_amount = '';
    public string $max_discount_amount = '';
    /** Y-m-d, as used by <x-date-picker> */
    public string $starts_at = '';
    /** Y-m-d, as used by <x-date-picker> */
    public string $ends_at = '';
    public string $usage_limit = '';
    public bool $is_active = true;
    public array $product_ids = [];
    public array $category_ids = [];

    public string $productSearch = '';

    public ?int $confirmingDeleteId = null;

    /* ---------------------------------------------------------------
     | Tenant helpers (client user vs master admin)
     * ------------------------------------------------------------- */

    /** Master admin = a user that does not belong to a client. */
    private function isMaster(): bool
    {
        $user = auth()->user();

        if (method_exists($user, 'isMasterAdmin')) {
            return (bool) $user->isMasterAdmin();
        }

        return empty($user->client_id);
    }

    /** Client the form works on: the user's own client, or the one a master admin picked. */
    private function effectiveClientId(): ?int
    {
        if ($this->isMaster()) {
            return $this->client_id !== '' ? (int) $this->client_id : null;
        }

        return (int) auth()->user()->client_id;
    }

    /** Discounts: client users get the normal (scoped) query, master admin sees every client. */
    private function discountQuery()
    {
        return $this->isMaster() ? Discount::withoutGlobalScopes() : Discount::query();
    }

    /**
     * Query for client-owned lookups (groups, categories, products).
     * Master admin: limited to the selected client (nothing until one is picked).
     */
    private function tenant(string $model)
    {
        if (! $this->isMaster()) {
            return $model::query();
        }

        $q = $model::withoutGlobalScopes();

        return $this->client_id !== ''
            ? $q->where('client_id', (int) $this->client_id)
            : $q->whereRaw('1 = 0');
    }

    /* ---------------------------------------------------------------
     | Lookups
     * ------------------------------------------------------------- */

    #[Computed]
    public function clients()
    {
        return $this->isMaster()
            ? Client::query()->orderBy('id')->get()
            : collect();
    }

    /** id => display name, used by the list and the client picker. */
    #[Computed]
    public function clientNames(): array
    {
        return $this->clients
            ->mapWithKeys(fn($c) => [$c->id => $c->name ?? $c->name_en ?? ('#' . $c->id)])
            ->all();
    }

    #[Computed]
    public function groups()
    {
        // only active groups can be picked; the one already on this discount stays visible
        $current = $this->customer_group_id !== '' ? (int) $this->customer_group_id : null;

        return $this->tenant(CustomerGroup::class)
            ->where(fn($q) => $q->where('is_active', true)->when($current, fn($w) => $w->orWhere('id', $current)))
            ->orderBy('name_en')
            ->get(['id', 'name_en', 'is_active']);
    }

    /**
     * Active categories as a tree (Category.parent_id), grouped per top-level category:
     * [['root' => Category, 'ids' => ['1','5','6'], 'items' => [['cat' => Category, 'depth' => 0], ...]]]
     * Already-selected categories stay visible even if they were deactivated since.
     */
    #[Computed]
    public function categoryTree(): array
    {
        $selected = array_map('intval', $this->category_ids);

        $all = $this->tenant(Category::class)
            ->where(fn($q) => $q->where('is_active', true)->orWhereIn('id', $selected))
            ->orderBy('name_en')
            ->get(['id', 'parent_id', 'name_en', 'name_kh']);

        $byParent = $all->groupBy(fn($c) => $c->parent_id ?? 0);
        $known = $all->pluck('id')->all();

        // top level = no parent, or a parent that is not in the list (inactive / hidden)
        $roots = $all->filter(fn($c) => ! $c->parent_id || ! in_array($c->parent_id, $known, true));

        $walk = function ($cat, int $depth) use (&$walk, $byParent) {
            $rows = [['cat' => $cat, 'depth' => $depth]];
            foreach ($byParent->get($cat->id, collect()) as $child) {
                $rows = array_merge($rows, $walk($child, $depth + 1));
            }

            return $rows;
        };

        return $roots->map(function ($root) use ($walk) {
            $items = $walk($root, 0);

            return [
                'root' => $root,
                'items' => $items,
                'ids' => array_map(fn($r) => (string) $r['cat']->id, $items),
            ];
        })->values()->all();
    }

    /** Active products matching the name (EN/KH) or any variant SKU / barcode / name. */
    #[Computed]
    public function productResults()
    {
        $s = trim($this->productSearch);

        if (mb_strlen($s) < 2) {
            return collect();
        }

        $like = "%{$s}%";

        return $this->tenant(Product::class)
            ->with('category:id,name_en')
            ->where('is_active', true)
            ->where(fn($q) => $q
                ->where('name_en', 'ilike', $like)
                ->orWhere('name_kh', 'ilike', $like)
                ->orWhereHas('variants', fn($v) => $v
                    ->where('sku', 'ilike', $like)
                    ->orWhere('barcode', 'ilike', $like)
                    ->orWhere('name_en', 'ilike', $like)))
            ->whereNotIn('id', $this->product_ids)
            ->orderBy('name_en')
            ->limit(8)
            ->get(['id', 'category_id', 'name_en', 'name_kh', 'image_url', 'base_price']);
    }

    #[Computed]
    public function selectedProducts()
    {
        return $this->product_ids
            ? $this->tenant(Product::class)->with('category:id,name_en')->whereIn('id', $this->product_ids)
            ->orderBy('name_en')->get(['id', 'category_id', 'name_en', 'name_kh', 'image_url', 'base_price'])
            : collect();
    }

    #[Computed]
    public function editing(): ?Discount
    {
        return $this->editingId ? $this->discountQuery()->find($this->editingId) : null;
    }

    /* ---------------------------------------------------------------
     | Status (Live / Scheduled / Expired / Inactive)
     * ------------------------------------------------------------- */

    private function applyState($q, string $state)
    {
        $now = now();

        $notExpired = fn($w) => $w
            ->where(fn($x) => $x->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
            ->where(fn($x) => $x->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit'));

        $expired = fn($w) => $w
            ->where('ends_at', '<', $now)
            ->orWhere(fn($x) => $x->whereNotNull('usage_limit')->whereColumn('used_count', '>=', 'usage_limit'));

        return match ($state) {
            'inactive' => $q->where('is_active', false),
            'expired' => $q->where('is_active', true)->where($expired),
            'scheduled' => $q->where('is_active', true)->where($notExpired)->where('starts_at', '>', $now),
            'live' => $q->where('is_active', true)->where($notExpired)
                ->where(fn($x) => $x->whereNull('starts_at')->orWhere('starts_at', '<=', $now)),
            default => $q,
        };
    }

    /* ---------------------------------------------------------------
     | Validation (mirrors DiscountRequest)
     * ------------------------------------------------------------- */

    protected function rules(): array
    {
        $clientId = $this->effectiveClientId();

        return [
            'client_id' => $this->isMaster()
                ? ['required', 'integer', 'exists:clients,id']
                : ['nullable'],
            'code' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('discounts', 'code')->where('client_id', $clientId)->ignore($this->editingId)
            ],
            'name_en' => ['required', 'string', 'max:255'],
            'name_kh' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::in(['percent', 'fixed'])],
            'value' => ['required', 'numeric', 'gt:0', Rule::when($this->type === 'percent', ['max:100'])],
            'scope' => ['required', Rule::in(['order', 'product', 'category'])],
            'customer_group_id' => ['nullable', Rule::exists('customer_groups', 'id')->where('client_id', $clientId)],
            'min_order_amount' => ['nullable', 'numeric', 'min:0'],
            'max_discount_amount' => ['nullable', 'numeric', 'min:0'],
            'starts_at' => ['nullable', 'date_format:Y-m-d'],
            'ends_at' => ['nullable', 'date_format:Y-m-d', Rule::when($this->starts_at !== '', ['after_or_equal:starts_at'])],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['boolean'],
            'product_ids' => [Rule::requiredIf($this->scope === 'product'), 'array'],
            // targets must belong to the same client as the discount
            'product_ids.*' => ['uuid', Rule::exists('products', 'id')->where('client_id', $clientId)],
            'category_ids' => [Rule::requiredIf($this->scope === 'category'), 'array'],
            'category_ids.*' => ['integer', Rule::exists('categories', 'id')->where('client_id', $clientId)],
        ];
    }

    protected function messages(): array
    {
        return [
            'client_id.required' => __('Please select a client.'),
            'client_id.exists' => __('The selected client does not exist.'),
            'code.unique' => __('This discount code already exists.'),
            'name_en.required' => __('The English name is required.'),
            'value.required' => __('The discount value is required.'),
            'value.gt' => __('The discount value must be greater than 0.'),
            'value.max' => __('The percentage discount cannot exceed 100%.'),
            'customer_group_id.exists' => __('The selected customer group does not exist or does not belong to this client.'),
            'ends_at.after_or_equal' => __('The discount end date must be after or equal to the start date.'),
            'usage_limit.min' => __('The usage limit must be at least 1.'),
            'product_ids.required' => __('Please select at least one product for this discount.'),
            'category_ids.required' => __('Please select at least one category for this discount.'),
        ];
    }

    /* ---------------------------------------------------------------
     | Filters
     * ------------------------------------------------------------- */

    public function updatedSearch(): void
    {
        $this->resetPage();
    }
    public function updatedState(): void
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

    /** Master admin switched client: the old group / products / categories belong to another client. */
    public function updatedClientId(): void
    {
        $this->customer_group_id = '';
        $this->product_ids = [];
        $this->category_ids = [];
        $this->productSearch = '';
        $this->resetValidation();
    }

    /* ---------------------------------------------------------------
     | Targets (products)
     * ------------------------------------------------------------- */

    public function addProduct(string $id): void
    {
        if (! in_array($id, $this->product_ids, true)) {
            $this->product_ids[] = $id;
        }
        $this->productSearch = '';
    }

    public function removeProduct(string $id): void
    {
        $this->product_ids = array_values(array_diff($this->product_ids, [$id]));
    }

    public function clearProducts(): void
    {
        $this->product_ids = [];
    }

    /* ---------------------------------------------------------------
     | Form actions
     * ------------------------------------------------------------- */

    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $d = $this->discountQuery()->findOrFail($id);

        $fmt = fn($v) => $v ? Carbon::parse($v)->format('Y-m-d') : '';
        $num = fn($v) => $v !== null ? (string) (float) $v : '';

        $this->resetForm();
        $this->editingId = $d->id;
        $this->client_id = $this->isMaster() ? (string) $d->client_id : '';
        $this->code = (string) $d->code;
        $this->name_en = (string) $d->name_en;
        $this->name_kh = (string) $d->name_kh;
        $this->type = (string) $d->type;
        $this->value = $num($d->value);
        $this->scope = (string) $d->scope;
        $this->customer_group_id = (string) ($d->customer_group_id ?? '');
        $this->min_order_amount = $num($d->min_order_amount);
        $this->max_discount_amount = $num($d->max_discount_amount);
        $this->starts_at = $fmt($d->starts_at);
        $this->ends_at = $fmt($d->ends_at);
        $this->usage_limit = $d->usage_limit !== null ? (string) $d->usage_limit : '';
        $this->is_active = (bool) $d->is_active;
        $this->product_ids = $d->products()->pluck('products.id')->map(fn($v) => (string) $v)->all();
        $this->category_ids = $d->categories()->pluck('categories.id')->map(fn($v) => (string) $v)->all();

        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->resetForm();
    }

    public function save(): void
    {
        $v = $this->validate();

        $clientId = $this->effectiveClientId();

        $data = [
            'code' => ($v['code'] ?? '') !== '' ? $v['code'] : null,
            'name_en' => $v['name_en'],
            'name_kh' => ($v['name_kh'] ?? '') !== '' ? $v['name_kh'] : null,
            'type' => $v['type'],
            'value' => $v['value'],
            'scope' => $v['scope'],
            'customer_group_id' => ($v['customer_group_id'] ?? '') !== '' ? $v['customer_group_id'] : null,
            'min_order_amount' => ($v['min_order_amount'] ?? '') !== '' ? $v['min_order_amount'] : 0,
            'max_discount_amount' => ($v['max_discount_amount'] ?? '') !== '' ? $v['max_discount_amount'] : null,
            // whole days: from 00:00 on the start date to 23:59:59 on the end date
            'starts_at' => ($v['starts_at'] ?? '') !== '' ? Carbon::parse($v['starts_at'])->startOfDay() : null,
            'ends_at' => ($v['ends_at'] ?? '') !== '' ? Carbon::parse($v['ends_at'])->endOfDay() : null,
            'usage_limit' => ($v['usage_limit'] ?? '') !== '' ? $v['usage_limit'] : null,
            'is_active' => $v['is_active'] ?? true,
        ];

        $editing = $this->editingId;

        DB::transaction(function () use ($data, $v, $clientId) {
            if ($this->editingId) {
                // the client of an existing discount never changes
                $discount = $this->discountQuery()->findOrFail($this->editingId);
                $discount->update($data);
            } else {
                $discount = new Discount($data);
                $discount->client_id = $clientId;      // set explicitly (master admin has no client of their own)
                $discount->created_by = auth()->id();
                $discount->save();
            }

            // targets follow the scope; switching away clears the old ones (same as the API)
            $discount->products()->sync($data['scope'] === 'product' ? ($v['product_ids'] ?? []) : []);
            $discount->categories()->sync($data['scope'] === 'category' ? ($v['category_ids'] ?? []) : []);
        });

        $message = $editing ? __('Discount updated successfully.') : __('Discount created successfully.');

        $this->closeForm();
        $this->toast('success',  $message);
    }

    public function toggleStatus(int $id): void
    {
        $d = $this->discountQuery()->findOrFail($id);
        $d->update(['is_active' => ! $d->is_active]);
        $this->toast('success',  $d->is_active
            ? __('Discount activated successfully.')
            : __('Discount deactivated successfully.'));
    }

    public function confirmDelete(int $id): void
    {
        $this->discountQuery()->findOrFail($id);
        $this->confirmingDeleteId = $id;
    }

    public function delete(): void
    {
        $this->discountQuery()->findOrFail((int) $this->confirmingDeleteId)->delete(); // pivots cascade
        $this->confirmingDeleteId = null;

        $this->toast('success', __('Discount deleted successfully.'));
    }

    private function resetForm(): void
    {
        $this->reset([
            'editingId',
            'client_id',
            'code',
            'name_en',
            'name_kh',
            'type',
            'value',
            'scope',
            'customer_group_id',
            'min_order_amount',
            'max_discount_amount',
            'starts_at',
            'ends_at',
            'usage_limit',
            'is_active',
            'product_ids',
            'category_ids',
            'productSearch'
        ]);
        $this->resetValidation();
    }

    public function render()
    {
        $base = $this->discountQuery();

        $stats = [
            'total' => (clone $base)->count(),
            'live' => $this->applyState(clone $base, 'live')->count(),
            'scheduled' => $this->applyState(clone $base, 'scheduled')->count(),
            'expired' => $this->applyState(clone $base, 'expired')->count(),
            'inactive' => $this->applyState(clone $base, 'inactive')->count(),
        ];

        $discounts = $this->applyState(
            (clone $base)
                ->with('group:id,name_en')
                ->withCount(['products', 'categories'])
                ->when(in_array($this->scopeFilter, ['order', 'product', 'category'], true), fn($q) => $q->where('scope', $this->scopeFilter))
                ->when(trim($this->search) !== '', function ($q) {
                    $s = '%' . trim($this->search) . '%';
                    $q->where(fn($w) => $w->where('code', 'ilike', $s)->orWhere('name_en', 'ilike', $s)->orWhere('name_kh', 'ilike', $s));
                }),
            $this->state,
        )
            ->latest()
            ->paginate($this->perPage);

        return view('livewire.admin.customer.discout-list', [
            'discounts' => $discounts,
            'stats' => $stats,
            'isMaster' => $this->isMaster(),
            'clientNames' => $this->clientNames,
        ]);
    }
}
