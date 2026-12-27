<?php

namespace App\Livewire\Admin\Purchase;

use App\Exceptions\StockException;
use App\Models\Purchase;
use App\Services\ImageUploadService;
use App\Services\PurchaseService;
use App\Services\PurchaseTelegramMessage;
use App\Support\Rules;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Purchase Orders')]
class PurchaseList extends Component
{
    use WithPagination;

    // ---- Filters ----
    public string $search = '';
    public string $variantSearch = '';
    public string $status = '';
    public string $paymentStatus = '';
    public int $perPage = 10;
    public ?string $from = '';
    public ?string $to = '';

    // ---- Which modal is open: view | receive | pay ----
    #[Locked]
    public ?string $modal = null;
    #[Locked]
    public ?int $purchaseId = null;

    // ---- Receive ----
    public array $receiveQty = [];

    // ---- Payment ----
    public array $payment = [];

    // Add near the top properties:
    public string $receiveItemSearch = '';

    // Add helper method:
    public function filteredReceiveItems()
    {
        $items = $this->current?->items ?? collect();
        $term = mb_strtolower(trim($this->receiveItemSearch));

        if ($term === '') {
            return $items;
        }

        return $items->filter(function ($item) use ($term) {
            $v = $item->variant;
            $p = $v?->product;

            $haystack = implode(' ', array_filter([
                $item->sku ?? null,
                $item->product_name_en ?? null,
                $item->product_name_kh ?? null,
                $item->variant_name_en ?? null,
                $item->variant_name_kh ?? null,
                $v?->sku ?? null,
                $v?->code ?? null,
                $v?->barcode ?? null,
                $v?->name_en ?? null,
                $v?->name_kh ?? null,
                $v?->name ?? null,
                $p?->name_en ?? null,
                $p?->name_kh ?? null,
            ]));

            return str_contains(mb_strtolower($haystack), $term);
        });
    }

    /** null = platform user (view only, a purchase must belong to a client) */
    #[Computed]
    public function clientId(): ?int
    {
        $id = auth()->user()?->client_id;

        return $id ? (int) $id : null;
    }

    #[Computed]
    public function allowedLocationIds(): array
    {
        return Auth::user()->locations->pluck('id')->toArray();
    }

    private function scoped()
    {
        // master admin (no client) sees every client's purchases, so client-scoping global scopes are skipped
        if (! $this->clientId) {
            return Purchase::withoutGlobalScopes();
        }

        return Purchase::query()
            ->where('client_id', $this->clientId)
            ->whereIn('location_id', $this->allowedLocationIds);
    }

    public function mount(): void
    {
        $this->today();
    }

    public function today(): void
    {
        $this->from = $this->to = now()->toDateString();
        $this->resetPage();
    }

    /** Scoped purchases inside the chosen date range (list, tabs and tiles) */
    private function dated()
    {
        return $this->scoped()
            ->when($this->from, fn($q) => $q->whereDate('created_at', '>=', $this->from))
            ->when($this->to, fn($q) => $q->whereDate('created_at', '<=', $this->to));
    }

    public function clearDates(): void
    {
        $this->reset(['from', 'to']);
        $this->resetPage();
    }

    private function find(?int $id): Purchase
    {
        return $this->scoped()->findOrFail($id);
    }

    /** For every action that changes data */
    private function findOwn(?int $id): Purchase
    {
        abort_unless($this->clientId, 403);

        return $this->find($id);
    }

    /* ---------------------------------------------------------------- */
    /*  Lookups                                                          */
    /* ---------------------------------------------------------------- */

    #[Computed]
    public function paymentMethods()
    {
        $model = (new Purchase)->payments()->getRelated()->paymentMethod()->getRelated();

        return $model->newQuery()
            ->when(
                Schema::hasColumn($model->getTable(), 'client_id'),
                fn($q) => $q->where(fn($w) => $w->where('client_id', $this->clientId)->orWhereNull('client_id'))
            )
            ->orderBy('name_en')->get();
    }

    public function variantLabel($variant): string
    {
        if (! $variant) {
            return '—';
        }

        $name = array_filter([
            $variant->product?->name_en,
            $variant->name_en ?? $variant->name,
        ]);
        $code = $variant->sku ?? $variant->code ?? $variant->barcode;

        return trim(implode(' - ', $name) . ($code ? " ({$code})" : '')) ?: (string) $variant->getKey();
    }

