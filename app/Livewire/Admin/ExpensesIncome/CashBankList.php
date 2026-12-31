<?php

namespace App\Livewire\Admin\ExpensesIncome;

use App\Livewire\Concerns\WithAlerts;
use App\Models\{Account, Client, StockLocation};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\{Locked, Title};
use Livewire\{Component, WithPagination};

#[Title('Cash & Bank')]
class CashBankList extends Component
{
    use WithAlerts;
    use WithPagination;

    public string $search = '';
    public string $type = '';
    public ?string $clientFilter = '';

    public bool $showForm = false;
    #[Locked] public ?int $editingId = null;
    #[Locked] public ?int $deletingId = null;

    public ?string $formClientId = '';
    public ?string $location_id = '';
    public string $name = '';
    public string $account_number = '';
    public string $account_type = 'cash';
    public string $currency = 'USD';
    public $opening_balance = '0';
    public string $description = '';
    public bool $is_active = true;

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'type', 'clientFilter'])) {
            $this->resetPage();
        }
        if ($property === 'formClientId') {
            $this->location_id = '';
        }
    }

    private function userClient(): ?int
    {
        return auth()->user()->client_id;
    }

    private function query(): Builder
    {
        return Account::query()->when($this->userClient(), fn ($q, $id) => $q->where('client_id', $id));
    }

    private function hasMoves(Account $account): bool
    {
        return $account->expenses()->exists() || $account->incomes()->exists();
    }

    public function create(): void
    {
        $this->resetForm();
        $this->formClientId = $this->clientFilter;
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $a = $this->query()->findOrFail($id);
        $this->resetForm();
        $this->editingId = $a->id;
        $this->formClientId = (string) $a->client_id;
        $this->location_id = (string) $a->location_id;
        $this->fill([
            'name' => $a->name,
            'account_number' => $a->account_number ?? '',
            'account_type' => $a->account_type,
            'currency' => $a->currency,
            'opening_balance' => $a->opening_balance,
            'description' => $a->description ?? '',
            'is_active' => $a->is_active,
        ]);
        $this->showForm = true;
    }

    public function save(): void
    {
        $account = $this->editingId ? $this->query()->findOrFail($this->editingId) : null;
        $clientId = $account?->client_id ?? $this->userClient() ?? (int) $this->formClientId;

        $data = $this->validate([
            'formClientId' => [$this->userClient() || $account ? 'nullable' : 'required', 'exists:clients,id'],
            'location_id' => ['nullable', Rule::exists('stock_locations', 'id')->where('client_id', $clientId)],
            'name' => ['required', 'string', 'max:255', Rule::unique('accounts', 'name')
                ->where('client_id', $clientId)->whereNull('deleted_at')->ignore($this->editingId)],
            'account_number' => ['nullable', 'string', 'max:100'],
            'account_type' => ['required', 'in:cash,bank'],
            'currency' => ['required', 'in:USD,KHR'],
            'opening_balance' => ['required', 'numeric', 'between:-999999999999,999999999999'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
        ], attributes: ['formClientId' => __('Client')]);

        unset($data['formClientId']);
        foreach (['location_id', 'account_number', 'description'] as $field) {
            $data[$field] = $data[$field] ?: null;
        }

        if ($account && $account->currency !== $data['currency'] && $this->hasMoves($account)) {
            $this->addError('currency', __('This account has transactions, so its currency cannot change.'));

            return;
        }

        if ($account) {
            // Move the current balance by the same amount as the opening balance.
            DB::transaction(function () use ($account, $data) {
                $locked = Account::lockForUpdate()->findOrFail($account->id);
                $difference = (float) $data['opening_balance'] - (float) $locked->opening_balance;
                $locked->update($data + ['current_balance' => round((float) $locked->current_balance + $difference, 2)]);
            });
        } else {
            Account::create($data + ['client_id' => $clientId, 'current_balance' => $data['opening_balance']]);
        }

        $this->alert('success', __('Success'), __('Account saved.'));
        $this->closeModal();
    }

    public function toggle(int $id): void
    {
        $a = $this->query()->findOrFail($id);
        $a->update(['is_active' => ! $a->is_active]);
        $this->alert('success', __('Success'), __('Status updated.'));
    }

    public function askDelete(int $id): void
    {
        $this->deletingId = $this->query()->findOrFail($id)->id;
    }

    public function delete(): void
    {
        if ($this->deletingId) {
            $a = $this->query()->findOrFail($this->deletingId);

            if ($this->hasMoves($a)) {
                $this->alert('warning', __('Cannot delete'), __('This account has transactions. Turn it off instead.'));
            } else {
                $a->delete();
                $this->alert('success', __('Success'), __('Account deleted.'));
            }
        }
        $this->closeModal();
    }

    public function closeModal(): void
    {
        $this->showForm = false;
        $this->deletingId = null;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset(
            'editingId',
            'formClientId',
            'location_id',
            'name',
            'account_number',
            'account_type',
            'currency',
            'opening_balance',
            'description',
            'is_active'
        );
        $this->resetValidation();
    }

    public function render()
    {
        $client = $this->userClient();
        $base = $this->query()
            ->when(! $client && $this->clientFilter, fn ($q) => $q->where('client_id', $this->clientFilter));
        $formClient = $client ?? (int) $this->formClientId;

        return view('livewire.admin.expenses-income.cash-bank-list', [
            'accounts' => (clone $base)->with(['client', 'location'])
                ->when($this->type, fn ($q, $t) => $q->where('account_type', $t))
                ->when(trim($this->search), fn ($q, $s) => $q->where(fn ($w) => $w
                    ->where('name', 'like', "%{$s}%")->orWhere('account_number', 'like', "%{$s}%")))
                ->latest('id')->paginate(10),
            'balances' => (clone $base)->selectRaw('currency, sum(current_balance) as total')
                ->groupBy('currency')->pluck('total', 'currency'),
            'counts' => (clone $base)->selectRaw('account_type, count(*) as total')
                ->groupBy('account_type')->pluck('total', 'account_type'),
            'isAdmin' => ! $client,
            'clients' => $client ? [] : Client::orderBy('name_en')->get()
                ->map(fn ($c) => ['id' => $c->id, 'name_en' => db_translation($c, 'name') ?? "#{$c->id}"])->all(),
            'locations' => $this->showForm && $formClient
                ? StockLocation::where('client_id', $formClient)->get()
                    ->map(fn ($l) => ['id' => $l->id, 'name_en' => db_translation($l, 'name') ?? $l->name ?? "#{$l->id}"])->all()
                : [],
        ]);
    }
}
