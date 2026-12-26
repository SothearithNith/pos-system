<?php

namespace App\Livewire\Admin\Sale;

use App\Exceptions\StockException;
use App\Livewire\Concerns\WithAlerts;
use App\Models\CashRegister;
use App\Models\CashShift;
use App\Models\Client;
use App\Models\Sale;
use App\Models\User;
use App\Services\ShiftService;
use App\Support\ShiftCash;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Shifts')]
class ShiftList extends Component
{
    use WithPagination, WithAlerts;

    /** Roles that may close any open shift (everyone else: only their own). */
    private const MANAGER_ROLES = ['Platform Admin', 'Admin'];

    // Filters
    #[Url(as: 'q', history: false)]
    public string $search = '';

    #[Url(history: false)]
    public string $status = '';           // '' | 'open' | 'closed'

    #[Url(history: false)]
    public string $clientFilter = '';     // platform only

    #[Url(history: false)]
    public string $registerFilter = '';

    #[Url(history: false)]
    public string $cashierFilter = '';

    #[Url(history: false)]
    public string $from = '';

    #[Url(history: false)]
    public string $to = '';

    public int $perPage = 10;

    // Open-shift modal
    public bool $showOpen = false;
    public $openRegisterId = '';
    public $openingCash = '';
    public $openingCashKhr = '';
    public string $openPin = '';
    public string $openNote = '';

    // Close-shift modal
    public ?int $closingId = null;
    public $closingCash = '';
    public $closingCashKhr = '';
    public string $closeNote = '';

    // Report modal
    public ?int $viewingId = null;

    public function mount(): void
    {
        if (! request()->hasAny(['from', 'to'])) {
            $this->from = $this->to = now()->toDateString();
        }
    }

    #[Computed]
    public function scopedClientId(): ?int
    {
        return Auth::user()?->client_id ? (int) Auth::user()->client_id : null;
    }

    #[Computed]
    public function clients()
    {
        return $this->scopedClientId
            ? collect()
            : Client::orderBy('name_en')->get(['id', 'name_en', 'name_kh']);
    }

    private function filterClientId(): ?int
    {
        return $this->scopedClientId ?? ($this->clientFilter !== '' ? (int) $this->clientFilter : null);
    }

    #[Computed]
    public function filterRegisters()
    {
        $id = $this->filterClientId();

        return $id
            ? CashRegister::where('client_id', $id)->orderBy('code')->get(['id', 'code', 'name_en'])
            : collect();
    }

    #[Computed]
    public function filterCashiers()
    {
        $id = $this->filterClientId();

        return $id
            ? User::where('client_id', $id)->orderBy('name_en')->get(['id', 'name_en', 'name_kh'])
            : collect();
    }

    #[Computed]
    public function openableRegisters()
    {
        if (! $this->scopedClientId) {
            return collect();
        }

        $user = Auth::user();
        $allowed = $user->locations()->pluck('stock_locations.id')->push($user->default_location_id)->filter()->unique();
        $busy = CashShift::withoutGlobalScopes()->where('status', 'open')->pluck('cash_register_id');

        return CashRegister::with('location:id,name_en')
            ->where('client_id', $this->scopedClientId)
            ->where('is_active', true)
            ->when($allowed->isNotEmpty(), fn($q) => $q->whereIn('location_id', $allowed))
            ->orderBy('code')
            ->get()
            ->each(fn($r) => $r->busy = $busy->contains($r->id));
    }

    private function scopedQuery(): Builder
    {
        return CashShift::query()
            ->when($this->scopedClientId, fn($q, $id) => $q->where('client_id', $id))
            ->when(
                ! $this->scopedClientId && $this->clientFilter !== '',
                fn($q) => $q->where('client_id', (int) $this->clientFilter)
            )
            ->when($this->from !== '', fn($q) => $q->whereDate('opened_at', '>=', $this->from))
            ->when($this->to !== '', fn($q) => $q->whereDate('opened_at', '<=', $this->to));
    }

    private function canClose(CashShift $shift): bool
    {
        $user = Auth::user();

        return $shift->status === 'open'
            && $user !== null
            && ($shift->cashier_id === $user->id || $user->hasAnyRole(self::MANAGER_ROLES));
    }

    private function findShift(int $id): CashShift
    {
        return CashShift::query()
            ->when($this->scopedClientId, fn($q, $cid) => $q->where('client_id', $cid))
            ->findOrFail($id);
    }

