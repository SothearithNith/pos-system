<?php

namespace App\Livewire\Admin\Setting\System;

use App\Models\Role;
use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Title('System Configuration')]
#[Layout('layouts.app')]
class SettingPage extends Component
{
    public string $tab = 'code'; // 'code' | 'exchange'

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['code', 'exchange','alert'], true)) {
            $this->tab = $tab;
        }
    }
    public function render()
    {

        return view('livewire.admin.setting.system.setting-page');
    }
}