    public function variantImage($variant): ?string
    {
        $resolve = function (?string $filePath, ?string $externalLink = null): ?string {
            if ($filePath) {
                return Str::startsWith($filePath, ['http://', 'https://'])
                    ? $filePath
                    : app(ImageUploadService::class)->url($filePath);
            }

            return $externalLink ?: null;
        };

        return $resolve($variant?->image_url, $variant?->image_link)
            ?: $resolve($variant?->product?->image_url, $variant?->product?->image_link);
    }

    public function invoiceUrl(?Purchase $p): ?string
    {
        return $p?->invoice_file ? app(ImageUploadService::class)->url($p->invoice_file) : null;
    }

    #[Computed]
    public function current(): ?Purchase
    {
        return $this->purchaseId
            ? $this->find($this->purchaseId)->load(['supplier', 'location', 'items.variant.product', 'payments.paymentMethod'])
            : null;
    }

    /* ---------------------------------------------------------------- */
    /*  Actions                                                          */
    /* ---------------------------------------------------------------- */

    public function updated($property): void
    {
        if (in_array($property, ['search', 'variantSearch', 'status', 'paymentStatus', 'perPage', 'from', 'to'])) {
            $this->resetPage();
        }
    }

    public function view(int $id): void
    {
        $this->closeModal();
        $this->purchaseId = $this->find($id)->id;
        $this->modal = 'view';
    }

    public function order(int $id, PurchaseService $service): void
    {
        $p = $this->findOwn($id);

        if ($this->attempt(fn() => $service->order($p), __('Purchase ordered.'))) {
            PurchaseTelegramMessage::send($p, 'ordered');
        }
    }

    public function cancel(int $id, PurchaseService $service): void
    {
        $p = $this->findOwn($id);

        if ($this->attempt(fn() => $service->cancel($p), __('Purchase cancelled.'))) {
            PurchaseTelegramMessage::send($p, 'cancelled');
        }
    }

    public function delete(int $id, ImageUploadService $uploads): void
    {
        $p = $this->findOwn($id);

        if (! in_array($p->status, ['draft', 'cancelled'])) {
            $this->toast(__('Only draft or cancelled purchases can be deleted.'), 'error');

            return;
        }

        $invoiceFile = $p->invoice_file;
        $p->load(['supplier', 'location']); // read these while the purchase still exists
        $p->delete();

        if ($invoiceFile) {
            $uploads->delete($invoiceFile);
        }

        PurchaseTelegramMessage::send($p, 'deleted');

        $this->closeModal();
        $this->toast(__('Purchase deleted successfully.'));
    }

    public function openReceive(int $id): void
    {
        $p = $this->findOwn($id)->load('items');

        $this->closeModal();
        $this->purchaseId = $p->id;
        $this->receiveItemSearch = '';
        $this->receiveQty = $p->items->mapWithKeys(fn($i) => [$i->id => 0])->all();
        $this->modal = 'receive';
    }

    public function fillRemainingForMatching(): void
    {
        foreach ($this->filteredReceiveItems() as $item) {
            $left = max(0, (int) $item->quantity - (int) $item->received_qty);
            $this->receiveQty[$item->id] = $left;
        }
    }
    public function clearReceiveQuantities(): void
    {
        foreach (array_keys($this->receiveQty) as $itemId) {
            $this->receiveQty[$itemId] = 0;
        }
    }
    public function receive(PurchaseService $service): void
    {
        $p = $this->findOwn($this->purchaseId);
        $this->validate(['receiveQty.*' => ['required', 'integer', 'min:0']]);

        // If searching variants, only receive from the matching variants unless user clears search
        $allowedIds = trim($this->receiveItemSearch) !== ''
            ? $this->filteredReceiveItems()->pluck('id')->flip()
            : null;

        $lines = collect($this->receiveQty)
            ->filter(fn($qty, $itemId) => $allowedIds === null || $allowedIds->has((int) $itemId))
            ->map(fn($qty, $itemId) => ['item_id' => (int) $itemId, 'quantity' => (int) $qty])
            ->filter(fn($l) => $l['quantity'] > 0)
            ->values()->all();

        if ($this->attempt(fn() => $service->receive($p, $lines, auth()->id()), __('Stock received.'))) {
            PurchaseTelegramMessage::send($p, 'received', ['received' => $lines]);
            $this->closeModal();
        }
    }

    public function openPay(int $id): void
    {
        $p = $this->findOwn($id);

        $this->closeModal();
        $this->purchaseId = $p->id;
        $this->payment = [
            'payment_method_id' => '',
            'amount' => round((float) $p->total - (float) $p->paid_amount, 2),
            'currency' => $p->currency,
            'exchange_rate' => '',
            'reference_no' => '',
            'paid_at' => now()->toDateString(),
        ];
        $this->modal = 'pay';
    }

