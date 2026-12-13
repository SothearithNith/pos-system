<?php

namespace App\Livewire\Admin\Sale;

use App\Livewire\Concerns\InteractsWithSales;
use App\Models\User;
use App\Services\SaleService;
use App\Support\Rules;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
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

        // a held sale opens with one payment line ready (cash if available) so Complete sale is clickable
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
            $this->toast(__('Sale :no completed.', ['no' => $sale->invoice_no]));
        }
    }

    public function voidSale(SaleService $service): void
    {
        $this->guardOperator();
        $this->validate(['reason' => ['required', 'string', 'max:255']]);

        $sale = $this->findSale($this->saleId);

        if ($this->attempt(fn() => $service->void($sale, auth()->user(), $this->reason))) {
            $this->reset('reason');
            $this->toast(__('Sale :no voided.', ['no' => $sale->invoice_no]));
        }
    }

    public function delete(): void
    {
        $this->guardOperator();
        $sale = $this->findSale($this->saleId);

        if ($sale->status !== 'hold') {
            $this->toast(__('Only held sales can be deleted. Void completed sales instead.'), 'error');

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
