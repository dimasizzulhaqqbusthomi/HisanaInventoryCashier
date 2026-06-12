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
    public string $startDate = '';
    public string $endDate   = '';

    public function mount(): void
    {
        $this->startDate = Carbon::now()->startOfMonth()->format('Y-m-d');
        $this->endDate   = Carbon::now()->format('Y-m-d');
    }

    public function resetFilter(): void
    {
        $this->startDate = Carbon::now()->startOfMonth()->format('Y-m-d');
        $this->endDate   = Carbon::now()->format('Y-m-d');
    }

    public function render()
    {
        // 1. Penjualan Hari Ini & Persentase
        $todaySales     = Transaction::whereDate('created_at', Carbon::today())->sum('total_price');
        $yesterdaySales = Transaction::whereDate('created_at', Carbon::yesterday())->sum('total_price');

        $salesDiff = $yesterdaySales > 0
            ? (($todaySales - $yesterdaySales) / $yesterdaySales) * 100
            : 0;

        // 2. Total Transaksi Hari Ini
        $totalTransactions = Transaction::whereDate('created_at', Carbon::today())->count();

        // 3. Arus Kas (Rentang Tanggal)
        $start = $this->startDate ?: Carbon::now()->startOfMonth()->format('Y-m-d');
        $end   = $this->endDate   ?: Carbon::now()->format('Y-m-d');

        $rangeIncome  = Transaction::whereBetween('created_at', [
            Carbon::parse($start)->startOfDay(),
            Carbon::parse($end)->endOfDay(),
        ])->sum('total_price');

        $rangeExpense = StockEntry::whereBetween('entry_date', [
            Carbon::parse($start)->startOfDay(),
            Carbon::parse($end)->endOfDay(),
        ])->sum('total_cost');

        $rangeProfit = $rangeIncome - $rangeExpense;

        // 4. Produk Terlaris
        $topProducts = TransactionDetail::select('product_id', DB::raw('SUM(quantity) as total_sold'))
            ->with(['product' => fn($q) => $q->select('id', 'name', 'stock', 'price')])
            ->groupBy('product_id')
            ->orderByDesc('total_sold')
            ->take(5)
            ->get();

        // 5. Transaksi Terakhir
        $recentTransactions = Transaction::latest()->take(5)->get();

        return view('components.dashboard.index', [
            'todaySales'         => $todaySales,
            'salesDiff'          => $salesDiff,
            'totalTransactions'  => $totalTransactions,
            'rangeIncome'        => $rangeIncome,
            'rangeExpense'       => $rangeExpense,
            'rangeProfit'        => $rangeProfit,
            'topProducts'        => $topProducts,
            'recentTransactions' => $recentTransactions,
        ])
        ->layout('layouts.app')
        ->title('Dashboard Analisis | Hisana Telang');
    }
}

?>

