<?php

namespace App\Livewire\Admin\Sale;

use App\Livewire\Concerns\{InteractsWithSales, ScopesLocations};
use App\Services\SaleReturnService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\{Layout, Title, Url};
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
        return view('livewire.admin.sale.sale-return-list', [
            'sale' => $this->sale(),
            'returns' => DB::table('sale_returns as r')->join('sales as s', DB::raw('s.id::text'), '=', DB::raw('r.sale_id::text'))
                ->when($this->scopedClientId, fn ($q, $id) => $q->where('r.client_id', $id))
                ->select('r.*', 's.invoice_no')->latest('r.id')->paginate(10),
        ]);
    }
}
