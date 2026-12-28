<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClient;
use App\Models\Concerns\HasStockMovements;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    use BelongsToClient, HasStockMovements,LogsActivity;

    protected $fillable = [
        'client_id',
        'purchase_no',
        'location_id',
        'supplier_id',
        'supplier_invoice_no',
        'currency',
        'exchange_rate',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'total',
        'total_base',
        'status',
        'note',
        'invoice_file',
        'created_by',
    ];
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'exchange_rate' => 'decimal:4',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total' => 'decimal:2',
            'total_base' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'ordered_at' => 'datetime',
            'received_at' => 'datetime',
        ];
    }

    public function stockReferenceType(): string
    {
        return 'purchases';
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withoutGlobalScopes();
    }
    public function location(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'location_id');
    }
    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }
    public function payments(): HasMany
    {
        return $this->hasMany(PurchasePayment::class);
    }
}
