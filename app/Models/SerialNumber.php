<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClient;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SerialNumber extends Model
{
    use BelongsToClient, HasUuids, LogsActivity;

    public const IN_STOCK = 0;
    public const RESERVED = 1;
    public const SOLD = 2;
    public const RETURNED = 3;
    public const DAMAGED = 4;

    /** Statuses that are still physically in the shop. */
    public const ON_HAND = [self::IN_STOCK, self::RESERVED];

    protected $fillable = [
        'client_id', 'variant_id', 'location_id', 'serial_number',
        'status', 'cost_price', 'warranty_expires_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'cost_price' => 'decimal:2',
            'warranty_expires_at' => 'date',
        ];
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(Variant::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'location_id');
    }
}
