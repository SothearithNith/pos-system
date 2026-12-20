<?php

namespace App\Livewire\Concerns;

use App\Exceptions\StockException;
use App\Models\CashShift;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Models\Variant;
use App\Services\ImageUploadService;
use Illuminate\Support\Str;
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
        return auth()->user()?->client_id;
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
        return CashShift::withoutGlobalScopes()
            ->with('register')
            ->where('cashier_id', auth()->id())
            ->where('status', 'open')
            ->first();
    }

    protected function paymentMethods()
    {
        $client = $this->scopedClientId;

        return $client
            ? PaymentMethod::withoutGlobalScopes()
            ->where('is_active', true)
            ->where(fn($q) => $q->where('client_id', $client)->orWhereNull('client_id'))
            ->orderByDesc('is_default')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            : collect();
    }

    /** The method a new payment line starts with: the default one, else cash, else the first. */
    protected function defaultMethod()
    {
        $methods = $this->paymentMethods();

        return $methods->firstWhere('is_default', true)
            ?? $methods->firstWhere('is_cash', true)
            ?? $methods->first();
    }

    /* ---------- images ---------- */

    protected function imageUrl(?string $path): ?string
    {
        return $path ? app(ImageUploadService::class)->url($path) : null;
    }

    protected function resolveImage(?string $filePath, ?string $externalLink = null): ?string
    {
        if ($filePath) {
            return Str::startsWith($filePath, ['http://', 'https://'])
                ? $filePath
                : $this->imageUrl($filePath);
        }

        return $externalLink ?: null;
    }

    protected function variantImages($variantIds): array
    {
        $ids = collect($variantIds)->filter()->unique()->values()->all();

        if (! $ids) {
            return [];
        }

        return Variant::query()
            ->with('product:id,image_url,image_link')
            ->whereIn('id', $ids)
            ->get(['id', 'product_id', 'image_url', 'image_link'])
            ->mapWithKeys(function ($v) {
                $url = $this->resolveImage($v->image_url, $v->image_link)
                    ?: $this->resolveImage($v->product?->image_url, $v->product?->image_link);

                return [$v->id => $url];
            })
            ->filter()
            ->all();
    }

    /**
     * Accepts toast('error', 'Message') and toast('Message', 'error').
     * Dispatches the event that resources/js/alerts.js listens for.
     */
    protected function toast(string $first, string $second = 'success'): void
    {
        $types = ['success', 'error', 'warning', 'info'];

        if (in_array($first, $types, true) && ! in_array($second, $types, true)) {
            [$type, $message] = [$first, $second];
        } else {
            [$message, $type] = [$first, in_array($second, $types, true) ? $second : 'success'];
        }

        $this->dispatch('notify', type: $type, message: $message);
        $this->dispatch('swal:toast', type: $type, message: $message);
    }


    /** Shown after a redirect. The layout reads session('toast') into #flash-data. */
    protected function flashToast(string $message, string $type = 'success'): void
    {
        session()->flash('toast', ['type' => $type, 'message' => $message]);
    }

    protected function attempt(callable $action): mixed
    {
        try {
            return $action();
        } catch (StockException $e) {
            $this->toast('error', $e->getMessage());

            return null;
        } catch (\Throwable $e) {
            report($e);

            $this->toast(
                'error',
                app()->isLocal()
                    ? __('System error: :msg', ['msg' => $e->getMessage()])
                    : __('Something went wrong. Please try again.')
            );

            return null;
        }
    }

    /* ---------- payments ---------- */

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

        $balance = round($due - $paid, 2);

        return [
            'due' => $due,
            'currency' => $currency,
            'paid' => $paid,
            'balance' => $balance,
            'remaining' => max($balance, 0),
            'change' => max(round($paid - $due, 2), 0),
        ];
    }
}
