<?php

namespace Database\Seeders;

use App\Models\Item;
use Illuminate\Database\Seeder;

class ItemSeeder extends Seeder
{
    public function run(): void
    {
        $units = ['Kg', 'Jerigen', 'Pcs', 'Pack', 'Liter', 'Roll'];
        
        // Daftar nama barang yang realistis untuk operasional
        $inventoryNames = [
            // Kategori Bahan Baku (Seringnya Category ID 1)
            'Minyak Goreng Padat', 'Tepung Terigu Protein Tinggi', 'Bumbu Marinasi Pedas', 
            'Bumbu Marinasi Original', 'Saus Sambal Sachet', 'Saus Tomat Sachet', 
            'Bawang Putih Bubuk', 'Lada Putih Bubuk', 'Garam Halus', 'Gula Pasir Kristal',
            
            // Kategori Pengemasan (Seringnya Category ID 2)
            'Paper Bag Kecil', 'Paper Bag Besar', 'Kotak Nasi Box', 'Kertas Pembungkus Ayam', 
            'Plastik Kresek HDPE', 'Stiker Label Segel', 'Sedotan Tekuk Higienis', 
            'Cup Plastik 16oz', 'Tutup Cup Datar', 'Tissue Makan Wajah',
            
            // Kategori Kebersihan/Lainnya (Seringnya Category ID 3)
            'Sabun Cuci Piring Liquid', 'Cairan Pembersih Lantai', 'Spons Cuci Piring', 
            'Sarung Tangan Plastik', 'Masker Sensi 3-Ply', 'Apron Plastik Sekali Pakai',
            'Gas LPG 12Kg', 'Kain Lap Microfiber', 'Sapu Ijuk Standar', 'Pengki Plastik'
        ];

        $items = [];

        foreach ($inventoryNames as $index => $name) {
            $i = $index + 1;
            
            // Logika penentuan kategori berdasarkan index
            if ($i <= 10) $catId = 1;      // Bahan Baku
            elseif ($i <= 15) $catId = 2;  // Pengemasan
            elseif ($i <= 20) $catId = 3;  // Kebersihan/Lainnya
            else $catId = 4;               // Kategori Lainnya

            // Penentuan nama gambar barang1.jfif sampai barang3.jfif secara acak
            $randomImage = 'barang' . rand(1, 3) . '.jfif';

            $items[] = [
                'category_item_id' => $catId,
                'supplier_id'      => rand(1, 8),
                'user_id'          => rand(1, 2),
                'sku'              => 'BRG-' . str_pad($i, 4, '0', STR_PAD_LEFT),
                'name'             => $name,
                'image'            => 'items/' . $randomImage, // Menambahkan kolom image sesuai permintaan
                'stock'            => rand(10, 500),
                'unit'             => $units[array_rand($units)],
                'description'      => 'Keperluan operasional untuk ' . $name,
                'is_active'        => true,
                'created_at'       => now(),
                'updated_at'       => now(),
            ];
        }

        Item::insert($items);
    }
}