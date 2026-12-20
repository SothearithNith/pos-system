<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{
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
