<?php

namespace App\Livewire\Admin\ExpensesIncome;

use App\Livewire\Concerns\WithAlerts;
use App\Models\{Account, Client, ExchangeRate, Expense, ExpenseCategory, StockLocation};
use App\Services\ImageUploadService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\{Locked, On, Title};
use Livewire\{Component, WithFileUploads, WithPagination};

#[Title('Expenses')]
class ExpenseList extends Component
{
    use WithAlerts;
    use WithFileUploads;
    use WithPagination;

    public string $search = '';
    public string $status = '';
    public ?string $from = '';
    public ?string $to = '';
    public ?string $categoryFilter = '';
    public ?string $clientFilter = '';

    public bool $showForm = false;
    #[Locked] public ?int $editingId = null;
    #[Locked] public ?int $viewingId = null;

    public ?string $client_id = '';
    public ?string $location_id = '';
    public ?string $expense_category_id = '';
    public ?string $account_id = '';
    public $amount = '';
    public string $expense_date = '';
    public string $reference = '';
    public string $description = '';
    public $attachment;

    /** Exchange rates already loaded in this request, by client. */
    private array $rates = [];

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status', 'from', 'to', 'categoryFilter', 'clientFilter'])) {
            $this->resetPage();
        }
        if ($property === 'clientFilter') {
            $this->reset('categoryFilter');
        }
        if ($property === 'client_id') {
            $this->reset('location_id', 'expense_category_id', 'account_id');
        }
    }

    private function userClient(): ?int
    {
        return auth()->user()->client_id;
    }

    private function query(): Builder
    {
        return Expense::query()->when($this->userClient(), fn ($q, $id) => $q->where('client_id', $id));
    }

    /** Only drafts can be edited. */
    private function findDraft(int $id): Expense
    {
        return $this->query()->where('status', 'draft')->findOrFail($id);
    }

    public function create(): void
    {
        $this->resetForm();
        $this->client_id = (string) ($this->userClient() ?? $this->clientFilter);
        $this->expense_date = now()->toDateString();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $e = $this->findDraft($id);
        $this->resetForm();
        $this->editingId = $e->id;
        foreach (['client_id', 'location_id', 'expense_category_id', 'account_id'] as $field) {
            $this->{$field} = (string) $e->{$field};
        }
        $this->amount = $e->amount;
        $this->expense_date = $e->expense_date->toDateString();
        $this->reference = $e->reference ?? '';
        $this->description = $e->description ?? '';
        $this->showForm = true;
    }

    public function save(): void
    {
        // Add your permission check here (create or edit).

        $expense = $this->editingId ? $this->findDraft($this->editingId) : null;
        $clientId = $expense?->client_id ?? $this->userClient() ?? (int) $this->client_id;

        $data = $this->validate([
            'client_id' => [$this->userClient() ? 'nullable' : 'required', 'exists:clients,id'],
            'expense_category_id' => ['required', Rule::exists('expense_categories', 'id')
                ->whereNull('deleted_at')
                ->where(fn ($q) => $q->where(fn ($w) => $w->where('client_id', $clientId)->orWhereNull('client_id')))],
            'location_id' => ['nullable', Rule::exists('stock_locations', 'id')->where('client_id', $clientId)],
            'account_id' => ['required', Rule::exists('accounts', 'id')
                ->where('client_id', $clientId)->where('is_active', true)->whereNull('deleted_at')],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'expense_date' => ['required', 'date', 'before_or_equal:today'],
            'reference' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        foreach (['location_id', 'reference', 'description'] as $field) {
            $data[$field] = $data[$field] ?: null;
        }
        $data['client_id'] = $clientId;
        unset($data['attachment']);

        if ($this->attachment) {
            $data['attachment'] = app(ImageUploadService::class)->upload($this->attachment, 'expenses');
        }

        if ($expense) {
            // Lock so the expense cannot be approved while it is being edited.
            $old = DB::transaction(function () use ($data) {
                $locked = $this->query()->where('status', 'draft')->lockForUpdate()->findOrFail($this->editingId);
                $old = $locked->attachment;
                $locked->update($data);

                return $old;
            });

            // Remove the replaced file only after the new path is saved.
            if (isset($data['attachment']) && $old) {
                app(ImageUploadService::class)->delete($old);
            }
        } else {
            do {
                $code = 'EXP-'.now()->format('ymd').'-'.random_int(1000, 9999);
            } while (Expense::withTrashed()->where('expense_code', $code)->exists());

            Expense::create($data + ['expense_code' => $code, 'status' => 'draft', 'created_by' => auth()->id()]);
        }

        $this->alert('success', __('Success'), __('Expense saved.'));
        $this->closeModal();
    }

    public function askDecide(int $id, string $status): void
    {
        abort_unless(in_array($status, ['approved', 'cancelled']), 422);
        $this->findDraft($id);
        $approve = $status === 'approved';

        $this->confirm(
            'expense-decide',
            $approve ? __('Approve this expense?') : __('Cancel this expense?'),
            $approve ? __('The money will be taken from the account.') : __('It cannot be approved after this.'),
            ['id' => $id, 'status' => $status],
        );
    }

    public function askDelete(int $id): void
    {
        $this->query()->whereIn('status', ['draft', 'cancelled'])->findOrFail($id);

        $this->confirm('expense-delete', __('Delete this expense?'), __('It will be removed from your list.'), ['id' => $id], true);
    }

    /** Approve (takes money from the account) or cancel a draft. */
    #[On('expense-decide')]
    public function decide(int $id, string $status): void
    {
        abort_unless(in_array($status, ['approved', 'cancelled']), 422);
        // Add your approval permission check here.

        $problem = DB::transaction(function () use ($id, $status) {
            // The lock stops a double click from deducting twice.
            $expense = $this->query()->where('status', 'draft')->lockForUpdate()->findOrFail($id);
            $approved = $status === 'approved';

            if ($approved) {
                $account = Account::where('client_id', $expense->client_id)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->find($expense->account_id);

                if (! $account) {
                    return __('Choose an active account first.');
                }

                // Compare in cents to avoid decimal rounding errors.
                if (round($account->current_balance * 100) < round($expense->amount * 100)) {
                    $balance = $account->currency === 'KHR'
                        ? number_format((float) $account->current_balance, 0).' ៛'
                        : '$'.number_format((float) $account->current_balance, 2);

                    return __('Not enough money in this account. Balance: :balance', ['balance' => $balance]);
                }

                $account->decrement('current_balance', $expense->amount);
            }

            $expense->update([
                'status' => $status,
                'approved_by' => $approved ? auth()->id() : null,
                'approved_at' => $approved ? now() : null,
            ]);

            return null;
        });

        $problem
            ? $this->alert('warning', __('Cannot approve'), $problem)
            : $this->alert('success', __('Success'), __('Status updated.'));
    }

    public function show(int $id): void
    {
        $this->viewingId = $this->query()->findOrFail($id)->id;
    }

    #[On('expense-delete')]
    public function delete(int $id): void
    {
        // Add your delete permission check here.

        DB::transaction(fn () => $this->query()
            ->whereIn('status', ['draft', 'cancelled'])
            ->lockForUpdate()
            ->findOrFail($id)
            ->delete());

        $this->alert('success', __('Success'), __('Expense deleted.'));
    }

    public function closeModal(): void
    {
        $this->showForm = false;
        $this->viewingId = null;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset(
            'editingId',
            'client_id',
            'location_id',
            'expense_category_id',
            'account_id',
            'amount',
            'expense_date',
            'reference',
            'description',
            'attachment'
        );
        $this->resetValidation();
    }

    private function options($query): array
    {
        return $query->get()->map(fn ($m) => [
            'id' => $m->id,
            'name_en' => db_translation($m, 'name') ?? $m->name ?? "#{$m->id}",
        ])->all();
    }

    private function accountOptions(int $clientId): array
    {
        return Account::where('client_id', $clientId)->where('is_active', true)->orderBy('name')->get()
            ->map(fn ($a) => ['id' => $a->id, 'name_en' => "{$a->name} · ".($a->currency === 'KHR'
                ? number_format((float) $a->current_balance, 0).' ៛'
                : '$'.number_format((float) $a->current_balance, 2))])
            ->all();
    }

    /** KHR for 1 USD on the given date, or null when no rate is set yet. */
    private function rateFor(int $clientId, $date): ?float
    {
        $this->rates[$clientId] ??= ExchangeRate::where('client_id', $clientId)
            ->orderByDesc('effective_date')->orderByDesc('id')->get();

        $rate = $this->rates[$clientId]->first(fn ($r) => $r->effective_date->lte($date));

        return $rate && $rate->usd_to_khr > 0 ? (float) $rate->usd_to_khr : null;
    }

    /** The amount in the other currency, or null if it cannot be converted. */
    private function convert(float $amount, ?string $from, int $clientId, $date): ?float
    {
        $rate = $from ? $this->rateFor($clientId, $date) : null;

        if (! $rate) {
            return null;
        }

        return $from === 'USD' ? $amount * $rate : $amount / $rate;
    }

    /** Count per status, with the whole total shown in USD and again in KHR. */
    private function summary(Builder $filtered): array
    {
        $rows = (clone $filtered)
            ->selectRaw('status, client_id, account_id, expense_date, count(*) as qty, sum(amount) as total')
            ->groupBy('status', 'client_id', 'account_id', 'expense_date')->get();

        $currencies = Account::withTrashed()->whereIn('id', $rows->pluck('account_id')->filter())
            ->pluck('currency', 'id');

        $empty = ['qty' => 0, 'USD' => 0, 'KHR' => 0, 'missing' => 0];
        $summary = ['' => $empty, 'draft' => $empty, 'approved' => $empty, 'cancelled' => $empty];

        foreach ($rows as $row) {
            $currency = $currencies[$row->account_id] ?? null;
            $other = $this->convert((float) $row->total, $currency, (int) $row->client_id, $row->expense_date);

            foreach (['', $row->status] as $key) {
                $summary[$key] ??= $empty;
                $summary[$key]['qty'] += $row->qty;

                if ($other === null) {
                    $summary[$key]['missing'] += $row->qty;
                    continue;
                }

                $summary[$key][$currency] += (float) $row->total;
                $summary[$key][$currency === 'USD' ? 'KHR' : 'USD'] += $other;
            }
        }

        return $summary;
    }

    public function render()
    {
        $client = $this->userClient();
        $filtered = $this->query()
            ->when(! $client && $this->clientFilter, fn ($q) => $q->where('client_id', $this->clientFilter))
            ->when($this->categoryFilter, fn ($q, $id) => $q->where('expense_category_id', $id))
            ->when($this->from, fn ($q, $d) => $q->whereDate('expense_date', '>=', $d))
            ->when($this->to, fn ($q, $d) => $q->whereDate('expense_date', '<=', $d))
            ->when(trim($this->search), fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('expense_code', 'like', "%{$s}%")
                ->orWhere('reference', 'like', "%{$s}%")
                ->orWhere('description', 'like', "%{$s}%")));

        $summary = $this->summary($filtered);

        $formClient = $client ?? (int) $this->client_id;
        $filterClient = $client ?: (int) $this->clientFilter;

        return view('livewire.admin.expenses-income.expense-list', [
            'expenses' => $filtered->when($this->status, fn ($q, $s) => $q->where('status', $s))
                ->with(['client', 'category', 'location', 'account', 'creator'])
                ->latest('expense_date')->latest('id')->paginate(10),
            'summary' => $summary,
            'convert' => fn (Expense $e) => $this->convert(
                (float) $e->amount,
                $e->account?->currency,
                (int) $e->client_id,
                $e->expense_date
            ),
            'uploader' => app(ImageUploadService::class),
            'viewing' => $this->viewingId
                ? $this->query()->with(['client', 'category', 'location', 'account', 'creator', 'approver'])->find($this->viewingId)
                : null,
            'isAdmin' => ! $client,
            'clients' => $client ? [] : $this->options(Client::orderBy('name_en')),
            // Only categories that have at least one expense.
            'filterCategories' => $this->options(ExpenseCategory::withTrashed()->whereIn('id', $this->query()
                ->when($filterClient, fn ($q, $id) => $q->where('client_id', $id))
                ->select('expense_category_id'))),
            'categories' => $this->showForm && $formClient
                ? $this->options(ExpenseCategory::forClient($formClient)->where('is_active', true)) : [],
            'locations' => $this->showForm && $formClient
                ? $this->options(StockLocation::where('client_id', $formClient)) : [],
            'accounts' => $this->showForm && $formClient
                ? $this->accountOptions($formClient) : [],
        ]);
    }
}
