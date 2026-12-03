<?php

namespace App\Models\Concerns;

use App\Models\StockMovement;
use Illuminate\Support\Collection;

trait HasStockMovements
{
    abstract public function stockReferenceType(): string;
    public function stockMovements(): Collection
    {
        return StockMovement::withoutGlobalScopes()
            ->with(['location', 'variant', 'supplier'])
            ->where('reference_type', $this->stockReferenceType())
            ->where('reference_id', (string) $this->getKey())
            ->orderBy('id')
            ->get();
    }
}
