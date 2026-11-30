<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $table = 'categories';
    protected $fillable = ['id', 'client_id', 'parent_id', 'name_en', 'name_kh', 'is_active', 'created_at', 'updated_at'];    // Parent Category
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    // Child Categories
    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }
}
