<?php

namespace App\Livewire\Admin\Sale;

use App\Livewire\Concerns\InteractsWithSales;
use App\Models\User;
use App\Services\SaleService;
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
    use InteractsWithSales; // includes WithAlerts: toast(), alert(), confirm()

    #[Locked] public $saleId;

    public string $reason = '';

    public function mount($sale): void
    {
        $sale = $this->findSale($sale);
        $this->saleId = $sale->getKey();

        // a held sale opens with one payment line ready (default method) so Complete sale is clickable
        if ($this->scopedClientId && $sale->status === 'hold' && (float) $sale->total > 0) {
            $default = $this->defaultMethod();

            if ($default) {
                $this->pay($default->id, (float) $sale->total);
            }
        }
    }

    public function checkout(SaleService $service): void
    {
        $this->guardOperator();
        $sale = $this->findSale($this->saleId);

        $data = Validator::make(
            ['payments' => $this->cleanPayments()],
            Rules::payments($this->scopedClientId, (float) $sale->total > 0 ? 'required' : 'sometimes'),
        )->validate();

        if ($this->attempt(fn() => $service->checkout($sale, auth()->user(), $data['payments'] ?? []))) {
            $this->reset('payments');
            $this->toast('success', __('Sale :no completed.', ['no' => $sale->invoice_no]));
        }
    }

    /* ---------------------------------------------------------------
     | Void: ask first, then do it
     * ------------------------------------------------------------- */

    /** Step 1: check the reason, then ask */
    public function askVoid(): void
    {
        $this->guardOperator();
        $this->validate(['reason' => ['required', 'string', 'max:255']]);

        $this->confirm('sale-show-void', __('Void this sale?'), __('Stock will be returned.'));
    }

    /** Step 2: runs only after the user confirms */
    #[On('sale-show-void')]
    public function voidSale(SaleService $service): void
    {
        $this->guardOperator();
        $this->validate(['reason' => ['required', 'string', 'max:255']]);

        $sale = $this->findSale($this->saleId);

        if ($this->attempt(fn() => $service->void($sale, auth()->user(), $this->reason))) {
            $this->reset('reason');
            $this->toast('success', __('Sale :no voided.', ['no' => $sale->invoice_no]));
        }
    }

    /* ---------------------------------------------------------------
     | Delete a held sale: ask first, then do it
     * ------------------------------------------------------------- */

    /** Step 1: ask */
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

    /** Step 2: runs only after the user confirms */
    #[On('sale-show-delete')]
    public function delete(): void
    {
        $this->guardOperator();
        $sale = $this->findSale($this->saleId);

        if ($sale->status !== 'hold') {
            $this->toast('error', __('Only held sales can be deleted. Void completed sales instead.'));

            return;
        }

        $sale->delete();
        $this->flashToast(__('Held sale deleted.'));
        $this->redirectRoute('admin.sales', navigate: true);
    }

    public function render()
    {
        $sale = $this->saleQuery()->with(['customer', 'items', 'payments.paymentMethod'])->findOrFail($this->saleId);

        return view('livewire.admin.sale.sale-show-page', [
            'sale' => $sale,
            'images' => $this->variantImages($sale->items->pluck('variant_id')),
            'movements' => $sale->stockMovements(),
            'cashier' => User::query()->whereKey($sale->created_by)->value('name_en'),
            'summary' => $this->paymentSummary((float) $sale->total, $sale->currency, (float) $sale->exchange_rate),
            'methods' => $this->paymentMethods(),
        ]);
    }
}
