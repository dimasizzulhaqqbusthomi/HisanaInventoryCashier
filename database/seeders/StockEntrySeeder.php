<?php

namespace Database\Seeders;

use App\Models\StockEntry;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class StockEntrySeeder extends Seeder
{
    public function run(): void
    {
        $entries = [];
        $now = Carbon::now();

        for ($i = 1; $i <= 30; $i++) {
            $qty = rand(5, 50);
            $pricePerUnit = rand(10000, 50000);

            $entries[] = [
                'reference_code' => 'TRX-IN-' . str_pad($i, 3, '0', STR_PAD_LEFT),
                'item_id' => rand(1, 30),      // Mengacu pada 30 item di atas
                'supplier_id' => rand(1, 8),   // Supplier 1-8
                'user_id' => rand(1, 2),       // User 1-2
                'quantity' => $qty,
                'total_cost' => $qty * $pricePerUnit,
                'entry_date' => $now->copy()->subDays(rand(1, 30))->subHours(rand(1, 12)),
                'note' => 'Restock otomatis data seeder ' . $i,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        // Menggunakan insert() untuk performa lebih cepat pada 30 data
        StockEntry::insert($entries);
    }
}