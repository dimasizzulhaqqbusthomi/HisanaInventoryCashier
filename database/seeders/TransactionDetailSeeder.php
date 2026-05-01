<?php

namespace Database\Seeders;

use App\Models\Transaction;
use App\Models\Product;
use App\Models\TransactionDetail;
use Illuminate\Database\Seeder;

class TransactionDetailSeeder extends Seeder
{
    public function run(): void
    {
        $transactions = Transaction::all();
        $products = Product::all();

        if ($products->count() < 3) {
            $this->command->error("Pastikan ProductSeeder dijalankan terlebih dahulu dengan minimal 3 produk.");
            return;
        }

        foreach ($transactions as $trx) {
            // Ambil 3 produk acak untuk setiap transaksi
            $randomProducts = $products->random(3);
            $newTotal = 0;

            foreach ($randomProducts as $product) {
                $qty = rand(1, 2);
                $subtotal = $product->price * $qty;
                $newTotal += $subtotal;

                TransactionDetail::create([
                    'transaction_id' => $trx->id,
                    'product_id' => $product->id,
                    'quantity' => $qty,
                    'price' => $product->price,
                    'subtotal' => $subtotal,
                ]);
            }

            // Update total_price di tabel transaksi agar sinkron dengan detailnya
            $pay = ceil($newTotal / 5000) * 5000; 
            $trx->update([
                'total_price' => $newTotal,
                'pay_amount' => $pay,
                'change_amount' => $pay - $newTotal,
            ]);
        }
    }
}