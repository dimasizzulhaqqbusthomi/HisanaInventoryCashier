<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\StockEntry;
use Mpdf\Mpdf;

class ReportController extends Controller
{
    public function TransactionPrint($start, $end)
    {
        // 1. Ambil Data
        $transactions = Transaction::with(['user', 'details.product'])
            ->whereBetween('created_at', [$start . ' 00:00:00', $end . ' 23:59:59'])
            ->latest()
            ->get();

        $totalRevenue = $transactions->sum('total_price');

        // 2. Render HTML ke View
        $html = view('reports.transactions', [
            'transactions' => $transactions,
            'total' => $totalRevenue,
            'start' => $start,
            'end' => $end
        ])->render();

        // 3. Konfigurasi mPDF
        $mpdf = new Mpdf([
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 15,
            'margin_bottom' => 15,
            'format' => 'A4-P',
        ]);

        $mpdf->SetTitle('Laporan Transaksi Hisana Telang');
        $mpdf->WriteHTML($html);

        // 4. Output ke Browser
        return response($mpdf->Output('Laporan_Hisana.pdf', 'I'))
            ->header('Content-Type', 'application/pdf');
    }

    public function ProductPrint()
    {
        // Ambil semua produk beserta kategorinya
        $products = Product::with('category')->orderBy('category_id')->get();
        $totalStock = $products->sum('stock');
        $totalValue = $products->sum(fn($p) => $p->price * $p->stock);

        $html = view('reports.products', [
            'products' => $products,
            'totalStock' => $totalStock,
            'totalValue' => $totalValue,
            'date' => now()->format('d F Y H:i') 
        ])->render();

        $mpdf = new Mpdf([
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 15,
            'margin_bottom' => 15,
            'format' => 'A4-P'
        ]);

        $mpdf->SetTitle('Katalog Produk Hisana Telang');
        $mpdf->WriteHTML($html);

        return response($mpdf->Output('Katalog_Produk_Hisana.pdf', 'I'))
            ->header('Content-Type', 'application/pdf');
    }

    public function ItemPrint()
    {
        $items = Item::with(['supplier', 'category'])->get();

        $html = view('reports.items', [
            'items' => $items,
            'date' => now()->format('d F Y H:i') 
        ])->render();

        $mpdf = new Mpdf([
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 15,
            'margin_bottom' => 15,
            'format' => 'A4-P',
        ]);

        $mpdf->SetTitle('Laporan Inventaris Barang');
        $mpdf->WriteHTML($html);

        return response($mpdf->Output('Laporan_Barang_Hisana.pdf', 'I'))
            ->header('Content-Type', 'application/pdf');
    }

    public function SupplierPrint()
    {
        $suppliers = Supplier::all();

        $html = view('reports.suppliers', [
            'suppliers' => $suppliers,
            'date' => now()->format('d F Y H:i') 
        ])->render();

        $mpdf = new Mpdf([
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 15,
            'margin_bottom' => 15,
            'format' => 'A4-P' // Portrait
        ]);

        $mpdf->SetTitle('Daftar Supplier Hisana Telang');
        $mpdf->WriteHTML($html);

        return response($mpdf->Output('Daftar_Supplier_Hisana.pdf', 'I'))
            ->header('Content-Type', 'application/pdf');
    }

    public function StokInPrint()
    {
        // Mengambil data dari tabel stock_entries sesuai ERD
        $logs = StockEntry::with(['item', 'supplier', 'user'])->latest()->get();

        $html = view('reports.incoming_stocks', [
            'logs' => $logs,
            'date' => now()->format('d F Y H:i') 
        ])->render();

        $mpdf = new Mpdf([
            'margin_left' => 10,
            'margin_right' => 10,
            'margin_top' => 15,
            'margin_bottom' => 15,
            'format' => 'A4-P' // Portrait
        ]);

        $mpdf->SetTitle('Histori Stok Masuk Hisana Telang');
        $mpdf->WriteHTML($html);

        return response($mpdf->Output('Histori_Stok_Masuk.pdf', 'I'))
            ->header('Content-Type', 'application/pdf');
    }
}
