<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaleReturn extends Model
{
    use LogsActivity;

    protected $fillable = ['client_id', 'sale_id', 'amount', 'refund', 'reason', 'items', 'created_by'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'refund' => 'decimal:2',
            'items' => 'array', // [sale_item_id => quantity]
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