    public function pay(PurchaseService $service): void
    {
        $p = $this->findOwn($this->purchaseId);

        $data = $this->validate([
            'payment.payment_method_id' => ['required', Rules::paymentMethod($this->clientId)],
            'payment.amount' => ['required', 'numeric', 'gt:0'],
            'payment.currency' => ['required', 'string', 'size:3'],
            'payment.exchange_rate' => ['nullable', 'numeric', 'gt:0'],
            'payment.reference_no' => ['nullable', 'string', 'max:255'],
            'payment.paid_at' => ['nullable', 'date'],
        ])['payment'];

        $data['currency'] = strtoupper($data['currency']);

        if ($this->attempt(fn() => $service->pay($p, $data, auth()->id()), __('Payment added.'))) {
            PurchaseTelegramMessage::send($p, 'paid', ['payment' => $data]);
            $this->closeModal();
        }
    }

    public function closeModal(): void
    {
        $this->receiveItemSearch = '';
        $this->reset(['modal', 'purchaseId', 'receiveQty', 'payment', 'receiveItemSearch']);

        $this->resetValidation();
        unset($this->current);
    }

    private function attempt(callable $action, string $success): bool
    {
        try {
            $action();
        } catch (StockException $e) {
            $this->toast($e->getMessage(), 'error');

            return false;
        }

        unset($this->current);
        $this->toast($success);

        return true;
    }

    /** Styled toast (resources/js/alerts.js). $type: success | error | warning | info */
    private function toast(string $message, string $type = 'success'): void
    {
        $this->dispatch('swal:toast', type: $type, message: $message);
    }

    public function render()
    {
        $like = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $term = trim($this->search);
        $variantTerm = trim($this->variantSearch);
        $purchases = $this->dated()
            ->with(['supplier', 'location', 'items.variant.product'])->withCount('items')
            ->withSum('items as ordered_qty', 'quantity')
            ->withSum('items as received_total', 'received_qty')
            ->when($this->status !== '', fn($q) => $q->where('status', $this->status))
            ->when($this->paymentStatus !== '', fn($q) => $q->where('payment_status', $this->paymentStatus))
            ->when($term !== '', fn($q) => $q->where(fn($w) => $w
                ->where('purchase_no', $like, "%{$term}%")
                ->orWhere('supplier_invoice_no', $like, "%{$term}%")
                ->orWhereHas('supplier', fn($s) => $s->where('name_en', $like, "%{$term}%"))))
            ->when($variantTerm !== '', function ($q) use ($like, $variantTerm) {
                $pattern = "%{$variantTerm}%";

                $q->whereHas('items', function ($itemQuery) use ($like, $pattern) {
                    $itemQuery->where(function ($sub) use ($like, $pattern) {
                        $sub->where('sku', $like, $pattern)
                            ->orWhere('product_name_en', $like, $pattern)
                            ->orWhere('product_name_kh', $like, $pattern)
                            ->orWhere('variant_name_en', $like, $pattern)
                            ->orWhere('variant_name_kh', $like, $pattern)
                            ->orWhereHas('variant', function ($v) use ($like, $pattern) {
                                $v->where('sku', $like, $pattern)
                                    ->orWhere('barcode', $like, $pattern)
                                    ->orWhere('name_en', $like, $pattern)
                                    ->orWhere('name_kh', $like, $pattern)
                                    ->orWhereHas('product', function ($p) use ($like, $pattern) {
                                        $p->where('name_en', $like, $pattern)
                                            ->orWhere('name_kh', $like, $pattern);
                                    });
                            });
                    });
                });
            })
            ->latest()
            ->paginate($this->perPage);

        $counts = $this->dated()->selectRaw('status, count(*) as total')
            ->groupBy('status')->pluck('total', 'status');

        // unpaid amount converted to the base currency, so mixed currencies add up
        $due = (float) $this->dated()
            ->whereIn('status', ['ordered', 'partial', 'received'])
            ->sum(DB::raw('(total - paid_amount) * exchange_rate'));

        return view('livewire.admin.purchase.purchase-list', [
            'purchases' => $purchases,
            'counts' => $counts,
            'due' => $due,
            'clientNames' => $this->clientId ? collect() : \App\Models\Client::whereIn('id', $purchases->pluck('client_id')->unique())->pluck('name_en', 'id'),
        ]);
    }
}
