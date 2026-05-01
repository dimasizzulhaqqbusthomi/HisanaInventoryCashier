<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CategoryItem extends Model
{
    protected $fillable = ['name', 'slug', 'description'];

    /**
     * Relasi ke tabel Item (Barang Inventaris)
     */
    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'category_item_id');
    }
}