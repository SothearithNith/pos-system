<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use Illuminate\Support\Arr;

/** Add "use LogsActivity;" to any model you want to track. */
trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(fn($m) => ActivityLog::record('created', $m, null, $m->safeValues($m->getAttributes())));

        static::updated(function ($m) {
            $new = $m->safeValues($m->getChanges());

            if ($new) {
                $old = Arr::only($m->getRawOriginal(), array_keys($new));
                ActivityLog::record('updated', $m, $old, $new);
            }
        });

        static::deleted(fn($m) => ActivityLog::record('deleted', $m, $m->safeValues($m->getRawOriginal())));
    }

    /** Never store passwords, tokens or hidden fields. */
    public function safeValues(array $values): array
    {
        return Arr::except($values, [
            'password', 'remember_token', 'created_at', 'updated_at', ...$this->getHidden(),
        ]);
    }
}
