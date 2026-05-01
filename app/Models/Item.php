<?php

namespace App\Models;

use App\Models\CategoryItem;
use App\Models\StockEntry;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Item extends Model
{
    protected $fillable = ['category_item_id','supplier_id', 'user_id', 'sku', 'name', 'description', 'stock', 'unit', 'image'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(CategoryItem::class, 'category_item_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function stockEntries(): HasMany
    {
        return $this->hasMany(StockEntry::class);
    }
}

