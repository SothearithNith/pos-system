<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockAdjustmentItem extends Model
{
    use LogsActivity;
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'qty_before' => 'integer',
            'qty_after' => 'integer',
            'difference_qty' => 'integer',
            'unit_cost' => 'decimal:2',
        ];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(Variant::class);
    }
}
