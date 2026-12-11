<?php

namespace App\Livewire\Admin\Inventory;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Stock Check')]
class StockCheckList extends Component
{
    public function render()
    {
        return view('livewire.admin.inventory.stock-check-list');
    }
}
