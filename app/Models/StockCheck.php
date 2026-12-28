<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClient;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockCheck extends Model
{
    use BelongsToClient,LogsActivity;

    protected $fillable = [
        'client_id',
        'location_id',
        'check_no',
        'status',
        'note',
        'created_by',
        'approved_by',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'location_id');
    }
    public function items(): HasMany
    {
        return $this->hasMany(StockCheckItem::class);
    }
}
