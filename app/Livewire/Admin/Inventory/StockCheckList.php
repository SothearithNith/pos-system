<?php

// app/Livewire/Admin/Inventory/StockCheckList.php

namespace App\Livewire\Admin\Inventory;

use App\Exceptions\StockException;
use App\Models\StockCheck;
use App\Models\StockLocation;
use App\Services\CodeGenerator;
use App\Services\StockService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Stock Check')]
class StockCheckList extends Component
{
    use WithPagination;

    public const PER_PAGE = [10, 15, 25, 50];

    /* ---------- filters (kept in the URL) ---------- */
    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(as: 'location', except: '')]
    public string $locationId = '';

    #[Url(except: 15)]
    public int $perPage = 15;

    /* ---------- create modal ---------- */
    public bool $showCreate = false;
    public $newLocationId = '';
    public string $newNote = '';

    /* ---------- confirm modal ---------- */
    public ?string $confirmAction = null; // start | cancel | delete
    public $confirmId = null;

    public function updated(string $property): void
    {
        if ($property === 'perPage' && ! in_array($this->perPage, self::PER_PAGE, true)) {
            $this->perPage = 15;
        }

        if (in_array($property, ['search', 'status', 'locationId', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'status', 'locationId');
        $this->resetPage();
    }

    /* ---------------------------------------------------------------
     |  Data
     | --------------------------------------------------------------- */

    #[Computed]
    public function locations()
    {
        return StockLocation::query()->orderBy('name_en')->get(['id', 'name_en', 'name_kh', 'code']);
    }

    /** counts per status (respects the location filter, not the status tab) */
    #[Computed]
    public function statusCounts()
    {
        return StockCheck::query()
            ->when($this->locationId !== '', fn($q) => $q->where('location_id', $this->locationId))
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
    }

    #[Computed]
    public function checks()
    {
        $term = trim($this->search);

        return StockCheck::query()
            ->with('location')
            ->withCount('items')
            ->when($this->status !== '', fn($q) => $q->where('status', $this->status))
            ->when($this->locationId !== '', fn($q) => $q->where('location_id', $this->locationId))
            ->when($term !== '', fn($q) => $q->where(fn($q) => $q
                ->where('check_no', 'like', "%{$term}%")
                ->orWhere('note', 'like', "%{$term}%")))
            ->latest()
            ->paginate($this->perPage);
    }

    #[Computed]
    public function confirmCheck(): ?StockCheck
    {
        return $this->confirmId ? StockCheck::with('location')->find($this->confirmId) : null;
    }

    /* ---------------------------------------------------------------
     |  Create
     | --------------------------------------------------------------- */

    public function openCreate(): void
    {
        $this->resetValidation();
        $this->reset('newLocationId', 'newNote');

        // only one location? pick it for the user
        if ($this->locations->count() === 1) {
            $this->newLocationId = $this->locations->first()->id;
        }

        $this->showCreate = true;
    }

    public function closeCreate(): void
    {
        $this->showCreate = false;
    }

    public function create()
    {
        $user = auth()->user();

        $this->validate([
            'newLocationId' => ['required', Rule::exists('stock_locations', 'id')->where('client_id', $user->client_id)],
            'newNote'       => ['nullable', 'string', 'max:1000'],
        ], [
            'newLocationId.required' => __('Please select a stock location.'),
            'newLocationId.exists'   => __('The selected stock location does not exist or does not belong to your client.'),
        ]);

        $check = StockCheck::create([
            'client_id'   => $user->client_id,
            'location_id' => $this->newLocationId,
            'check_no'    => CodeGenerator::generate($user->client_id, 'stock_check', 'CHK'),
            'status'      => 'draft',
            'note'        => trim($this->newNote) ?: null,
            'created_by'  => $user->id,
        ]);

        session()->flash('notify', [
            'type'    => 'success',
            'message' => __('Stock check :no created.', ['no' => $check->check_no]),
        ]);

        return $this->redirectRoute('admin.stock-checks.show', $check, navigate: true);
    }

    /* ---------------------------------------------------------------
     |  Row actions (always confirmed first)
     | --------------------------------------------------------------- */

    public function askConfirm(string $action, $id): void
    {
        abort_unless(in_array($action, ['start', 'cancel', 'delete'], true), 400);

        $this->confirmAction = $action;
        $this->confirmId = $id;
        unset($this->confirmCheck);
    }

    public function closeConfirm(): void
    {
        $this->reset('confirmAction', 'confirmId');
    }

    public function runConfirmed(StockService $service)
    {
        $check = StockCheck::find($this->confirmId);
        $action = $this->confirmAction;
        $this->closeConfirm();

        if (! $check) {
            $this->notify('error', __('This stock check no longer exists.'));
            return null;
        }

        try {
            switch ($action) {
                case 'start':
                    $service->startCheck($check);
                    session()->flash('notify', [
                        'type'    => 'success',
                        'message' => __('Counting started. Enter what you find on the shelf.'),
                    ]);

                    return $this->redirectRoute('admin.stock-checks.show', $check, navigate: true);

                case 'cancel':
                    if (! in_array($check->status, ['draft', 'counting'], true)) {
                        throw new StockException(__('Only draft or counting stock checks can be cancelled.'));
                    }
                    $check->update(['status' => 'cancelled']);
                    $this->notify('success', __('Stock check :no cancelled.', ['no' => $check->check_no]));
                    break;

                case 'delete':
                    if (! in_array($check->status, ['draft', 'cancelled'], true)) {
                        throw new StockException(__('Only draft or cancelled stock checks can be deleted.'));
                    }
                    $no = $check->check_no;
                    $check->delete(); // items cascade
                    $this->notify('success', __('Stock check :no deleted.', ['no' => $no]));
                    break;
            }
        } catch (StockException $e) {
            $this->notify('error', $e->getMessage());
        }

        unset($this->checks, $this->statusCounts);

        return null;
    }

    private function notify(string $type, string $message): void
    {
        $this->dispatch('notify', type: $type, message: $message);
    }

    public function render()
    {
        return view('livewire.admin.inventory.stock-check-list');
    }
}
