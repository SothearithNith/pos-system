<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait BelongsToClient
{
    protected static function bootBelongsToClient(): void
    {
        static::addGlobalScope('client', function (Builder $query) {
            if ($user = auth()->user()) {
                $query->where($query->getModel()->getTable() . '.client_id', $user->client_id);
            }
        });

        static::creating(function ($model) {
            if (! $model->client_id && auth()->check()) {
                $model->client_id = auth()->user()->client_id;
            }
        });
    }
}