    private function holdCountForShift(int $shiftId): int
    {
        return Sale::withoutGlobalScopes()
            ->where('cash_shift_id', $shiftId)
            ->where('status', 'hold')
            ->count();
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'status', 'clientFilter', 'registerFilter', 'cashierFilter', 'from', 'to', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function updatedClientFilter(): void
    {
        $this->registerFilter = '';
        $this->cashierFilter = '';
    }

    public function today(): void
    {
        $this->from = $this->to = now()->toDateString();
        $this->resetPage();
    }

    public function allDates(): void
    {
        $this->from = $this->to = '';
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'status', 'clientFilter', 'registerFilter', 'cashierFilter');
        $this->from = $this->to = now()->toDateString();
        $this->resetPage();
    }

    /* ----------------------------------------------------------------- */
    /* Open shift                                                        */
    /* ----------------------------------------------------------------- */

    public function startOpen(): void
    {
        abort_if(! $this->scopedClientId, 403);

        $this->reset('openRegisterId', 'openingCash', 'openingCashKhr', 'openPin', 'openNote');
        $this->resetValidation();
        $this->showOpen = true;
    }

    public function closeOpenModal(): void
    {
        $this->showOpen = false;
        $this->reset('openPin');
        $this->resetValidation();
    }

    public function submitOpen(): void
    {
        abort_if(! $this->scopedClientId, 403);

        $data = $this->validate([
            'openRegisterId' => ['required', Rule::exists('cash_registers', 'id')
                ->where('client_id', $this->scopedClientId)->where('is_active', true)],
            'openingCash' => ['required', 'numeric', 'min:0'],
            'openingCashKhr' => ['nullable', 'numeric', 'min:0'],
            'openPin' => ['required', 'string', 'max:20'],
            'openNote' => ['nullable', 'string'],
        ], [], [
            'openRegisterId' => __('cash register'),
            'openingCash' => __('opening cash'),
            'openingCashKhr' => __('opening cash (riel)'),
            'openPin' => __('POS PIN'),
            'openNote' => __('note'),
        ]);

        $user = Auth::user();
        $key = 'shift-pin:' . $user->id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->reset('openPin');
            $this->addError('openPin', __('Too many attempts. Try again in :s seconds.', ['s' => RateLimiter::availableIn($key)]));

            return;
        }

        if (! $user->pos_pin || ! Hash::check($data['openPin'], $user->pos_pin)) {
            RateLimiter::hit($key, 60);
            $this->reset('openPin');
            $this->addError('openPin', $user->pos_pin
                ? __('Incorrect PIN.')
                : __('You have no POS PIN yet. Ask an admin to set one.'));

            return;
        }

        RateLimiter::clear($key);
        $this->reset('openPin');

        try {
            // both writes succeed together or not at all
            DB::transaction(function () use ($user, $data) {
                app(ShiftService::class)->open(
                    $user,
                    (int) $data['openRegisterId'],
                    (float) $data['openingCash'],
                    $data['openNote'] ?: null,
                );

                CashShift::withoutGlobalScopes()
                    ->where('cashier_id', $user->id)
                    ->where('status', 'open')
                    ->firstOrFail()
                    ->forceFill(['opening_cash_khr' => (float) ($data['openingCashKhr'] ?: 0)])
                    ->save();
            });
        } catch (StockException $e) {
            $this->toast($e->getMessage(), 'error');

            return;
        } catch (ModelNotFoundException) {
            $this->toast(__('This cash register is no longer available.'), 'error');

            return;
        }

