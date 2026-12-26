<?php // app/Http/Controllers/Api/V1/CashShiftController.php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\StockException;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\CashShiftResource;
use App\Models\CashShift;
use App\Models\Sale;
use App\Services\ShiftService;
use App\Support\Money;
use App\Support\ShiftCash;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CashShiftController extends Controller
{
    private const MANAGER_ROLES = ['Platform Admin', 'Admin'];

    public function __construct(private ShiftService $service) {}

    public function index(Request $request)
    {
        return CashShiftResource::collection(
            CashShift::with('register')
                ->when($request->user()->client_id, fn($q, $id) => $q->where('client_id', $id))
                ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
                ->when($request->filled('cash_register_id'), fn($q) => $q->where('cash_register_id', $request->cash_register_id))
                ->when($request->filled('cashier_id'), fn($q) => $q->where('cashier_id', $request->cashier_id))
                ->when($request->filled('from'), fn($q) => $q->whereDate('opened_at', '>=', $request->from))
                ->when($request->filled('to'), fn($q) => $q->whereDate('opened_at', '<=', $request->to))
                ->latest('opened_at')->paginate($request->integer('per_page', 15))
        );
    }

    /** GET /shifts/current: my open shift (404 if none) */
    public function current(Request $request): CashShiftResource
    {
        $shift = CashShift::with('register')
            ->where('cashier_id', $request->user()->id)->where('status', 'open')->firstOrFail();

        return $this->detail($shift);
    }

    public function show(Request $request, CashShift $cashShift): CashShiftResource
    {
        $this->ensureSameClient($request, $cashShift);

        return $this->detail($cashShift->load('register'));
    }

    public function open(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_if(! $user->client_id, 403);

        $allowed = $user->locations()->pluck('stock_locations.id')->push($user->default_location_id)->filter()->unique();

        $data = $request->validate([
            'cash_register_id' => ['required', Rule::exists('cash_registers', 'id')
                ->where('client_id', $user->client_id)
                ->where('is_active', true)
                ->where(fn($q) => $allowed->isNotEmpty() ? $q->whereIn('location_id', $allowed->all()) : $q)],
            'opening_cash'     => ['required', 'numeric', 'min:0'],
            'opening_cash_khr' => ['nullable', 'numeric', 'min:0'],
            'pin'              => ['required', 'string', 'max:20'],
            'note'             => ['nullable', 'string'],
        ]);

        $this->checkPin($user, $data['pin']);

        $shift = $this->guarded(function () use ($user, $data) {
            $this->service->open($user, (int) $data['cash_register_id'], (float) $data['opening_cash'], $data['note'] ?? null);

            $shift = CashShift::withoutGlobalScopes()
                ->where('cashier_id', $user->id)->where('status', 'open')->firstOrFail();
            $shift->forceFill(['opening_cash_khr' => (float) ($data['opening_cash_khr'] ?? 0)])->save();

            return $shift;
        });

        return $this->detail($shift->load('register'))->response()->setStatusCode(201);
    }

    public function close(Request $request, CashShift $cashShift): CashShiftResource
    {
        $user = $request->user();
        abort_if(! $user->client_id, 403);
        $this->ensureSameClient($request, $cashShift);
        abort_unless(
            $cashShift->cashier_id === $user->id || $user->hasAnyRole(self::MANAGER_ROLES),
            403,
            __('Only the cashier of this shift or a manager can close it.')
        );

        $data = $request->validate([
            'closing_cash'     => ['required', 'numeric', 'min:0'],
            'closing_cash_khr' => ['required', 'numeric', 'min:0'],
            'note'             => ['nullable', 'string'],
        ]);

        if ($cashShift->status !== 'open') {
            $this->fail(__('This shift is already closed.'));
        }

        $holds = Sale::withoutGlobalScopes()->where('cash_shift_id', $cashShift->id)->where('status', 'hold')->count();
        if ($holds > 0) {
            $this->fail(__('Cannot close shift: :n held sale(s) still open. Complete or delete them first.', ['n' => $holds]));
        }

        $shift = $this->guarded(fn() => ShiftCash::finalize(
            $this->service->close($cashShift, (float) $data['closing_cash'], $data['note'] ?? null),
            (float) $data['closing_cash'],
            (float) $data['closing_cash_khr'],
        ));

        return $this->detail($shift->load('register'));
    }

    /** Same figures as the web report */
    private function detail(CashShift $shift): CashShiftResource
    {
        $summary = $this->service->summary($shift);

        // shifts from before riel was tracked keep the old USD-only figures
        if ($shift->opening_cash_khr !== null) {
            $drawer = ShiftCash::expected($shift);
            $closed = $shift->status === 'closed';

            $summary['expected_cash'] = (float) ($closed ? $shift->expected_cash : $drawer['usd']);
            $summary['expected_cash_khr'] = (float) ($closed ? $shift->expected_cash_khr : $drawer['khr']);
            $summary['cash_in'] = round($drawer['in_usd'] - $drawer['out_usd'], 2);
            $summary['cash_in_khr'] = $drawer['in_khr'] - $drawer['out_khr'];
            $summary['drawer'] = [
                'received' => ['usd' => $drawer['in_usd'], 'khr' => $drawer['in_khr']],
                'change'   => ['usd' => $drawer['out_usd'], 'khr' => $drawer['out_khr']],
            ];
            $summary['by_payment_method'] = ShiftCash::byMethod($shift->id);
        }

        return (new CashShiftResource($shift))->additional([
            'summary' => $summary,
            'exchange_rate' => Money::usdToKhr($shift->client_id),
        ]);
    }

    private function ensureSameClient(Request $request, CashShift $shift): void
    {
        $clientId = $request->user()->client_id;
        abort_if($clientId && (int) $shift->client_id !== (int) $clientId, 404);
    }

    /** Same PIN rule and attempt limit as the web */
    private function checkPin($user, string $pin): void
    {
        $key = 'shift-pin:' . $user->id;
        abort_if(RateLimiter::tooManyAttempts($key, 5), 429, __('Too many attempts. Try again in :s seconds.', ['s' => RateLimiter::availableIn($key)]));

        if (! $user->pos_pin || ! Hash::check($pin, $user->pos_pin)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages([
                'pin' => $user->pos_pin ? __('Incorrect PIN.') : __('You have no POS PIN yet. Ask an admin to set one.'),
            ]);
        }

        RateLimiter::clear($key);
    }

    /** One transaction; business errors come back as 422 */
    private function guarded(callable $work): CashShift
    {
        try {
            return DB::transaction($work);
        } catch (StockException $e) {
            $this->fail($e->getMessage());
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['shift' => $message]);
    }
}
