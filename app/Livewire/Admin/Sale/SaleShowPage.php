<?php

namespace App\Livewire\Admin\Sale;

use App\Livewire\Concerns\InteractsWithSales;
use App\Models\User;
use App\Services\SaleService;
use App\Services\SaleTelegramMessage;
use App\Support\Rules;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Sale')]
#[Layout('layouts.app')]
class SaleShowPage extends Component
{
    use InteractsWithSales;

    #[Locked] public $saleId;

    public string $reason = '';

    public function mount($sale): void
    {
        $sale = $this->findSale($sale);
        $this->saleId = $sale->getKey();

        $this->prefillPayment($sale);
    }

    private function prefillPayment($sale): void
    {
        $due = max(round((float) $sale->total - (float) $sale->paid_amount, 2), 0);
        $canTakePayment = $sale->status === 'hold'
            || ($sale->status === 'completed' && in_array($sale->payment_status, ['unpaid', 'partial'], true));

        if ($this->scopedClientId && $canTakePayment && $due > 0) {
            $default = $this->defaultMethod();
            if ($default) {
                $this->pay($default->id, $due);
            }
        }
    }

    /** Handles BOTH: completing a held sale AND re-paying a Due/Partial completed sale */
    public function checkout(SaleService $service): void
    {
        $this->guardOperator();
        $sale = $this->findSale($this->saleId);
        $wasHold = $sale->status === 'hold';

        $cleaned = collect($this->cleanPayments())
            ->map(fn($p) => isset($p['amount']) ? [...$p, 'amount' => (float) $p['amount']] : $p)
            ->values()
            ->all();

        $rules = ((float) $sale->total > 0 || $sale->status === 'completed')
            ? Rules::payments($this->scopedClientId, 'required')
            : [];

        $data = $rules
            ? Validator::make(['payments' => $cleaned], $rules)->validate()
            : ['payments' => $cleaned];

        // remember what was already paid, so the message shows only the new payment
        $before = $sale->payments()->get()->modelKeys();

        $updated = $this->attempt(function () use ($service, $sale, $data, $wasHold) {
            if ($wasHold) {
                return $service->checkout($sale, auth()->user(), $data['payments'] ?? []);
            }

            return $service->addPayment($sale, auth()->user(), $data['payments'] ?? []);
        });

        if ($updated) {
            $this->reset('payments');
            $this->prefillPayment($updated);
            $this->toast('success', __('Payment recorded for :no.', ['no' => $sale->invoice_no]));

            // a held sale becomes a sale now; otherwise it is a payment on an existing one
            $new = array_values(array_diff($updated->payments()->get()->modelKeys(), $before));
            SaleTelegramMessage::send($updated, $wasHold ? 'sale' : 'payment', $new);
        }
    }

    public function askVoid(): void
    {
        $this->guardOperator();
        $this->validate(['reason' => ['required', 'string', 'max:255']]);

        $this->confirm('sale-show-void', __('Void this sale?'), __('Stock will be returned.'), [], true);
    }

    #[On('sale-show-void')]
    public function voidSale(SaleService $service): void
    {
        $this->guardOperator();
        $this->validate(['reason' => ['required', 'string', 'max:255']]);

        $sale = $this->findSale($this->saleId);
        $voided = $this->attempt(fn() => $service->void($sale, auth()->user(), $this->reason));

        if ($voided) {
            $this->reset('reason');
            $this->toast('success', __('Sale :no voided.', ['no' => $sale->invoice_no]));
            SaleTelegramMessage::send($voided, 'sale_void');
        }
    }

    public function askDelete(): void
    {
        $this->guardOperator();
        $sale = $this->findSale($this->saleId);

        if ($sale->status !== 'hold') {
            $this->toast('error', __('Only held sales can be deleted. Void completed sales instead.'));

            return;
        }

        $this->confirm('sale-show-delete', __('Delete this held sale?'), $sale->invoice_no, [], true);
    }

    #[On('sale-show-delete')]
    public function delete(SaleService $service): void
    {
        $this->guardOperator();
        $sale = $this->findSale($this->saleId);

        // deleteHold() returns nothing, so report success from inside the attempt
        $deleted = $this->attempt(function () use ($service, $sale) {
            $service->deleteHold($sale, auth()->user());

            return true;
        });

        if ($deleted) {
            $this->flashToast(__('Held sale deleted and stock returned.'));
            $this->redirectRoute('admin.sales', navigate: true);
        }
    }

    public function render()
    {
        $sale = $this->saleQuery()->with(['customer', 'items', 'payments.paymentMethod'])->findOrFail($this->saleId);
        $remainingDue = max(round((float) $sale->total - (float) $sale->paid_amount, 2), 0);

        return view('livewire.admin.sale.sale-show-page', [
            'sale' => $sale,
            'remainingDue' => $remainingDue,
            'images' => $this->variantImages($sale->items->pluck('variant_id')),
            'movements' => $sale->stockMovements(),
            'cashier' => User::query()->whereKey($sale->created_by)->value('name_en'),
            'summary' => $this->paymentSummary($remainingDue, $sale->currency, (float) $sale->exchange_rate),
            'methods' => $this->paymentMethods(),
        ]);
    }
}
