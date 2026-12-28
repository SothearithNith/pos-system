<?php

namespace App\Livewire\Admin\Setting\ActivityLog;

use App\Models\ActivityLog;
use Livewire\Component;
use Livewire\WithPagination;

class ActivityLogList extends Component
{
    use WithPagination;

    public string $search = '';
    public string $event = '';
    public string $from = '';
    public string $to = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function clear(): void
    {
        $this->reset('search', 'event', 'from', 'to');
        $this->resetPage();
    }

    public function render()
    {
        $user = auth()->user();

        $logs = ActivityLog::with('user')
            // a client only ever sees its own records
            ->when($user->client_id, fn($q) => $q->where('client_id', $user->client_id))
            ->when($this->event, fn($q) => $q->where('event', $this->event))
            ->when($this->from, fn($q) => $q->whereDate('created_at', '>=', $this->from))
            ->when($this->to, fn($q) => $q->whereDate('created_at', '<=', $this->to))
            ->when($this->search, fn($q) => $q->where(fn($w) => $w
                ->where('subject_type', 'like', "%{$this->search}%")
                ->orWhereHas('user', fn($u) => $u
                    ->where('username', 'like', "%{$this->search}%")
                    ->orWhere('name_en', 'like', "%{$this->search}%"))))
            ->latest('id')
            ->paginate(20);

        return view('livewire.admin.setting.activity-log.activity-log-list', ['logs' => $logs]);
    }
}