        $this->closeOpenModal();
        $this->resetPage();
        $this->toast(__('Shift opened.'), 'success');
    }

    /* ----------------------------------------------------------------- */
    /* Close shift                                                       */
    /* ----------------------------------------------------------------- */

    public function startClose(int $id): void
    {
        abort_if(! $this->scopedClientId, 403);

        $shift = $this->findShift($id);

        if ($shift->status !== 'open') {
            $this->toast(__('This shift is already closed.'), 'error');

            return;
        }

        if (! $this->canClose($shift)) {
            $this->toast(__('Only the cashier of this shift or a manager can close it.'), 'error');

            return;
        }

        $holds = $this->holdCountForShift($shift->id);
        if ($holds > 0) {
            $this->toast(
                __('Cannot close shift: :n held sale(s) still open. Complete or delete them first.', ['n' => $holds]),
                'error'
            );

            return;
        }

        $this->reset('closingCash', 'closingCashKhr', 'closeNote');
        $this->resetValidation();
        $this->viewingId = null;
        $this->closingId = $shift->id;
    }

    public function cancelClose(): void
    {
        $this->closingId = null;
        $this->resetValidation();
    }

    public function submitClose(): void
    {
        abort_if(! $this->scopedClientId, 403);

        $data = $this->validate([
            'closingCash' => ['required', 'numeric', 'min:0'],
            'closingCashKhr' => ['required', 'numeric', 'min:0'],
            'closeNote' => ['nullable', 'string'],
        ], [], [
            'closingCash' => __('closing cash'),
            'closingCashKhr' => __('closing cash (riel)'),
            'closeNote' => __('note'),
        ]);

        $target = $this->findShift((int) $this->closingId);
        abort_unless($this->canClose($target), 403);

        $holds = $this->holdCountForShift($target->id);
        if ($holds > 0) {
            $this->closingId = null;
            $this->toast(
                __('Cannot close shift: :n held sale(s) still open. Complete or delete them first.', ['n' => $holds]),
                'error'
            );

            return;
        }

        try {
            $shift = DB::transaction(function () use ($target, $data) {
                $shift = app(ShiftService::class)->close(
                    $target,
                    (float) $data['closingCash'],
                    $data['closeNote'] ?: null,
                );

                // replace the single-total figures with one per currency
                $drawer = ShiftCash::expected($shift);
                $shift->forceFill([
                    'expected_cash' => $drawer['usd'],
                    'difference' => round((float) $data['closingCash'] - $drawer['usd'], 2),
                    'closing_cash_khr' => (float) $data['closingCashKhr'],
                    'expected_cash_khr' => $drawer['khr'],
                    'difference_khr' => round((float) $data['closingCashKhr'] - $drawer['khr']),
                ])->save();

                return $shift;
            });
        } catch (StockException $e) {
            $this->closingId = null;
            $this->toast($e->getMessage(), 'error');

            return;
        }

        $this->closingId = null;
        $this->viewingId = $shift->id;
        $this->toast(__('Shift closed.'), 'success');
    }

    /* ----------------------------------------------------------------- */
    /* Report                                                            */
    /* ----------------------------------------------------------------- */

    public function view(int $id): void
    {
        $this->viewingId = $this->findShift($id)->id;
    }

    public function closeView(): void
    {
        $this->viewingId = null;
    }

    public function render()
    {
        $service = app(ShiftService::class);
        $like = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';

        $shifts = $this->scopedQuery()
            ->with([
                'register:id,code,name_en,location_id',
                'register.location:id,name_en',
                'cashier:id,name_en,name_kh',
                'client:id,name_en',
            ])
            ->when($this->search !== '', function ($q) use ($like) {
                $term = '%' . trim($this->search) . '%';
                $q->where(fn($w) => $w
                    ->whereHas('register', fn($r) => $r->where('code', $like, $term)->orWhere('name_en', $like, $term))
                    ->orWhereHas('cashier', fn($c) => $c
                        ->where('name_en', $like, $term)
                        ->orWhere('name_kh', $like, $term)
                        ->orWhere('username', $like, $term)));
            })
            ->when($this->status !== '', fn($q) => $q->where('status', $this->status))
            ->when($this->registerFilter !== '', fn($q) => $q->where('cash_register_id', (int) $this->registerFilter))
            ->when($this->cashierFilter !== '', fn($q) => $q->where('cashier_id', (int) $this->cashierFilter))
            ->latest('opened_at')
            ->paginate($this->perPage);

        $base = $this->scopedQuery();
        $stats = [
            'total' => (clone $base)->count(),
            'open' => (clone $base)->where('status', 'open')->count(),
            'closed' => (clone $base)->where('status', 'closed')->count(),
            'difference' => round((float) (clone $base)->where('status', 'closed')->sum('difference'), 2),
            'difference_khr' => round((float) (clone $base)->where('status', 'closed')->sum('difference_khr')),
        ];

        $myOpenShift = $this->scopedClientId
            ? CashShift::withoutGlobalScopes()
            ->with('register:id,code,name_en')
            ->where('cashier_id', Auth::id())
            ->where('status', 'open')
            ->first()
            : null;

        $myHoldCount = $myOpenShift ? $this->holdCountForShift($myOpenShift->id) : 0;

        $closing = null;
        if ($this->closingId) {
            $shift = $this->scopedQuery()->with('register:id,code,name_en')->find($this->closingId);
            if ($shift) {
                $drawer = ShiftCash::expected($shift);
                $closing = ['shift' => $shift, 'expected' => $drawer['usd'], 'expected_khr' => $drawer['khr']];
            }
        }

        $detail = null;
        if ($this->viewingId) {
            $shift = $this->scopedQuery()
                ->with(['register:id,code,name_en,location_id', 'register.location:id,name_en', 'cashier:id,name_en,name_kh'])
                ->find($this->viewingId);
            $detail = $shift ? ['shift' => $shift, 'summary' => $service->summary($shift)] : null;
        }

        return view('livewire.admin.sale.shift-list', [
            'shifts' => $shifts,
            'stats' => $stats,
            'myOpenShift' => $myOpenShift,
            'myHoldCount' => $myHoldCount,
            'closing' => $closing,
            'detail' => $detail,
            'canClose' => fn(CashShift $shift) => $this->canClose($shift),
            'hasPin' => filled(Auth::user()?->pos_pin),
            'currency' => config('app.currency_symbol', '$'),
        ]);
    }
}
