<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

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
        'client_id',
    ];

    /** Plan branch limit: applies to new branches and branches moved to another client (web and API). */
    protected static function booted(): void
    {
        static::saving(function (Branch $branch) {
            if (! $branch->client_id || ($branch->exists && ! $branch->isDirty('client_id'))) {
                return;
            }

            $client = Client::with('plan')->find($branch->client_id);

            if ($client?->branchLimitReached()) {
                throw ValidationException::withMessages([
                    'client_id' => __('The branch limit of this plan is reached (:max). Change the plan to add more branches.', ['max' => $client->maxBranches()]),
                ]);
            }
        });
    }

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
