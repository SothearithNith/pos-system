<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $fillable = [
        'client_id',
        'code',
        'name_en',
        'name_kh',
        'contact_person',
        'phone',
        'email',
        'address',
        'tin_no',
        'note',
        'is_active',
    ];
}
