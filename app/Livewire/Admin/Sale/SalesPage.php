<?php

namespace App\Livewire\Admin\Sale;

use App\Livewire\Concerns\InteractsWithSales;
use App\Models\Client;
use App\Models\Customer;
use App\Models\User;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Sales')]
#[Layout('layouts.app')]
class SalesPage extends Component
{
    use InteractsWithSales, WithPagination;

    #[Url] public string $search = '';
    #[Url] public string $status = '';
    #[Url] public string $paymentFilter = '';
    #[Url] public string $clientFilter = '';
    #[Url] public string $cashierFilter = '';
    #[Url] public string $from = '';
    #[Url] public string $to = '';
    #[Url] public string $location_id = '';
    #[Url] public string $cash_shift_id = '';
    public int $perPage = 10;

    public function mount(): void
    {
        if (! request()->has('from') && ! request()->has('to')) {
            $this->from = $this->to = now()->toDateString();
        }
    }

    public function updated(string $name): void
    {
        $this->resetPage();

        if ($name === 'clientFilter') {
            $this->cashierFilter = '';
        }
    }

    public function today(): void
    {
        $this->from = $this->to = now()->toDateString();
        $this->resetPage();
    }

    public function allDates(): void
    {
        $this->from = $this->to = '';
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'status', 'paymentFilter', 'clientFilter', 'cashierFilter', 'location_id', 'cash_shift_id');
        $this->today();
    }

    /** Step 2: runs only after the user confirms */
    #[On('sales-delete')]
    public function delete($id): void
    {
        $this->guardOperator();
        $sale = $this->findSale($id);

        if ($sale->status !== 'hold') {
            $this->toast('error', __('Only held sales can be deleted. Void completed sales instead.'));

            return;
        }

        $sale->delete();
        $this->toast('success', __('Held sale deleted.'));
    }

    #[Computed]
    public function clients()
    {
        return $this->scopedClientId ? collect() : Client::query()->orderBy('name_en')->get();
    }

    #[Computed]
    public function filterCashiers()
    {
        $client = $this->scopedClientId ?: $this->clientFilter;

        return $client ? User::query()->where('client_id', $client)->orderBy('name_en')->get() : collect();
    }

    public function render()
    {
        $client = $this->scopedClientId ?: $this->clientFilter;
        $term = "%{$this->search}%";

        // everything except status, so the tiles keep their counts
        $base = $this->saleQuery()
            ->when(! $this->scopedClientId && $this->clientFilter, fn($q) => $q->where('client_id', $this->clientFilter))
            ->when($this->cashierFilter, fn($q) => $q->where('created_by', $this->cashierFilter))
            ->when($this->paymentFilter, fn($q) => $q->where('payment_status', $this->paymentFilter))
            ->when($this->location_id, fn($q) => $q->where('location_id', $this->location_id))
            ->when($this->cash_shift_id, fn($q) => $q->where('cash_shift_id', $this->cash_shift_id))
            ->when($this->from, fn($q) => $q->whereDate('sold_at', '>=', $this->from))
            ->when($this->to, fn($q) => $q->whereDate('sold_at', '<=', $this->to))
            ->when($this->search !== '', fn($q) => $q->where(fn($w) => $w
                ->where('invoice_no', 'like', $term)
                ->orWhereIn('customer_id', Customer::query()
                    ->when($client, fn($c) => $c->where('client_id', $client))
                    ->where(fn($c) => $c->where('name_en', 'like', $term)->orWhere('phone', 'like', $term))
                    ->select('id'))));

        $stats = [
            'total' => (clone $base)->count(),
            'completed' => (clone $base)->where('status', 'completed')->count(),
            'hold' => (clone $base)->where('status', 'hold')->count(),
            'void' => (clone $base)->where('status', 'void')->count(),
            'revenue' => (float) (clone $base)->where('status', 'completed')->sum('total_base'),
        ];

        $sales = $base
            ->when($this->status, fn($q) => $q->where('status', $this->status))
            ->with(['customer', 'items'])
            ->orderByDesc('sold_at')->orderByDesc('id')
            ->paginate($this->perPage);

        return view('livewire.admin.sale.sales-page', [
            'sales' => $sales,
            'stats' => $stats,
            'images' => $this->variantImages($sales->getCollection()->flatMap->items->pluck('variant_id')),
            'cashierNames' => User::query()->whereIn('id', $sales->getCollection()->pluck('created_by')->filter()->unique())->pluck('name_en', 'id'),
            'myShift' => $this->scopedClientId ? $this->myShift() : null,
        ]);
    }
    public function confirmDelete($id): void
    {
        $this->guardOperator();
        $sale = $this->findSale($id);

        if ($sale->status !== 'hold') {
            $this->toast('error', __('Only held sales can be deleted. Void completed sales instead.'));

            return;
        }

        $this->confirm('sales-delete', __('Delete this held sale?'), $sale->invoice_no, ['id' => $sale->getKey()], true);
    }
}
