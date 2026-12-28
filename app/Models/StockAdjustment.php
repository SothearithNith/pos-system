<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClient;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockAdjustment extends Model
{
    use BelongsToClient,LogsActivity;

    protected $fillable = [
        'client_id',
        'location_id',
        'stock_check_id',
        'adjustment_no',
        'reason',
        'status',
        'note',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return ['approved_at' => 'datetime'];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'location_id');
    }
    public function items(): HasMany
    {
        return $this->hasMany(StockAdjustmentItem::class);
    }
}
