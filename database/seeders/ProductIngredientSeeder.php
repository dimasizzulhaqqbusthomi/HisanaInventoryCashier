<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\ProductIngredient;

class ProductIngredientSeeder extends Seeder
{
    public function run(): void
    {
        // Seed ingredients for products
        $products = Product::all();
        foreach ($products as $product) {
            // Let's seed 1-3 ingredients from items 1-10 (which are category_id 1 - Bahan Baku)
            $ingredientIndexes = (array) array_rand(range(0, 9), rand(1, 3));
            foreach ($ingredientIndexes as $idx) {
                // item_id is index + 1 (1 to 10)
                $itemId = $idx + 1;
                ProductIngredient::create([
                    'product_id' => $product->id,
                    'item_id' => $itemId,
                    'quantity' => rand(1, 5),
                ]);
            }
        }
    }
}
