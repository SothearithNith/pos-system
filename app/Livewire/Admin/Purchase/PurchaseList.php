<?php

namespace App\Livewire\Admin\Purchase;

use App\Exceptions\StockException;
use App\Livewire\Concerns\UsesExchangeRate;
use App\Livewire\Concerns\WithAlerts;
use App\Models\Client;
use App\Models\Purchase;
use App\Models\SerialNumber;
use App\Models\Supplier;
use App\Services\ImageUploadService;
use App\Services\PurchaseService;
use App\Services\PurchaseTelegramMessage;
use App\Support\Rules;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Purchase Orders')]
class PurchaseList extends Component
{
    use WithPagination, WithFileUploads, UsesExchangeRate, WithAlerts;

    private const OPEN = ['ordered', 'partial', 'received'];

    #[Locked]
    public string $page = 'orders'; // orders | receiving | dues
    public ?int $supplierId = null;
    public string $search = '';
    public string $status = '';
    public string $paymentStatus = '';
    #[Locked]
    public int $perPage = 10;
    public ?string $from = '';
    public ?string $to = '';

    #[Locked]
    public ?string $modal = null; // view | receive | pay
    #[Locked]
    public ?int $purchaseId = null;
    public array $receiveQty = [];
    public array $receiveSerials = []; // item id => one serial per line
    public string $receiveItemSearch = '';
    public array $payment = [];
    public $paymentFile = null; // receipt for the payment being added

    public function mount(): void
    {
        $this->today();
    }

    /* ---------------- Lookups ---------------- */

    #[Computed]
    public function clientId(): ?int
    {
        return ((int) auth()->user()?->client_id) ?: null;
    }

    #[Computed]
    public function allowedLocationIds(): array
    {
        return Auth::user()->locations->pluck('id')->all();
    }

    private function scoped()
    {
        // platform users (no client) see every purchase, view only
        return $this->clientId
            ? Purchase::query()->where('client_id', $this->clientId)->whereIn('location_id', $this->allowedLocationIds)
            : Purchase::withoutGlobalScopes();
    }

