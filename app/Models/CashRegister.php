<?php

namespace App\Models;

use App\Livewire\Admin\Sale\CashList;
use App\Models\Concerns\BelongsToClient;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashRegister extends Model
{
    use BelongsToClient, LogsActivity;
    protected $fillable = ['client_id', 'location_id', 'code', 'name_en', 'name_kh', 'is_active'];
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(StockLocation::class, 'location_id');
    }
    public function shifts(): HasMany
    {
        return $this->hasMany(CashShift::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}
