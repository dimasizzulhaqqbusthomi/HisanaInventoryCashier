<?php

namespace App\Models;

use App\Models\Item;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    protected $fillable = [
        'name',
        'contact_person',
        'phone',
        'email',
        'address'
    ];

    /**
     * Relasi ke barang operasional
     */
    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'supplier_id');
    }
}
