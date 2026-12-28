<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;

class Color extends Model
{
    use  LogsActivity;
    protected $table = 'colors';
    protected $fillable = ['id', 'client_id', 'name_en', 'name_kh', 'code', 'is_active', 'created_at', 'updated_at'];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}
