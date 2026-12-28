<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Size extends Model
{
    use LogsActivity;
    protected $table = 'sizes';
    protected $fillable = ['id', 'client_id', 'name_en', 'name_kh', 'is_active', 'created_at', 'updated_at'];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}
