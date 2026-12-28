<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;   // logs are never edited

    protected $guarded = [];

    protected $casts = ['old_values' => 'array', 'new_values' => 'array', 'created_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function record(string $event, ?Model $subject = null, ?array $old = null, ?array $new = null, $actor = null): void
    {
        $actor ??= auth()->user();

        if (! $actor) {
            return;   // seeders and console jobs are not logged
        }

        static::create([
            'client_id' => $subject?->getAttributes()['client_id'] ?? $actor->client_id,
            'user_id' => $actor->getKey(),
            'event' => $event,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => request()->ip(),
        ]);
    }
}
