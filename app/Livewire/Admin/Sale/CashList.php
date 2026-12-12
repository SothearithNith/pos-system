<?php

namespace App\Livewire\Admin\Sale;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Cash Register')]
class CashList extends Component
{
    public function render()
    {
        return view('livewire.admin.sale.cash-list');
    }
}
