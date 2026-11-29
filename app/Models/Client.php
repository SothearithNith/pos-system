<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    protected $table = 'clients';
    protected $fillable = ['id', 'name_kh', 'name_en', 'tin_no', 'contact', 'address', 'logo', 'base_currency', 'expired_at', 'is_active', 'created_by', 'created_at', 'updated_at'];

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function branches()
    {
        return $this->hasMany(Branch::class);
    }
}
