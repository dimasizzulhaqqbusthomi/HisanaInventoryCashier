<?php

namespace App\Livewire;

use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\StockEntry;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

new class extends Component
{
    public function render()
    {
        // 1. Penjualan Hari Ini & Persentase (Dibanding kemarin)
        $todaySales = Transaction::whereDate('created_at', Carbon::today())->sum('total_price');
        $yesterdaySales = Transaction::whereDate('created_at', Carbon::yesterday())->sum('total_price');
        
        $salesDiff = $yesterdaySales > 0 
            ? (($todaySales - $yesterdaySales) / $yesterdaySales) * 100 
            : 0;

        // 2. Total Transaksi Hari Ini
        $totalTransactions = Transaction::whereDate('created_at', Carbon::today())->count();

        // 3. Arus Kas (Bulan Ini)
        $monthlyIncome = Transaction::whereMonth('created_at', Carbon::now()->month)->sum('total_price');
        $monthlyExpense = StockEntry::whereMonth('entry_date', Carbon::now()->month)->sum('total_cost');

        // 4. Produk Terlaris (Ranking berdasarkan total kuantitas terjual)
        $topProducts = TransactionDetail::select('product_id', DB::raw('SUM(quantity) as total_sold'))
            ->with(['product' => fn($q) => $q->select('id', 'name', 'stock', 'price')])
            ->groupBy('product_id')
            ->orderByDesc('total_sold')
            ->take(5)
            ->get();

        // 5. Transaksi Terakhir
        $recentTransactions = Transaction::latest()->take(5)->get();

        return view('components.dashboard.index', [
            'todaySales' => $todaySales,
            'salesDiff' => $salesDiff,
            'totalTransactions' => $totalTransactions,
            'monthlyIncome' => $monthlyIncome,
            'monthlyExpense' => $monthlyExpense,
            'topProducts' => $topProducts,
            'recentTransactions' => $recentTransactions,
        ])
        ->layout('layouts.app')
        ->title('Dashboard Analisis | Hisana Telang');
    }
}

?>

