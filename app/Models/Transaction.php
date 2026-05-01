<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number', 
        'user_id', 
        'total_price', 
        'pay_amount', 
        'change_amount'
    ];

    // Relasi: Transaksi dilakukan oleh satu User (Kasir)
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Relasi: Satu transaksi memiliki banyak detail barang yang dibeli
    public function details(): HasMany
    {
        return $this->hasMany(TransactionDetail::class);
    }
}
