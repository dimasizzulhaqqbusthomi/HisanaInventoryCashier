<?php

namespace Database\Seeders;

use App\Models\CategoryItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategoryItemSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Bahan Baku',
                'description' => 'Tepung, bumbu rahasia, minyak goreng, dan bahan utama lainnya.'
            ],
            [
                'name' => 'Pengemasan',
                'description' => 'Kotak nasi, paper bag, plastik kiloan, dan kertas pembungkus ayam.'
            ],
            [
                'name' => 'Gas & Energi',
                'description' => 'Tabung LPG 12kg dan perlengkapan kompor.'
            ],
            [
                'name' => 'Kebersihan',
                'description' => 'Sabun cuci piring, pembersih lantai, dan tisu toilet.'
            ],
        ];

        foreach ($categories as $cat) {
            CategoryItem::updateOrCreate(
                ['slug' => Str::slug($cat['name'])],
                [
                    'name' => $cat['name'],
                    'description' => $cat['description']
                ]
            );
        }
    }
}