<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{
    use LogsActivity;
    protected $table = 'brands';
    protected $fillable = [
        'id',
        'client_id',
        'name_en',
        'name_kh',
        'logo',
        'logo_url',
        'is_active'
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}
