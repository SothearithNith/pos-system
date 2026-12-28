<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClient;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Stock extends Model
{
    use BelongsToClient,LogsActivity;

    // quantity / avg_cost are NOT fillable: only StockService changes them
    protected $fillable = ['client_id', 'location_id', 'variant_id', 'min_quantity'];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'min_quantity' => 'integer',
            'avg_cost' => 'decimal:2',
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'location_id');
    }
    public function variant(): BelongsTo
    {
        return $this->belongsTo(Variant::class);
    }
}
