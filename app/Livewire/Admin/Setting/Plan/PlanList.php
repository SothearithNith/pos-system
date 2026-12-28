<?php

namespace App\Livewire\Admin\Setting\Plan;

use App\Livewire\Concerns\WithAlerts;
use App\Livewire\Forms\PlanForm;
use App\Models\Plan;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

class PlanList extends Component
{
    use WithAlerts;
    use WithPagination;

    public PlanForm $form;

    public string $search = '';
    public string $status = '';
    public string $view = 'cards';
    public bool $showForm = false;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedFormNameEn(string $value): void
    {
        if (! $this->form->plan) {
            $this->form->slug = Str::slug($value);
        }
    }

    public function create(): void
    {
        $this->allow('create');
        $this->form->reset();
        $this->resetValidation();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->allow('update');
        $this->form->reset();
        $this->resetValidation();
        $this->form->fillFrom(Plan::findOrFail($id));
        $this->showForm = true;
    }

    public function save(): void
    {
        $editing = (bool) $this->form->plan;
        $this->allow($editing ? 'update' : 'create');

        try {
            $this->form->save();
        } catch (ValidationException $e) {
            $this->toast('error', __('Please check the form.'));

            throw $e;
        } catch (Throwable $e) {
            $this->failed($e);

            return;
        }

        $this->closeForm();
        $this->toast('success', $editing ? __('Plan updated.') : __('Plan created.'));
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->form->reset();
        $this->resetValidation();
    }

    public function toggleStatus(int $id): void
    {
        $this->allow('update');

        try {
            $plan = Plan::findOrFail($id);
            $plan->update(['is_active' => ! $plan->is_active]);
        } catch (Throwable $e) {
            $this->failed($e);

            return;
        }

        $this->toast('success', __('Status updated.'));
    }

    public function confirmDelete(int $id): void
    {
        $this->allow('delete');

        $this->confirm(
            event: 'plan-delete',
            title: __('Delete this plan?'),
            text: __('This action cannot be undone.'),
            params: ['id' => $id],
            danger: true,
        );
    }

    #[On('plan-delete')]
    public function delete(int $id): void
    {
        $this->allow('delete');

        try {
            $plan = Plan::withCount('clients')->findOrFail($id);

            if ($plan->clients_count > 0) {
                $this->alert('error', __('Cannot delete'), __('This plan has clients. Deactivate it instead.'));

                return;
            }

            $plan->delete();
        } catch (Throwable $e) {
            $this->failed($e);

            return;
        }

        $this->resetPage();
        $this->toast('success', __('Plan deleted.'));
    }

    private function allow(string $action): void
    {
        abort_unless(auth()->user()->can("plans.{$action}"), 403);
    }

    private function failed(Throwable $e): void
    {
        report($e);
        $this->toast('error', __('Something went wrong. Please try again.'));
    }

    public function render()
    {
        $plans = Plan::withCount('clients')
            ->when($this->search, fn($q) => $q->where(fn($w) => $w
                ->where('name_en', 'like', "%{$this->search}%")
                ->orWhere('name_kh', 'like', "%{$this->search}%")))
            ->when($this->status !== '', fn($q) => $q->where('is_active', (bool) $this->status))
            ->orderBy('price_monthly')
            ->paginate(12);

        $all = Plan::withCount('clients')->get();

        return view('livewire.admin.setting.plan.plan-list', [
            'plans' => $plans,
            'popularId' => $all->where('clients_count', '>', 0)->sortByDesc('clients_count')->first()?->id,
            'stats' => [
                '' => [__('All plans'), $all->count(), 'bi-gem'],
                '1' => [__('Active'), $all->where('is_active', true)->count(), 'bi-check2-circle'],
                '0' => [__('Inactive'), $all->where('is_active', false)->count(), 'bi-pause-circle'],
                'clients' => [__('Subscribed clients'), $all->sum('clients_count'), 'bi-shop'],
            ],
        ])->title('Subscription Plans');
    }
}
