<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 4 Data Awal
        $initialProducts = [
            [
                'category_id' => 1,
                'user_id' => 1,
                'sku' => 'HSN-001',
                'name' => 'Ayam Geprek Sambal Korek',
                'description' => 'Ayam goreng krispi dengan sambal korek pedas mantap.',
                'price' => 15000,
                'stock' => 45,
            ],
            [
                'category_id' => 2,
                'user_id' => 1,
                'sku' => 'HSN-002',
                'name' => 'Es Teh Manis Jumbo',
                'description' => 'Minuman segar teh asli dengan gula murni.',
                'price' => 5000,
                'stock' => 120,
            ],
            [
                'category_id' => 3,
                'user_id' => 2,
                'sku' => 'HSN-003',
                'name' => 'Kulit Ayam Crispy',
                'description' => 'Kulit ayam goreng garing bumbu spesial.',
                'price' => 10000,
                'stock' => 5,
            ],
            [
                'category_id' => 1,
                'user_id' => 2,
                'sku' => 'HSN-004',
                'name' => 'Paket Sayap Mantap',
                'description' => 'Nasi + Sayap + Es Teh.',
                'price' => 18000,
                'stock' => 30,
            ],
        ];

        // 15 Data Tambahan
        $extraProducts = [
            // Kategori 1: Makanan Utama
            ['category_id' => 1, 'user_id' => 1, 'sku' => 'HSN-005', 'name' => 'Ayam Bakar Madu', 'price' => 17000, 'stock' => 20],
            ['category_id' => 1, 'user_id' => 1, 'sku' => 'HSN-006', 'name' => 'Nasi Goreng Spesial', 'price' => 20000, 'stock' => 15],
            ['category_id' => 1, 'user_id' => 2, 'sku' => 'HSN-007', 'name' => 'Mie Goreng Ayam', 'price' => 15000, 'stock' => 25],
            ['category_id' => 1, 'user_id' => 2, 'sku' => 'HSN-008', 'name' => 'Paket Dada Nyess', 'price' => 19000, 'stock' => 10],
            ['category_id' => 1, 'user_id' => 1, 'sku' => 'HSN-009', 'name' => 'Ayam Kremes Solo', 'price' => 16000, 'stock' => 30],

            // Kategori 2: Minuman
            ['category_id' => 2, 'user_id' => 1, 'sku' => 'HSN-010', 'name' => 'Es Jeruk Peras', 'price' => 7000, 'stock' => 50],
            ['category_id' => 2, 'user_id' => 1, 'sku' => 'HSN-011', 'name' => 'Soda Gembira', 'price' => 12000, 'stock' => 15],
            ['category_id' => 2, 'user_id' => 2, 'sku' => 'HSN-012', 'name' => 'Kopi Susu Dingin', 'price' => 10000, 'stock' => 40],
            ['category_id' => 2, 'user_id' => 2, 'sku' => 'HSN-013', 'name' => 'Air Mineral 600ml', 'price' => 4000, 'stock' => 100],
            ['category_id' => 2, 'user_id' => 1, 'sku' => 'HSN-014', 'name' => 'Lemon Tea Ice', 'price' => 8000, 'stock' => 60],

            // Kategori 3: Snack / Tambahan
            ['category_id' => 3, 'user_id' => 2, 'sku' => 'HSN-015', 'name' => 'Tahu Walik', 'price' => 10000, 'stock' => 20],
            ['category_id' => 3, 'user_id' => 1, 'sku' => 'HSN-016', 'name' => 'Tempe Mendoan', 'price' => 8000, 'stock' => 25],
            ['category_id' => 3, 'user_id' => 2, 'sku' => 'HSN-017', 'name' => 'Kentang Goreng', 'price' => 12000, 'stock' => 15],
            ['category_id' => 3, 'user_id' => 1, 'sku' => 'HSN-018', 'name' => 'Jamur Crispy', 'price' => 10000, 'stock' => 3],
            ['category_id' => 3, 'user_id' => 2, 'sku' => 'HSN-019', 'name' => 'Kerupuk Kaleng', 'price' => 2000, 'stock' => 50],
        ];

        // Gabungkan semua data untuk di-loop
        $allProducts = array_merge($initialProducts, $extraProducts);

        foreach ($allProducts as $data) {
            // Logika Penentuan Gambar
            if ($data['category_id'] == 1) {
                $imageName = 'ayam.jfif';
            } elseif ($data['category_id'] == 2) {
                $imageName = 'minuman.jfif';
            } else {
                // Kategori 3: Campuran acak antara makanan dan minuman
                $imageName = (rand(0, 1) == 0) ? 'snack.jfif' : 'minuman.jfif';
            }

            Product::create([
                'category_id' => $data['category_id'],
                'user_id'     => $data['user_id'],
                'sku'         => $data['sku'],
                'name'        => $data['name'],
                'description' => $data['description'] ?? ($data['name'] . ' yang dibuat dengan bahan berkualitas.'),
                'original_price' => $data['price'],
                'discount'    => 0,
                'price'       => $data['price'],
                'stock'       => $data['stock'],
                'image'       => 'products/' . $imageName,
            ]);
        }
    }
}