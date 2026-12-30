<?php

namespace App\Livewire\Admin\Sale;

use App\Livewire\Concerns\{InteractsWithSales, ScopesLocations};
use App\Models\Customer;
use Livewire\Attributes\{Layout, Title, Url};
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Customer dues')]
#[Layout('layouts.app')]
class CustomerDueList extends Component
{
    use InteractsWithSales, ScopesLocations, WithPagination;

    #[Url] public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $term = '%' . trim($this->search) . '%';

        $query = $this->limitToMyLocations($this->saleQuery())
            ->where('status', 'completed')
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->when(trim($this->search) !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('invoice_no', 'ilike', $term)
                ->orWhereIn('customer_id', Customer::query()
                    ->where(fn ($c) => $c->where('name_en', 'ilike', $term)->orWhere('phone', 'ilike', $term))
                    ->select('id'))));

        return view('livewire.admin.sale.customer-due-list', [
            'totalDue' => (float) (clone $query)->selectRaw('COALESCE(SUM(total - paid_amount), 0) as s')->value('s'),
            'sales' => $query->with('customer')->orderBy('sold_at')->paginate(15),
        ]);
    }
}
