<?php

namespace App\Livewire\Admin\Setting\ActivityLog;

use App\Models\ActivityLog;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Activity Log')]
class ActivityLogList extends Component
{
    use WithPagination;

    public string $search = '';
    public string $event = '';
    public string $from = '';
    public string $to = '';
    public int $perPage = 25;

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
        $search = trim($this->search);
        $id = ltrim($search, '#');
        // Only the sizes offered by the pagination component
        $perPage = in_array($this->perPage, [10, 25, 50, 100], true) ? $this->perPage : 25;

        $logs = ActivityLog::with('user')
            // a client only ever sees its own records
            ->when($user->client_id, fn($q) => $q->where('client_id', $user->client_id))
            ->when($this->event, fn($q) => $q->where('event', $this->event))
            ->when($this->from, fn($q) => $q->whereDate('created_at', '>=', $this->from))
            ->when($this->to, fn($q) => $q->whereDate('created_at', '<=', $this->to))
            ->when($search !== '', fn($q) => $q->where(fn($w) => $w
                ->where('subject_type', 'like', "%{$search}%")
                ->when(ctype_digit($id), fn($n) => $n->orWhere('subject_id', (int) $id))
                ->orWhereHas('user', fn($u) => $u
                    ->where('username', 'like', "%{$search}%")
                    ->orWhere('name_en', 'like', "%{$search}%"))))
            ->latest('id')
            ->paginate($perPage);

        return view('livewire.admin.setting.activity-log.activity-log-list', ['logs' => $logs]);
    }
}
