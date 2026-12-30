<?php

namespace App\Livewire\Admin\Sale;

use App\Livewire\Concerns\InteractsWithSales;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\{Layout, On, Title};
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Quotations')]
#[Layout('layouts.app')]
class QuotationList extends Component
{
    use InteractsWithSales, WithPagination;

    public function askCancel(int $id): void
    {
        $this->guardOperator();
        $this->confirm('quotation-cancel', __('Cancel this quotation?'), '', ['id' => $id], true);
    }

    #[On('quotation-cancel')]
    public function cancel(int $id): void
    {
        $this->guardOperator();
        DB::table('quotations')->where('client_id', $this->scopedClientId)->where('id', $id)
            ->where('status', 'open')->update(['status' => 'cancelled', 'updated_at' => now()]);
    }

    public function render()
    {
        return view('livewire.admin.sale.quotation-list', [
            'quotations' => DB::table('quotations as q')
                ->leftJoin('customers as c', 'c.id', '=', 'q.customer_id')
                ->when($this->scopedClientId, fn ($query, $id) => $query->where('q.client_id', $id))
                ->select('q.*', 'c.name_en', 'c.name_kh')->latest('q.id')->paginate(15),
        ]);
    }
}
