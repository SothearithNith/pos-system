<?php

namespace App\Livewire\Concerns;

trait ScopesLocations
{
    /** null = no restriction (master user) */
    protected function allowedLocationIds(): ?array
    {
        $user = auth()->user();

        if ($user->client_id === null) {
            return null;
        }

        return $user->locations()
            ->pluck('stock_locations.id')
            ->map(fn($id) => (int) $id)
            ->all();
    }

    protected function limitToMyLocations($query, string $column = 'location_id')
    {
        $ids = $this->allowedLocationIds();

        // A client user with no locations sees nothing
        return $ids === null ? $query : $query->whereIn($column, $ids);
    }
}
