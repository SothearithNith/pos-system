<?php

namespace App\Livewire\Admin\Sale;

use App\Livewire\Concerns\{InteractsWithSales, ScopesLocations};
use App\Models\SaleReturn;
use App\Services\SaleReturnService;
use Livewire\Attributes\{Layout, On, Title, Url};
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Sale returns')]
#[Layout('layouts.app')]
class SaleReturnList extends Component
{
    use InteractsWithSales, ScopesLocations, WithPagination;

    #[Url] public string $invoice = '';
    public array $qty = [];
    public string $reason = '';

    public function updatedInvoice(): void
    {
        $this->reset('qty', 'reason');
    }

    private function sale()
    {
        return $this->invoice === '' ? null : $this->limitToMyLocations($this->saleQuery())
            ->with('items')->where('status', 'completed')->where('invoice_no', trim($this->invoice))->first();
    }

    public function askReturn(): void
    {
        $this->guardOperator();
        $this->validate(['reason' => ['required', 'string', 'max:255'], 'qty.*' => ['nullable', 'integer', 'min:0']]);

        if ($sale = $this->sale()) {
            $this->confirm('sale-return-save', __('Return these items?'), $sale->invoice_no, [], true);
        }
    }

    #[On('sale-return-save')]
    public function save(SaleReturnService $service): void
    {
        $this->guardOperator();
        $this->validate(['reason' => ['required', 'string', 'max:255'], 'qty.*' => ['nullable', 'integer', 'min:0']]);

        if (! $sale = $this->sale()) {
            return;
        }

        $done = $this->attempt(function () use ($service, $sale) {
            $service->create($sale, auth()->user(), $this->qty, $this->reason);

            return true;
        });

        if ($done) {
            $this->reset('invoice', 'qty', 'reason');
            $this->toast('success', __('Return saved.'));
        }
    }

    public function render()
    {
        $sale = $this->sale()?->load('customer', 'items.variant.color', 'items.variant.size');
        $returns = SaleReturn::with('sale.items')
            ->when($this->scopedClientId, fn ($q, $id) => $q->where('client_id', $id))
            ->latest('id')->paginate(10);

        // how many of each line have already come back
        $done = [];
        foreach ($sale ? SaleReturn::where('sale_id', $sale->id)->get() : [] as $return) {
            foreach ($return->items ?? [] as $id => $n) {
                $done[$id] = ($done[$id] ?? 0) + $n;
            }
        }

        $old = $returns->getCollection()->flatMap(fn ($r) => $r->sale?->items ?? []);

        return view('livewire.admin.sale.sale-return-list', [
            'sale' => $sale,
            'returns' => $returns,
            'done' => $done,
            'images' => $this->variantImages($old->concat($sale?->items ?? [])->pluck('variant_id')),
            'oldItems' => $old->keyBy('id'),
        ]);
    }
}
