<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    use LogsActivity;
    protected $fillable = [
        'name_en',
        'name_kh',
        'abbreviation',
        'logo',
        'phone',
        'address',
        'is_active',
        'created_by',
        'client_id'
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
    public function stockLocations(): HasMany
    {
        return $this->hasMany(StockLocation::class, 'branch_id');
    }
}
