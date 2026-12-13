<?php

namespace App\Livewire\Admin\Sale;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Sales')]
#[Layout('layouts.app')]
class SalesPage extends Component
{
    public function render()
    {
        return view('livewire.admin.sale.sales-page');
    }
}