<div class="space-y-5 font-sans text-slate-800">

    {{-- â”€â”€ STAT CARDS â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

        {{-- Penjualan Hari Ini --}}
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-widest mb-3">Penjualan Hari Ini</p>
            <p class="text-2xl font-bold text-slate-900">Rp {{ number_format($todaySales, 0, ',', '.') }}</p>
            <div class="flex items-center gap-1 mt-3">
                @if($salesDiff >= 0)
                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-600 bg-emerald-50 border border-emerald-100 rounded px-2 py-0.5">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 15l7-7 7 7"/></svg>
                        {{ abs(round($salesDiff, 1)) }}%
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-red-600 bg-red-50 border border-red-100 rounded px-2 py-0.5">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
                        {{ abs(round($salesDiff, 1)) }}%
                    </span>
                @endif
                <span class="text-xs text-slate-400">vs kemarin</span>
            </div>
        </div>

        {{-- Total Transaksi --}}
        <div class="bg-white border border-slate-200 rounded-xl p-5">
            <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-widest mb-3">Total Transaksi</p>
            <p class="text-2xl font-bold text-slate-900">{{ $totalTransactions }} <span class="text-base font-normal text-slate-400">transaksi</span></p>
            <p class="text-xs text-slate-400 mt-3">Diproses hari ini</p>
        </div>
    </div>

    {{-- â”€â”€ MAIN CONTENT â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        {{-- Left: Cashflow + Transaksi --}}
        <div class="lg:col-span-2 space-y-5">

            {{-- â”€â”€ CASHFLOW CARD â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ --}}
            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">

                {{-- Card Header --}}
                <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h4 class="text-sm font-bold text-slate-800">Pemasukan & Pengeluaran</h4>
                        <p class="text-[11px] text-slate-400 mt-0.5">
                            {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d M Y') }}
                            &ndash;
                            {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y') }}
                        </p>
                    </div>

                    {{-- Filter Tanggal --}}
                    <div class="flex flex-wrap items-end gap-2">
                        <div>
                            <label class="block text-[10px] font-semibold text-slate-400 uppercase tracking-wider mb-1">Dari</label>
                            <input type="date" wire:model.live="startDate"
                                class="text-xs border border-slate-200 rounded-xl px-3 py-1.5 text-slate-700 bg-slate-50 focus:outline-none focus:ring-1 focus:ring-slate-400" />
                        </div>
                        <div>
                            <label class="block text-[10px] font-semibold text-slate-400 uppercase tracking-wider mb-1">Sampai</label>
                            <input type="date" wire:model.live="endDate"
                                class="text-xs border border-slate-200 rounded-xl px-3 py-1.5 text-slate-700 bg-slate-50 focus:outline-none focus:ring-1 focus:ring-slate-400" />
                        </div>
                        <button wire:click="resetFilter"
                            class="text-xs font-semibold text-slate-500 border border-slate-200 rounded-xl px-3 py-1.5 hover:bg-slate-100 transition bg-slate-50">
                            Reset
                        </button>
                    </div>
                </div>

                {{-- Rows: Pemasukan / Pengeluaran / Laba â”€â”€â”€â”€â”€â”€â”€â”€ --}}
                @php
                    $totalCash  = $rangeIncome + $rangeExpense;
                    $incomePct  = $totalCash > 0 ? ($rangeIncome  / $totalCash) * 100 : 0;
                    $expensePct = $totalCash > 0 ? ($rangeExpense / $totalCash) * 100 : 0;
                @endphp

                {{-- Pemasukan --}}
                <div class="px-6 py-4 border-b border-slate-100">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span class="text-sm font-medium text-slate-600">Pemasukan</span>
                        </div>
                        <span class="text-sm font-bold text-slate-900">Rp {{ number_format($rangeIncome, 0, ',', '.') }}</span>
                    </div>
                    <div class="w-full bg-slate-100 rounded-full h-1.5">
                        <div class="bg-emerald-500 h-1.5 rounded-full transition-all duration-700" style="width: {{ $incomePct }}%"></div>
                    </div>
                </div>

                {{-- Pengeluaran --}}
                <div class="px-6 py-4 border-b border-slate-100">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                            <span class="text-sm font-medium text-slate-600">Pengeluaran Stok</span>
                        </div>
                        <span class="text-sm font-bold text-slate-900">Rp {{ number_format($rangeExpense, 0, ',', '.') }}</span>
                    </div>
                    <div class="w-full bg-slate-100 rounded-full h-1.5">
                        <div class="bg-rose-500 h-1.5 rounded-full transition-all duration-700" style="width: {{ $expensePct }}%"></div>
                    </div>
                </div>

                {{-- Laba / Rugi Bersih --}}
                <div class="px-6 py-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full {{ $rangeProfit >= 0 ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                            <span class="text-sm font-semibold text-slate-700">
                                {{ $rangeProfit >= 0 ? 'Laba Bersih' : 'Rugi Bersih' }}
                            </span>
                        </div>
                        <span class="text-base font-bold {{ $rangeProfit >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                            @if($rangeProfit < 0)-@endif Rp {{ number_format(abs($rangeProfit), 0, ',', '.') }}
                        </span>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1 ml-4">
                        {{ $rangeProfit >= 0 ? 'Pemasukan melebihi pengeluaran pada periode ini' : 'Pengeluaran melebihi pemasukan pada periode ini' }}
                    </p>
                </div>
            </div>

            {{-- â”€â”€ TRANSAKSI TERBARU â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ --}}
            <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h4 class="text-sm font-bold text-slate-800">Transaksi Terbaru</h4>
                    <a href="/transaksi" class="text-xs font-semibold text-slate-500 hover:text-slate-800 transition">Lihat Semua</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse($recentTransactions as $trx)
                    <div class="px-6 py-3.5 flex items-center justify-between hover:bg-slate-50 transition">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-xl bg-slate-100 flex items-center justify-center text-[10px] font-bold text-slate-400">
                                TRX
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-slate-800">{{ $trx->invoice_number }}</p>
                                <p class="text-[11px] text-slate-400">{{ $trx->created_at->diffForHumans() }}</p>
                            </div>
                        </div>
                        <p class="text-sm font-bold text-emerald-600">Rp {{ number_format($trx->total_price, 0, ',', '.') }}</p>
                    </div>
                    @empty
                    <div class="px-6 py-10 text-center text-slate-400 text-sm">Belum ada transaksi hari ini</div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- â”€â”€ PRODUK TERLARIS â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€â”€ --}}
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h4 class="text-sm font-bold text-slate-800">Produk Terlaris</h4>
                <p class="text-[11px] text-slate-400 mt-0.5">Berdasarkan total kuantitas terjual</p>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach($topProducts as $tp)
                <div class="px-6 py-4 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-bold text-slate-300 w-5">{{ $loop->iteration }}</span>
                        <div>
                            <p class="text-sm font-semibold text-slate-800">{{ $tp->product->name }}</p>
                            <p class="text-[11px] text-slate-400">Stok tersisa: {{ $tp->product->stock }}</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="text-sm font-bold text-slate-800">{{ $tp->total_sold }} <span class="text-slate-400 font-normal text-xs">terjual</span></p>
                        <p class="text-[11px] text-slate-400">Rp {{ number_format($tp->product->price, 0, ',', '.') }}</p>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

