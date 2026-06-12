<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'user_id',
        'sku',
        'name',
        'image',
        'description',
        'price',
        'stock',
        'original_price',
        'discount'
    ];

    /**
     * Relasi ke Kategori.
     * Satu produk hanya memiliki satu kategori.
     * BelongsTo itu pasti digunakan oleh model yang memiliki foreign key, dalam hal ini Product yang memiliki category_id.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Relasi ke User (Siapa yang menambahkan produk ini).
     * Satu produk hanya memiliki satu penambah.
     * BelongsTo itu pasti digunakan oleh model yang memiliki foreign key, dalam hal ini Product yang memiliki user_id.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ingredients(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ProductIngredient::class);
    }
}