    private function dated()
    {
        return $this->scoped()
            ->when($this->page !== 'orders', fn($q) => $q->whereIn('status', self::OPEN))
            ->when($this->page === 'dues', fn($q) => $q->whereColumn('paid_amount', '<', 'total'))
            ->when($this->from, fn($q) => $q->whereDate('created_at', '>=', $this->from))
            ->when($this->to, fn($q) => $q->whereDate('created_at', '<=', $this->to));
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

    #[Computed]
    public function paymentMethods()
    {
        $model = (new Purchase)->payments()->getRelated()->paymentMethod()->getRelated();

        return $model->newQuery()
            ->when(Schema::hasColumn($model->getTable(), 'client_id'), fn($q) => $q
                ->where(fn($w) => $w->where('client_id', $this->clientId)->orWhereNull('client_id')))
            ->orderBy('name_en')->get();
    }

    #[Computed]
    public function current(): ?Purchase
    {
        return $this->purchaseId
            ? $this->find($this->purchaseId)->load([
                'supplier',
                'location',
                'payments.paymentMethod',
                'items.variant.product',
                'items.variant.size',
                'items.variant.color'
            ])
            : null;
    }

    public function variantImage($variant): ?string
    {
        foreach ([$variant, $variant?->product] as $model) {
            if ($url = $model?->image_url) {
                return Str::startsWith($url, ['http://', 'https://']) ? $url : app(ImageUploadService::class)->url($url);
            }

            if ($model?->image_link) {
                return $model->image_link;
            }
        }

        return null;
    }

    /** Link to an uploaded payment receipt. */
    public function fileUrl(string $path): string
    {
        return Str::startsWith($path, ['http://', 'https://']) ? $path : app(ImageUploadService::class)->url($path);
    }

    public function filteredReceiveItems()
    {
        $items = $this->current?->items ?? collect();
        $term = mb_strtolower(trim($this->receiveItemSearch));

        return $term === '' ? $items : $items->filter(function ($item) use ($term) {
            $v = $item->variant;

            return str_contains(mb_strtolower(implode(' ', [
                $v?->product?->name_en,
                $v?->product?->name_kh,
                $v?->sku,
                $v?->barcode,
                $v?->color?->name_en,
                $v?->size?->name_en
            ])), $term);
        });
    }

    /* ---------------- Filters ---------------- */

    public function today(): void
    {
        $this->from = $this->to = now()->toDateString();
        $this->resetPage();
    }

    public function clearDates(): void
    {
        $this->reset(['from', 'to']);
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'status', 'paymentStatus', 'supplierId', 'from', 'to']);
        $this->page === 'orders' ? $this->today() : $this->resetPage();
    }

    public function updated($property): void
    {
        if (in_array($property, ['search', 'status', 'paymentStatus', 'from', 'to'])) {
            $this->resetPage();
        }
    }

    public function pickSupplier(int $id): void
    {
        $this->supplierId = $this->supplierId === $id ? null : $id;
        $this->resetPage();
    }

    /* ---------------- Confirmations ---------------- */

    public function askOrder(int $id): void
    {
        $p = $this->findOwn($id);
        $this->confirm('po-order', __('Send this order?'), $p->purchase_no, ['id' => $p->id]);
    }

    public function askCancel(int $id): void
    {
        $p = $this->findOwn($id);
        $this->confirm('po-cancel', __('Cancel this purchase?'), $p->purchase_no, ['id' => $p->id]);
    }

    public function askDelete(int $id): void
    {
        $p = $this->findOwn($id);
        $this->confirm('po-delete', __('Delete this purchase?'), $p->purchase_no, ['id' => $p->id], true);
    }

    /* ---------------- Actions ---------------- */

    public function view(int $id): void
    {
        $this->closeModal();
        $this->purchaseId = $this->find($id)->id;
        $this->modal = 'view';
    }

    #[On('po-order')]
    public function order(int $id, PurchaseService $service): void
    {
        $p = $this->findOwn($id);

        if ($this->attempt(fn() => $service->order($p), __('Purchase ordered.'))) {
            PurchaseTelegramMessage::send($p, 'ordered');
        }
    }

    #[On('po-cancel')]
    public function cancel(int $id, PurchaseService $service): void
    {
        $p = $this->findOwn($id);

        if ($this->attempt(fn() => $service->cancel($p), __('Purchase cancelled.'))) {
            PurchaseTelegramMessage::send($p, 'cancelled');
        }
    }

    #[On('po-delete')]
    public function delete(int $id, ImageUploadService $uploads): void
    {
        $p = $this->findOwn($id);

        if (! in_array($p->status, ['draft', 'cancelled'])) {
            $this->toast('error', __('Only draft or cancelled purchases can be deleted.'));

            return;
        }

        $p->load(['supplier', 'location']);
        $p->delete();

        if ($p->invoice_file) {
            $uploads->delete($p->invoice_file);
        }

        PurchaseTelegramMessage::send($p, 'deleted');
        $this->closeModal();
        $this->toast('success', __('Purchase deleted successfully.'));
    }

    public function openReceive(int $id): void
    {
        $p = $this->findOwn($id)->load('items');

        $this->closeModal();
        $this->purchaseId = $p->id;
        $this->receiveQty = $p->items->mapWithKeys(fn($i) => [$i->id => 0])->all();
        $this->modal = 'receive';
    }

    public function fillRemainingForMatching(): void
    {
        foreach ($this->filteredReceiveItems() as $item) {
            // serial items must be scanned one by one
            if (! $item->variant?->product?->has_serial) {
                $this->receiveQty[$item->id] = max(0, (int) $item->quantity - (int) $item->received_qty);
            }
        }
    }

    public function clearReceiveQuantities(): void
    {
        $this->receiveQty = array_map(fn() => 0, $this->receiveQty);
        $this->receiveSerials = [];
        $this->resetValidation();
    }

    /**
     * For serial products the quantity is the number of serials typed.
     * Returns [item id => serials] and fixes $lines to match.
     */
    private function checkSerials(array &$lines): array
    {
        $items = $this->current->items->keyBy('id');
        $visible = $this->filteredReceiveItems()->pluck('id')->flip();
        $serials = [];
        $errors = [];

        // drop typed quantities for serial items: only the serials count
        $lines = array_values(array_filter($lines, fn($l) => ! $items->get($l['item_id'])?->variant?->product?->has_serial));

        foreach ($items as $id => $item) {
            if (! $item->variant?->product?->has_serial || ! $visible->has($id)) {
                continue;
            }

            $list = collect(preg_split('/\R/', (string) ($this->receiveSerials[$id] ?? '')))
                ->map(fn($s) => trim($s))->filter(fn($s) => $s !== '')->values();

            if ($list->isEmpty()) {
                continue;
            }

            $left = (int) $item->quantity - (int) $item->received_qty;

            if ($list->count() > $left) {
                $errors["receiveSerials.$id"] = __(':name: at most :count serial numbers.', ['name' => $item->variant->product->name_en, 'count' => $left]);
            } elseif ($list->contains(fn($s) => mb_strlen($s) > 255)) {
                $errors["receiveSerials.$id"] = __('Serial numbers') . ': max 255';
            } else {
                $serials[$id] = $list->all();
                $lines[] = ['item_id' => (int) $id, 'quantity' => $list->count()];
            }
        }

        $all = collect($serials)->flatten();
        $repeated = $all->map(fn($s) => mb_strtolower($s))->duplicates();
        $taken = $all->isEmpty() ? collect() : SerialNumber::where('client_id', $this->clientId)
            ->whereIn('serial_number', $all->all())->pluck('serial_number');

        foreach ($serials as $id => $list) {
            if (collect($list)->contains(fn($s) => $repeated->contains(mb_strtolower($s)))) {
                $errors["receiveSerials.$id"] = __('A serial number is entered twice.');
            } elseif ($found = $taken->intersect($list)->implode(', ')) {
                $errors["receiveSerials.$id"] = __('Already exists: :list', ['list' => $found]);
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $serials;
    }

    public function receive(PurchaseService $service): void
    {
        $p = $this->findOwn($this->purchaseId);
        $this->resetValidation();
        $this->validate(['receiveQty.*' => ['required', 'integer', 'min:0']]);

        // while searching, only the rows on screen are received
        $allowed = trim($this->receiveItemSearch) !== '' ? $this->filteredReceiveItems()->pluck('id')->flip() : null;

        $lines = collect($this->receiveQty)
            ->filter(fn($qty, $id) => (int) $qty > 0 && ($allowed === null || $allowed->has((int) $id)))
            ->map(fn($qty, $id) => ['item_id' => (int) $id, 'quantity' => (int) $qty])
            ->values()->all();

        $serials = $this->checkSerials($lines);

        if (! $lines) {
            $this->toast('warning', __('Enter at least one quantity.'));

            return;
        }

        $items = $this->current->items->keyBy('id');

        // stock and serials are saved together, or not at all
        $save = fn() => DB::transaction(function () use ($service, $p, $lines, $serials, $items) {
            $service->receive($p, $lines, auth()->id());

            foreach ($serials as $id => $list) {
                $item = $items[$id];

                foreach ($list as $serial) {
                    SerialNumber::create([
                        'client_id' => $p->client_id,
                        'variant_id' => $item->variant_id,
                        'location_id' => $p->location_id,
                        'serial_number' => $serial,
                        'status' => SerialNumber::IN_STOCK,
                        'cost_price' => round((float) $item->unit_cost * (float) $p->exchange_rate, 2),
                    ]);
                }
            }
        });

        if ($this->attempt($save, __('Stock received.'))) {
            PurchaseTelegramMessage::send($p, 'received', ['received' => $lines]);
            $this->closeModal();
        }
    }

    public function openPay(int $id): void
    {
        $p = $this->findOwn($id);
        $rate = $this->latestRate();

        $this->closeModal();
        $this->purchaseId = $p->id;
        $this->payment = [
            'payment_method_id' => '',
            'amount' => round((float) $p->total - (float) $p->paid_amount, 2),
            'currency' => $p->currency,
            'khr_rate' => $rate ? (float) $rate->usd_to_khr : '',
            'reference_no' => '',
            'paid_at' => now()->toDateString(),
        ];
        $this->modal = 'pay';
    }

    public function setPayCurrency(string $currency): void
    {
        $p = $this->current;
        $old = $this->payment['currency'] ?? null;

        if (! $p || $currency === $old || ! in_array($currency, ['USD', 'KHR', $p->currency])) {
            return;
        }

        $rate = fn (string $code) => $code === $p->currency
            ? (float) $p->exchange_rate
            : (float) $this->toBase($code, (float) $this->payment['khr_rate']);

        if ($rate($old) <= 0 || $rate($currency) <= 0) {
            $this->addError('payment.khr_rate', __('Enter the exchange rate first.'));

            return;
        }

        $amount = (float) $this->payment['amount'] * $rate($old) / $rate($currency);

        $this->payment['currency'] = $currency;
        $this->payment['amount'] = round($amount, $currency === 'KHR' ? -2 : 2);
        $this->resetValidation();
    }

    public function fillFullAmount(): void
    {
        $p = $this->current;

        if (! $p) {
            return;
        }

        $currency = $this->payment['currency'];
        $due = (float) $p->total - (float) $p->paid_amount;

        if ($currency !== $p->currency) {
            $rate = (float) $this->toBase($currency, (float) $this->payment['khr_rate']);

            if ($rate <= 0) {
                $this->addError('payment.khr_rate', __('Enter the exchange rate first.'));

                return;
            }

            $due = $due * (float) $p->exchange_rate / $rate;
        }

        $this->payment['amount'] = round($due, $currency === 'KHR' ? -2 : 2);
        $this->resetValidation('payment.amount');
    }

    public function updatedPaymentKhrRate(): void
    {
        $this->setPayCurrency($this->payment['currency']);
    }

    public function pay(PurchaseService $service, ImageUploadService $uploads): void
    {
        $p = $this->findOwn($this->purchaseId);

        $data = $this->validate([
            'payment.payment_method_id' => ['required', Rules::paymentMethod($this->clientId)],
            'payment.amount' => ['required', 'numeric', 'gt:0'],
            'payment.currency' => ['required', 'in:USD,KHR,' . $p->currency],
            'payment.khr_rate' => ['required', 'numeric', 'gt:0'],
            'payment.reference_no' => ['nullable', 'string', 'max:255'],
            'payment.paid_at' => ['nullable', 'date'],
            'paymentFile' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ])['payment'];

        $data['exchange_rate_id'] = $this->rateId($data['khr_rate']);
        $data['exchange_rate'] = $this->toBase($data['currency'], $data['khr_rate']);

        $paying = $data['currency'] === $p->currency
            ? (float) $data['amount']
            : (float) $data['amount'] * $data['exchange_rate'] / (float) $p->exchange_rate;

        $due = (float) $p->total - (float) $p->paid_amount;

        if ($paying > $due + ($p->currency === 'KHR' ? 100 : 0.02)) {
            $this->addError('payment.amount', __('Amount is more than the amount due.'));

            return;
        }

        $path = $this->paymentFile ? $uploads->upload($this->paymentFile, 'purchases/payments') : null;

        // upload() gives back an empty string when storage refuses the file
        if ($this->paymentFile && ! $path) {
            $this->addError('paymentFile', __('The file could not be uploaded. Try again.'));

            return;
        }

        // the payment and its file are saved together, or not at all
        $save = fn() => DB::transaction(function () use ($service, $p, $data, $path) {
            $this->scoped()->lockForUpdate()->findOrFail($p->id);
            $before = $p->payments()->pluck('id');

            $service->pay($p, $data, auth()->id());

            if ($path) {
                $new = $p->payments()->whereNotIn('id', $before)->get();

                if ($new->count() !== 1) {
                    throw new StockException('The file could not be linked to the payment.');
                }

                $new->first()->forceFill(['attachment' => $path])->save();
            }
        });

        try {
            $saved = $this->attempt($save, __('Payment added.'));
        } catch (\Throwable $e) {
            if ($path) {
                $uploads->delete($path);
            }

            throw $e;
        }

        if (! $saved) {
            if ($path) {
                $uploads->delete($path);
            }

            return;
        }

        PurchaseTelegramMessage::send($p, 'paid', ['payment' => $data]);
        $this->closeModal();
    }

    public function closeModal(): void
    {
        $this->reset(['modal', 'purchaseId', 'receiveQty', 'receiveSerials', 'payment', 'paymentFile', 'receiveItemSearch']);
        $this->resetValidation();
        unset($this->current);
    }

    private function attempt(callable $action, string $success): bool
    {
        try {
            $action();
        } catch (StockException $e) {
            $this->toast('error', __($e->getMessage()));

            return false;
        }

        unset($this->current);
        $this->toast('success', $success);

        return true;
    }

    public function render()
    {
        $like = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $term = '%' . trim($this->search) . '%';

        $purchases = $this->dated()
            ->with(['supplier', 'location', 'items.variant.product'])
            ->withSum('items as ordered_qty', 'quantity')
            ->withSum('items as received_total', 'received_qty')
            ->when($this->status !== '', fn($q) => $q->where('status', $this->status))
            ->when($this->paymentStatus !== '', fn($q) => $q->where('payment_status', $this->paymentStatus))
            ->when($this->supplierId, fn($q) => $q->where('supplier_id', $this->supplierId))
            ->when(trim($this->search) !== '', fn($q) => $q->where(fn($w) => $w
                ->where('purchase_no', $like, $term)
                ->orWhere('supplier_invoice_no', $like, $term)
                ->orWhereHas('supplier', fn($s) => $s->where('name_en', $like, $term))
                ->orWhereHas('items.variant', fn($v) => $v->where(fn($x) => $x
                    ->where('sku', $like, $term)
                    ->orWhere('barcode', $like, $term)
                    ->orWhereHas('product', fn($p) => $p->where(fn($n) => $n
                        ->where('name_en', $like, $term)
                        ->orWhere('name_kh', $like, $term)))))))
            ->latest()
            ->paginate($this->perPage);

        $supplierDues = $this->page === 'dues'
            ? $this->dated()->selectRaw('supplier_id, count(*) as bills, sum((total - paid_amount) * exchange_rate) as due')
            ->groupBy('supplier_id')->orderByDesc('due')->toBase()->get()
            : collect();

        return view('livewire.admin.purchase.purchase-list', [
            'purchases' => $purchases,
            'counts' => $this->dated()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'due' => (float) $this->dated()->whereIn('status', self::OPEN)->sum(DB::raw('(total - paid_amount) * exchange_rate')),
            'supplierDues' => $supplierDues,
            'supplierNames' => Supplier::withoutGlobalScopes()->whereIn('id', $supplierDues->pluck('supplier_id'))->pluck('name_en', 'id'),
            'clientNames' => $this->clientId ? collect() : Client::whereIn('id', $purchases->pluck('client_id')->unique())->pluck('name_en', 'id'),
        ]);
    }
}
