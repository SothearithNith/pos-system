<?php

namespace App\Livewire\Concerns;

use App\Exceptions\StockException;
use App\Models\CashShift;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Models\Variant;
use App\Services\ImageUploadService;
use Livewire\Attributes\Computed;

/** Shared by the list, sell and detail pages */
trait InteractsWithSales
{
    use WithAlerts;
    public string $symbol = '$';

    public array $payments = [];

    /** null = platform user (can look, cannot sell) */
    #[Computed]
    public function scopedClientId()
    {
        return auth()->user()->client_id;
    }

    protected function guardOperator(): void
    {
        abort_unless($this->scopedClientId, 403);
    }

    protected function saleQuery()
    {
        return Sale::query()->when($this->scopedClientId, fn($q, $client) => $q->where('client_id', $client));
    }

    protected function findSale($id): Sale
    {
        return $this->saleQuery()->findOrFail($id);
    }

    protected function myShift(): ?CashShift
    {
        return CashShift::withoutGlobalScopes()->with('register')
            ->where('cashier_id', auth()->id())->where('status', 'open')->first();
    }

    protected function paymentMethods()
    {
        // same list as Settings > Payment methods: the client's own methods plus the shared ones (no owner),
        // active only, default first
        $client = $this->scopedClientId;

        return $client
            ? PaymentMethod::withoutGlobalScopes()
            ->where('is_active', true)
            ->where(fn($q) => $q->where('client_id', $client)->orWhereNull('client_id'))
            ->orderByDesc('is_default')->orderBy('sort_order')->orderBy('id')
            ->get()
            : collect();
    }

    /** The method a new payment line starts with: the default one, else cash, else the first. */
    protected function defaultMethod()
    {
        $methods = $this->paymentMethods();

        return $methods->firstWhere('is_default', true) ?? $methods->firstWhere('is_cash', true) ?? $methods->first();
    }

    /* ---------- images ---------- */

    protected function imageUrl(?string $path): ?string
    {
        return $path ? app(ImageUploadService::class)->url($path) : null;
    }

    /** variant id => image url (falls back to the product image) */
    protected function variantImages($ids): array
    {
        return Variant::query()->with('product')->whereIn('id', collect($ids)->filter()->unique()->values())->get()
            ->mapWithKeys(fn($v) => [$v->id => $this->imageUrl($v->image_url ?: $v->product?->image_url)])
            ->all();
    }

    /* ---------- messages ---------- */

    /** Always: toast($message, $type). Types: success | error | warning | info */
    protected function toast(string $message, string $type = 'success'): void
    {
        $this->dispatch('notify', type: $type, message: $message);
    }

    /** Shown after a redirect. The toast partial reads session('toast'). */
    protected function flashToast(string $message, string $type = 'success'): void
    {
        session()->flash('toast', ['type' => $type, 'message' => $message]);
    }

    protected function attempt(callable $action): mixed
    {
        try {
            return $action();
        } catch (StockException $e) {
            $this->toast($e->getMessage(), 'error');

            return null;
        }
    }

    public function pay($methodId, $amount = 0): void
    {
        $this->resetValidation('payments');
        $this->payments = [[
            'payment_method_id' => $methodId,
            'amount' => $amount > 0 ? round((float) $amount, 2) : '',
            'currency' => '',
            'exchange_rate' => '',
            'reference_no' => '',
        ]];
    }

    public function setAmount(int $index, $amount): void
    {
        if (isset($this->payments[$index])) {
            $this->payments[$index]['amount'] = round((float) $amount, 2);
        }
    }

    public function removePayment(int $index): void
    {
        unset($this->payments[$index]);
        $this->payments = array_values($this->payments);
        $this->resetValidation();
    }

    /** Drop empty fields so the service falls back to the sale currency and rate */
    protected function cleanPayments(): array
    {
        return array_map(function ($p) {
            $p = array_filter($p, fn($v) => $v !== '' && $v !== null);

            if (isset($p['currency'])) {
                $p['currency'] = strtoupper($p['currency']);
            }

            return $p;
        }, $this->payments);
    }

    /** Same conversion as SaleService::savePayments(), for the live display */
    protected function paymentSummary(float $due, string $currency, float $rate): array
    {
        $rate = $rate > 0 ? $rate : 1;

        $paid = round(collect($this->payments)->sum(function ($p) use ($currency, $rate) {
            $cur = strtoupper($p['currency'] ?: $currency);
            $payRate = $cur === $currency ? $rate : (float) $p['exchange_rate'];

            return round((float) $p['amount'] * $payRate / $rate, 2);
        }), 2);

        return ['due' => $due, 'currency' => $currency, 'paid' => $paid, 'balance' => round($due - $paid, 2)];
    }
}
