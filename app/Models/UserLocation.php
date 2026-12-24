<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Variant extends Model
{
    protected $table = 'user_locations';
    protected $fillable = [
        'id',
        'user_id',
        'location_id',

    ];
}
