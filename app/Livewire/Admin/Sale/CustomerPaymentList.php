<?php

namespace App\Livewire\Admin\Sale;

use App\Livewire\Concerns\{InteractsWithSales, ScopesLocations};
use App\Models\SalePayment;
use Livewire\Attributes\{Layout, Title, Url};
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Customer payments')]
#[Layout('layouts.app')]
class CustomerPaymentList extends Component
{
    use InteractsWithSales, ScopesLocations, WithPagination;

    #[Url] public string $from = '';
    #[Url] public string $to = '';

    public function mount(): void
    {
        $this->from = $this->from ?: now()->toDateString();
        $this->to = $this->to ?: now()->toDateString();
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $sales = $this->limitToMyLocations($this->saleQuery())->where('status', 'completed');

        $query = SalePayment::query()
            ->whereIn('sale_id', (clone $sales)->select('id'))
            ->when($this->from, fn ($q) => $q->whereDate('paid_at', '>=', $this->from))
            ->when($this->to, fn ($q) => $q->whereDate('paid_at', '<=', $this->to));

        $received = (float) (clone $query)->sum('amount_base');
        $rows = $query->with('paymentMethod')->latest('paid_at')->paginate(15);

        return view('livewire.admin.sale.customer-payment-list', [
            'received' => $received,
            'rows' => $rows,
            'saleMap' => $sales->with('customer')->whereKey($rows->pluck('sale_id'))->get()->keyBy('id'),
        ]);
    }
}
