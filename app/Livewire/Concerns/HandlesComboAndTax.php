<?php

namespace App\Livewire\Concerns;

use App\Models\Tax;
use App\Models\Variant;
use App\Services\ComboResolver;

trait HandlesComboAndTax
{
    public $tax_id = '';

    /** Sizes picked in the combo picker: [group_no => variant_id] */
    public array $picks = [];

    private function openCombo(Variant $v): bool
    {
        if ((int) $v->product?->type !== 2 || ! $this->choicesOf($v)->count()) {
            return false;
        }

        $this->productId = $v->product_id;
        $this->picks = collect($this->items)->firstWhere('variant_id', $v->id)['choices'] ?? [];

        return true;
    }

    private function choicesOf(Variant $v)
    {
        return app(ComboResolver::class)->lines($v)->filter(fn ($r) => $r->first()->group_no !== null);
    }

    public function pick(int $group, string $variantId): void
    {
        $this->picks[$group] = $variantId;
    }

    public function addCombo(): void
    {
        $v = $this->variantQuery()->where('product_id', $this->productId)->first();

        if (! $v || count($this->picks) < $this->choicesOf($v)->count()) {
            $this->toast('warning', __('Choose the size for each combo item.'));

            return;
        }

        if (app(ComboResolver::class)->maxSets($v, $this->picks, $this->stockLocationId) < 1) {
            $this->toast('warning', __('This item is out of stock.'));

            return;
        }

        $k = collect($this->items)->search(fn ($i) => $i['variant_id'] === $v->id);

        if ($k === false) {
            $this->addItem($v->id);
            $k = array_key_last($this->items);
        } elseif (($this->items[$k]['choices'] ?? []) == $this->picks) {
            $this->addItem($v->id);
        }

        $this->items[$k]['choices'] = $this->picks;
        $this->items[$k]['quantity'] = $this->capQuantity($v->id, (int) $this->items[$k]['quantity']);
        $this->reset('productId', 'picks');
    }

    private function pickerData(): array
    {
        $v = $this->productId ? $this->variantQuery()->where('product_id', $this->productId)->first() : null;

        if (! $v || (int) $v->product->type !== 2) {
            return [];
        }

        $lines = app(ComboResolver::class)->lines($v);
        $ids = $lines->flatten()->pluck('variant_id');

        return [
            'pickerLines' => $lines,
            'pickerImages' => $this->variantImages($ids->all()),
            'pickerStock' => \App\Models\Stock::withoutGlobalScopes()->whereIn('variant_id', $ids)
                ->when($this->stockLocationId, fn ($q, $id) => $q->where('location_id', $id))
                ->get()->groupBy('variant_id')->map(fn ($r) => (int) $r->sum('quantity')),
        ];
    }

    /** Livewire runs this after the page's own mount(). */
    public function mountHandlesComboAndTax(): void
    {
        if (! $this->saleId) {
            if ($this->quotationId) {
                return;
            }
            $this->tax_id = $this->activeTaxes()->where('is_default', true)->value('id') ?? '';

            return;
        }

        $sale = $this->findSale($this->saleId);
        $this->tax_id = $sale->tax_id ?? '';
        $saved = $sale->items->keyBy('variant_id');

        foreach ($this->items as $k => $item) {
            $this->items[$k]['choices'] = collect($saved[$item['variant_id']]?->combo_choices)
                ->whereNotNull('group')->pluck('variant_id', 'group')->all();
        }
    }

    public function choose(int $index, int $group, string $variantId): void
    {
        if (! isset($this->items[$index])) {
            return;
        }

        $this->items[$index]['choices'][$group] = $variantId;
        $this->items[$index]['quantity'] = $this->capQuantity(
            $this->items[$index]['variant_id'],
            (int) $this->items[$index]['quantity']
        );
    }

    private function activeTaxes()
    {
        return Tax::where('is_active', true)
            ->where(function ($query) {
                $query->where('client_id', $this->scopedClientId)
                    ->orWhereNull('client_id');
            });
    }

    private function comboSets(Variant $variant, $locationId): int
    {
        $choices = collect($this->items)->firstWhere('variant_id', $variant->id)['choices'] ?? [];

        return app(ComboResolver::class)->maxSets($variant, $choices, $locationId);
    }

    private function choiceLines(): array
    {
        $resolver = app(ComboResolver::class);

        return Variant::with('product')->whereIn('id', array_column($this->items, 'variant_id'))->get()
            ->filter(fn ($v) => (int) $v->product?->type === 2)
            ->mapWithKeys(fn ($v) => [$v->id => $resolver->lines($v)->filter(fn ($r) => $r->first()->group_no !== null)])
            ->all();
    }

    private function missingChoices(): bool
    {
        $lines = $this->choiceLines();

        return collect($this->items)->contains(
            fn ($i) => count($i['choices'] ?? []) < count($lines[$i['variant_id']] ?? [])
        );
    }

    private function comboViewData(): array
    {
        return ['comboLines' => $this->choiceLines(), 'taxes' => $this->activeTaxes()->get(), ...$this->pickerData()];
    }
}
