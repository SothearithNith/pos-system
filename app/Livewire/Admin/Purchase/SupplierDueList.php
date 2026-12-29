<?php

namespace App\Livewire\Admin\Purchase;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('layouts.app')]
#[Title('Supplier Dues')]
class SupplierDueList extends PurchaseList
{
    public function mount(): void
    {
        $this->page = 'dues';
    }
}
