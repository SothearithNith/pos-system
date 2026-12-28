<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockCheckItem extends Model
{
    use LogsActivity;
    protected $guarded = [];

    protected function casts(): array
    {
        return ['system_qty' => 'integer', 'counted_qty' => 'integer', 'difference_qty' => 'integer'];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(Variant::class);
    }
}