<div class="space-y-4 font-sans">
    {{-- Header Stat Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        {{-- Card Penjualan --}}
        <div class="bg-white p-6 rounded-xl border border-slate-100 shadow-sm transition hover:shadow-md">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">Penjualan Hari Ini</p>
                    <h3 class="text-2xl font-bold text-slate-900 mt-1">Rp {{ number_format($todaySales, 0, ',', '.') }}</h3>
                </div>
                <div class="p-3 bg-red-50 rounded-xl text-red-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" /></svg>
                </div>
            </div>
            <p class="text-xs font-bold mt-4 flex items-center {{ $salesDiff >= 0 ? 'text-green-600' : 'text-red-600' }}">
                @if($salesDiff >= 0)
                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M5 15l7-7 7 7" stroke-width="3"/></svg>
                @else
                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M19 9l-7 7-7-7" stroke-width="3"/></svg>
                @endif
                {{ abs(round($salesDiff, 1)) }}% dibanding kemarin
            </p>
        </div>

        {{-- Card Transaksi --}}
        <div class="bg-white p-6 rounded-xl border border-slate-100 shadow-sm">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">Total Transaksi</p>
                    <h3 class="text-2xl font-bold text-slate-900 mt-1">{{ $totalTransactions }}</h3>
                </div>
                <div class="p-3 bg-blue-50 rounded-xl text-blue-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" /></svg>
                </div>
            </div>
            <p class="text-xs text-slate-400 font-medium mt-4">Pesanan diproses hari ini</p>
        </div>
    </div>

    {{-- Main Analytics --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        {{-- Left Column: Cashflow & Last Trans --}}
        <div class="lg:col-span-2 space-y-5">
            {{-- Arus Kas --}}
            <div class="bg-white p-8 rounded-xl border border-slate-100 shadow-sm">
                <h4 class="text-lg font-bold text-slate-900 mb-4">Pemasukan Penjualan dan Pengeluaran Stok</h4>
                
                <div class="space-y-6">
                    @php
                        $totalCash = $monthlyIncome + $monthlyExpense;
                        $incomePct = $totalCash > 0 ? ($monthlyIncome / $totalCash) * 100 : 0;
                        $expensePct = $totalCash > 0 ? ($monthlyExpense / $totalCash) * 100 : 0;
                    @endphp
                    <div>
                        <div class="flex justify-between mb-2">
                            <span class="text-sm font-bold text-slate-600 flex items-center">
                                <span class="w-3 h-3 rounded-full bg-green-500 mr-2"></span> Pemasukan
                            </span>
                            <span class="text-sm font-black text-slate-900">Rp {{ number_format($monthlyIncome, 0, ',', '.') }}</span>
                        </div>
                        <div class="w-full bg-slate-100 rounded-full h-3">
                            <div class="bg-green-500 h-3 rounded-full transition-all duration-1000" style="width: {{ $incomePct }}%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between mb-2">
                            <span class="text-sm font-bold text-slate-600 flex items-center">
                                <span class="w-3 h-3 rounded-full bg-red-500 mr-2"></span> Pengeluaran (Bahan Baku)
                            </span>
                            <span class="text-sm font-black text-slate-900">Rp {{ number_format($monthlyExpense, 0, ',', '.') }}</span>
                        </div>
                        <div class="w-full bg-slate-100 rounded-full h-3">
                            <div class="bg-red-500 h-3 rounded-full transition-all duration-1000" style="width: {{ $expensePct }}%"></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Transaksi Terakhir --}}
            <div class="bg-white rounded-xl border border-slate-100 shadow-sm overflow-hidden">
                <div class="p-6 border-b border-slate-50 flex justify-between items-center bg-slate-50/50">
                    <h4 class="text-md font-black text-slate-900 tracking-tighter">Transaksi Terbaru</h4>
                    <a href="/transaksi" class="text-xs font-black text-red-600 hover:underline">Semua</a>
                </div>
                <div class="divide-y divide-slate-50">
                    @forelse($recentTransactions as $trx)
                    <div class="p-5 flex items-center justify-between hover:bg-slate-50 transition">
                        <div class="flex items-center">
                            <div class="w-12 h-12 rounded-xl bg-white border border-slate-100 shadow-sm flex items-center justify-center font-black text-xs text-slate-400">
                                TRX
                            </div>
                            <div class="ml-4">
                                <p class="text-sm font-black text-slate-900">{{ $trx->invoice_number }}</p>
                                <p class="text-[10px] text-slate-400 font-semibold tracking-widest mt-0.5">{{ $trx->created_at->diffForHumans() }}</p>
                            </div>
                        </div>
                        <p class="text-sm font-black text-green-600">Rp {{ number_format($trx->total_price, 0, ',', '.') }}</p>
                    </div>
                    @empty
                    <div class="p-10 text-center text-slate-400 text-sm">Belum ada transaksi hari ini</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Right Column: Top Products --}}
        <div class="bg-white p-8 rounded-xl border border-slate-100 shadow-sm">
            <div class="flex items-center justify-between mb-8">
                <h4 class="text-lg font-bold text-slate-900">Produk Terlaris</h4>
            </div>

            <div class="space-y-7">
                @foreach($topProducts as $tp)
                <div class="flex items-center justify-between group">
                    <div class="flex items-center">
                        <span class="text-xs font-semibold text-slate-300 w-6">#{{ $loop->iteration }}</span>
                        <div class="ml-2">
                            <p class="text-sm font-semibold text-slate-900 group-hover:text-red-600 transition tracking-tighter">
                                {{ $tp->product->name }}
                            </p>
                            <p class="text-[10px] text-slate-400 font-semibold tracking-widest">
                                Sisa Stok: {{ $tp->product->stock }}
                            </p>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="text-xs font-semibold text-slate-900">{{ $tp->total_sold }} <span class="text-slate-400 font-bold">Terjual</span></p>
                        <p class="text-[10px] text-slate-400 font-bold">Rp {{ number_format($tp->product->price, 0, ',', '.') }}</p>
                    </div>
                </div>
                @endforeach
            </div>

            <div class="mt-10 p-4 bg-slate-50 rounded-xl border border-dashed border-slate-200">
                <p class="text-[10px] text-slate-500 font-bold uppercase leading-relaxed text-center">
                    Analisis dihitung berdasarkan akumulasi kuantitas pada tabel transaction details
                </p>
            </div>
        </div>
    </div>
</div>