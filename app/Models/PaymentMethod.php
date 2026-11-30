<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentMethod extends Model
{
    protected $table = 'payment_methods';
    protected $fillable = [
        'id',
        'client_id',
        'code',
        'name_en',
        'name_kh',
        'type',
        'is_cash',
        'is_default',
        'sort_order',
        'is_active',
        'created_at',
        'updated_at'
    ];

    public function client(){
        return $this->belongsTo(Client::class);
    }
}
