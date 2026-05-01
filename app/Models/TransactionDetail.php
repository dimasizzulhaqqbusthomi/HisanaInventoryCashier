<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_id', 
        'product_id', 
        'quantity', 
        'price', 
        'subtotal'
    ];

    // Relasi: Detail transaksi merujuk ke induk Transaksi
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    // Relasi: Detail transaksi merujuk ke Produk yang dibeli
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}