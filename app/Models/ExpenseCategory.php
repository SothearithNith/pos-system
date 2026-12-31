<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExpenseCategory extends Model
{
    use SoftDeletes;
    use LogsActivity;

    protected $fillable = [
        'client_id', // null = usable by all clients
        'name_en',
        'name_kh',
        'slug',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** Categories a client may use: their own plus the shared ones. */
    public function scopeForClient(Builder $query, int $clientId): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->where('client_id', $clientId)
            ->orWhereNull('client_id'));
    }
}
