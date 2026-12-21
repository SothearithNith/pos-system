<?php

// app/Livewire/Admin/Inventory/StockCheckList.php

namespace App\Livewire\Admin\Inventory;

use App\Exceptions\StockException;
use App\Livewire\Concerns\WithAlerts;
use App\Models\StockCheck;
use App\Models\StockLocation;
use App\Services\CodeGenerator;
use App\Services\StockService;
use Carbon\CarbonImmutable;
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
    use WithPagination, WithAlerts;

    public const PER_PAGE = [10, 15, 25, 50];
    public const PERIODS = ['day', 'week', 'month', 'custom'];

    /* ---------- filters (kept in the URL) ---------- */
    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(as: 'location', except: '')]
    public string $locationId = '';

    /** '' (all time) | day | week | month | custom */
    #[Url(except: '')]
    public string $period = '';

    /** reference date (Y-m-d) for day / week / month */
    #[Url(except: '')]
    public string $anchor = '';

    /** custom range (Y-m-d), either side may be empty */
    #[Url(as: 'from', except: '')]
    public string $dateFrom = '';

    #[Url(as: 'to', except: '')]
    public string $dateTo = '';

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

        if (in_array($property, ['search', 'status', 'locationId', 'perPage', 'anchor', 'dateFrom', 'dateTo'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'status', 'locationId', 'period', 'anchor', 'dateFrom', 'dateTo');
        $this->resetPage();
    }

    /* ---------------------------------------------------------------
     |  Date filter
     | --------------------------------------------------------------- */

    public function setPeriod(string $period): void
    {
        $this->period = in_array($period, self::PERIODS, true) ? $period : '';
        $this->anchor = in_array($this->period, ['day', 'week', 'month'], true) ? today()->toDateString() : '';

        if ($this->period !== 'custom') {
            $this->reset('dateFrom', 'dateTo');
        }

        $this->resetPage();
    }

    /** previous (-1) / next (+1) day, week or month */
    public function shift(int $direction): void
    {
        $date = $this->anchorDate();
        $step = $direction < 0 ? -1 : 1;

        $date = match ($this->period) {
            'day'   => $date->addDays($step),
            'week'  => $date->addWeeks($step),
            'month' => $date->addMonthsNoOverflow($step),
            default => null,
        };

        if ($date) {
            $this->anchor = $date->toDateString();
            $this->resetPage();
        }
    }

    public function goToCurrent(): void
    {
        $this->anchor = today()->toDateString();
        $this->resetPage();
    }

    private function parseDate(string $value): ?CarbonImmutable
    {
        if ($value === '') {
            return null;
        }

        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }

        return $date ?: null;
    }

    private function anchorDate(): CarbonImmutable
    {
        return $this->parseDate($this->anchor) ?? CarbonImmutable::today();
    }

    /** [from, to] of the selected period, or null for "all time" */
    #[Computed]
    public function range(): ?array
    {
        $d = $this->anchorDate();

        return match ($this->period) {
            'day'    => [$d->startOfDay(), $d->endOfDay()],
            'week'   => [$d->startOfWeek(), $d->endOfWeek()],
            'month'  => [$d->startOfMonth(), $d->endOfMonth()],
            'custom' => $this->customRange(),
            default  => null,
        };
    }

    private function customRange(): ?array
    {
        $from = $this->parseDate($this->dateFrom)?->startOfDay();
        $to = $this->parseDate($this->dateTo)?->endOfDay();

        if (! $from && ! $to) {
            return null;
        }

        // reversed dates: swap instead of showing nothing
        if ($from && $to && $from->greaterThan($to)) {
            [$from, $to] = [$to->startOfDay(), $from->endOfDay()];
        }

        return [$from, $to];
    }

    #[Computed]
    public function periodLabel(): string
    {
        $range = $this->range;

        if (! $range) {
            return '';
        }

        [$from, $to] = $range;

        return match ($this->period) {
            'day'    => $from->translatedFormat('D, d M Y'),
            'month'  => $from->translatedFormat('F Y'),
            'week'   => $from->translatedFormat('d M') . ' – ' . $to->translatedFormat('d M Y'),
            default  => match (true) {
                $from && $to => $from->translatedFormat('d M Y') . ' – ' . $to->translatedFormat('d M Y'),
                (bool) $from => __('From') . ' ' . $from->translatedFormat('d M Y'),
                default      => __('Until') . ' ' . $to->translatedFormat('d M Y'),
            },
        };
    }

    /** true when the selected day / week / month contains today */
    #[Computed]
    public function isCurrentPeriod(): bool
    {
        $range = $this->range;

        return $range && $range[0] && $range[1] && today()->between($range[0], $range[1]);
    }

    /** location + date filters shared by the list and the status counts */
    private function scoped($query)
    {
        return $query
            ->when($this->locationId !== '', fn($q) => $q->where('location_id', $this->locationId))
            ->when($this->range, function ($q, $range) {
                // same date that the list shows: completed > started > created
                [$from, $to] = $range;
                $date = 'COALESCE(completed_at, started_at, created_at)';

                if ($from) {
                    $q->whereRaw("{$date} >= ?", [$from->toDateTimeString()]);
                }
                if ($to) {
                    $q->whereRaw("{$date} <= ?", [$to->toDateTimeString()]);
                }
            });
    }

    /* ---------------------------------------------------------------
     |  Data
     | --------------------------------------------------------------- */

    #[Computed]
    public function locations()
    {
        return StockLocation::query()->orderBy('name_en')->get(['id', 'name_en', 'name_kh', 'code']);
    }

    /** counts per status (respects location + date filters, not the status tab) */
    #[Computed]
    public function statusCounts()
    {
        return $this->scoped(StockCheck::query())
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
    }

    #[Computed]
    public function checks()
    {
        $term = trim($this->search);

        return $this->scoped(StockCheck::query())
            ->with('location')
            ->withCount('items')
            ->when($this->status !== '', fn($q) => $q->where('status', $this->status))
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
            $this->toast('error', __('This stock check no longer exists.'));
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
                    $this->toast('success', __('Stock check :no cancelled.', ['no' => $check->check_no]));
                    break;

                case 'delete':
                    if (! in_array($check->status, ['draft', 'cancelled'], true)) {
                        throw new StockException(__('Only draft or cancelled stock checks can be deleted.'));
                    }
                    $no = $check->check_no;
                    $check->delete(); // items cascade
                    $this->toast('success', __('Stock check :no deleted.', ['no' => $no]));
                    break;
            }
        } catch (StockException $e) {
            $this->toast('error', $e->getMessage());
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
