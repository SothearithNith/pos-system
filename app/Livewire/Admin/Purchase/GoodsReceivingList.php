<?php

namespace App\Livewire\Admin\Purchase;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('layouts.app')]
#[Title('Goods Receiving')]
class GoodsReceivingList extends PurchaseList
{
    public function mount(): void
    {
        $this->page = 'receiving';
        $this->status = 'ordered';
    }
}
