<?php

namespace Database\Seeders;

use App\Models\Transaction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class TransactionSeeder extends Seeder
{
    public function run(): void
    {
        $transactions = [];
        
        for ($i = 1; $i <= 30; $i++) {
            $total = rand(30000, 80000); // Estimasi harga 3 produk
            $pay = ceil($total / 10000) * 10000; // Pembulatan bayar ke kelipatan 10rb
            
            $transactions[] = [
                'invoice_number' => 'INV-20260501-' . str_pad($i, 3, '0', STR_PAD_LEFT),
                'user_id' => ($i % 2 == 0) ? 2 : 1, // Bergantian antara user 1 dan 2
                'total_price' => $total,
                'pay_amount' => $pay,
                'change_amount' => $pay - $total,
                'created_at' => Carbon::now()->subHours(15 - $i),
            ];
        }

        foreach ($transactions as $trx) {
            Transaction::create($trx);
        }
    }
}