<?php

namespace App\Livewire\Admin\Inventory;

use App\Exceptions\StockException;
use App\Models\StockLocation;
use App\Models\StockTransfer;
use App\Services\StockService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Stock Transfer')]
class StockTransferList extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $fromLocation = '';

    #[Url(except: '')]
    public string $toLocation = '';

    public int $perPage = 10;

    /** null | detail | confirm */
    public ?string $modal = null;

    public ?string $detailId = null;

    public ?string $confirmAction = null;

    public ?string $confirmId = null;

    public function updating($name): void
    {
        if (in_array($name, ['search', 'status', 'fromLocation', 'toLocation', 'perPage'])) {
            $this->resetPage();
        }
    }

    #[Computed]
    public function locations()
    {
        return StockLocation::orderBy('name_en')->get(['id', 'name_en', 'name_kh', 'code']);
    }

    #[Computed]
    public function current(): ?StockTransfer
    {
        $id = $this->modal === 'confirm' ? $this->confirmId : $this->detailId;

        return $id
            ? StockTransfer::with(['fromLocation', 'toLocation', 'items.variant.product'])->find($id)
            : null;
    }

    public function setStatus(string $status): void
    {
        $this->status = $this->status === $status ? '' : $status;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'status', 'fromLocation', 'toLocation']);
        $this->resetPage();
    }

    public function openDetail(string $id): void
    {
        $this->detailId = $id;
        $this->modal = 'detail';
    }

    public function openConfirm(string $action, string $id): void
    {
        if (! in_array($action, ['ship', 'receive', 'cancel', 'delete'])) {
            return;
        }

        $this->confirmAction = $action;
        $this->confirmId = $id;
        $this->modal = 'confirm';
    }

    public function closeModal(): void
    {
        $this->reset(['modal', 'detailId', 'confirmAction', 'confirmId']);
    }

    public function runConfirmed(StockService $stock): void
    {
        $transfer = StockTransfer::findOrFail($this->confirmId);
        $userId = auth()->id();

        try {
            match ($this->confirmAction) {
                'ship' => $stock->shipTransfer($transfer, $userId),
                'receive' => $stock->receiveTransfer($transfer, $userId),
                'cancel' => $stock->cancelTransfer($transfer, $userId),
                'delete' => $this->deleteTransfer($transfer),
            };

            $this->dispatch('notify', type: 'success', message: match ($this->confirmAction) {
                'ship' => __('Transfer shipped. Stock has left the source location.'),
                'receive' => __('Transfer received. Stock added to the destination.'),
                'cancel' => __('Transfer cancelled.'),
                'delete' => __('Transfer deleted.'),
            });
        } catch (StockException $e) {
            $this->dispatch('notify', type: 'error', message: $e->getMessage());
        }

        $this->closeModal();
    }

    private function deleteTransfer(StockTransfer $transfer): void
    {
        if (! in_array($transfer->status, ['pending', 'cancelled'])) {
            throw new StockException(__('Only pending or cancelled transfers can be deleted.'));
        }

        $transfer->delete();
    }

    public function render()
    {
        $transfers = StockTransfer::query()
            ->with(['fromLocation', 'toLocation'])
            ->withCount('items')
            ->when($this->status !== '', fn($q) => $q->where('status', $this->status))
            ->when($this->fromLocation !== '', fn($q) => $q->where('from_location_id', $this->fromLocation))
            ->when($this->toLocation !== '', fn($q) => $q->where('to_location_id', $this->toLocation))
            ->when($this->search !== '', fn($q) => $q->where('transfer_no', 'like', "%{$this->search}%"))
            ->latest()
            ->paginate($this->perPage);

        $counts = StockTransfer::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('livewire.admin.inventory.stock-transfer-list', compact('transfers', 'counts'))
            ->layout('layouts.app');
    }
}
