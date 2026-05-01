<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockEntry extends Model
{
    protected $fillable = [
        'reference_code',
        'item_id',
        'supplier_id',
        'user_id',
        'quantity',
        'total_cost',
        'entry_date',
        'note'
    ];

    protected $casts = [
        'entry_date' => 'datetime', // Agar bisa pakai ->format()
    ];

    // Relasi ke Barang
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    // Relasi ke Supplier
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    // Relasi ke Admin/User
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}