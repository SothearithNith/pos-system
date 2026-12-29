<?php

namespace App\Livewire\Admin\Purchase;

use App\Models\Purchase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Supplier Payments')]
class SupplierPaymentList extends Component
{
    use WithPagination;

    public string $search = '';
    public ?string $from = '';
    public ?string $to = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'from', 'to']);
        $this->resetPage();
    }

    public function render()
    {
        $clientId = auth()->user()?->client_id;
        $like = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $term = '%' . trim($this->search) . '%';
        $relation = (new Purchase)->payments();
        $key = $relation->getForeignKeyName();

        // payments of purchases this user may see
        $purchases = ($clientId
            ? Purchase::query()->where('client_id', $clientId)->whereIn('location_id', Auth::user()->locations->pluck('id'))
            : Purchase::withoutGlobalScopes())
            ->when(trim($this->search) !== '', fn($q) => $q->where(fn($w) => $w
                ->where('purchase_no', $like, $term)
                ->orWhereHas('supplier', fn($s) => $s->where('name_en', $like, $term))));

        $query = $relation->getRelated()->newQuery()
            ->whereIn($key, $purchases->select('id'))
            ->when($this->from, fn($q) => $q->whereDate('paid_at', '>=', $this->from))
            ->when($this->to, fn($q) => $q->whereDate('paid_at', '<=', $this->to));

        $totals = (clone $query)->selectRaw('currency, sum(amount) as total')->groupBy('currency')->pluck('total', 'currency');
        $payments = $query->with('paymentMethod')->orderByDesc('paid_at')->orderByDesc('id')->paginate(15);

        return view('livewire.admin.purchase.supplier-payment-list', [
            'payments' => $payments,
            'totals' => $totals,
            'key' => $key,
            'purchases' => Purchase::withoutGlobalScopes()->with('supplier')
                ->whereIn('id', $payments->pluck($key))->get()->keyBy('id'),
        ]);
    }
}
