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

        // Ensure every item from 1 to 30 has at least one stock entry
        for ($i = 1; $i <= 30; $i++) {
            $qty = rand(20, 100);
            $pricePerUnit = rand(10000, 50000);

            $entries[] = [
                'reference_code' => 'TRX-IN-' . str_pad($i, 3, '0', STR_PAD_LEFT),
                'item_id' => $i,
                'supplier_id' => rand(1, 8),
                'user_id' => rand(1, 2),
                'quantity' => $qty,
                'total_cost' => $qty * $pricePerUnit,
                'entry_date' => $now->copy()->subDays(rand(1, 30))->subHours(rand(1, 12)),
                'note' => 'Restock otomatis seeder untuk item ' . $i,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        // Add 20 more random entries for variety
        for ($i = 31; $i <= 50; $i++) {
            $qty = rand(10, 50);
            $pricePerUnit = rand(10000, 50000);
            $itemId = rand(1, 30);

            $entries[] = [
                'reference_code' => 'TRX-IN-' . str_pad($i, 3, '0', STR_PAD_LEFT),
                'item_id' => $itemId,
                'supplier_id' => rand(1, 8),
                'user_id' => rand(1, 2),
                'quantity' => $qty,
                'total_cost' => $qty * $pricePerUnit,
                'entry_date' => $now->copy()->subDays(rand(1, 30))->subHours(rand(1, 12)),
                'note' => 'Restock tambahan seeder ' . $i,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        StockEntry::insert($entries);
    }
}