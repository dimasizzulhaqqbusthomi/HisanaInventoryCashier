<?php

use App\Models\StockEntry;
use App\Models\Item;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public $search = '';
    public $date_filter = '';
    
    // State untuk Modal Detail
    public $selectedLog = null;
    public $showDetail = false;

    public function with()
    {
        return [
            'stockLogs' => StockEntry::query()
                ->with(['item', 'supplier', 'user'])
                ->when($this->search, function($query) {
                    $query->where('reference_code', 'like', '%' . $this->search . '%')
                          ->orWhereHas('item', fn($q) => $q->where('name', 'like', '%' . $this->search . '%'));
                })
                ->when($this->date_filter, fn($q) => $q->whereDate('entry_date', $this->date_filter))
                ->latest('entry_date')
                ->paginate(10),
        ];
    }

    public function openDetail($id)
    {
        $this->selectedLog = StockEntry::with(['item', 'supplier', 'user'])->findOrFail($id);
        $this->showDetail = true;
    }

    public function closeDetail()
    {
        $this->showDetail = false;
        $this->selectedLog = null;
    }

    public function render()
    {
        return $this->view()
            ->layout('layouts.app')
            ->title('Histori Stok Masuk | Hisana Telang');
    }
};

?>

<div class="space-y-4">
    {{-- Header Section: Responsif (Stack di Mobile) --}}
    <div class="flex flex-col gap-4">
        {{-- Judul dan Deskripsi --}}
        <div>
            <h1 class="text-2xl md:text-3xl font-bold text-slate-900 tracking-tight">
                Histori Stok Masuk
            </h1>
            <p class="text-sm text-slate-500 font-medium">Log transaksi pengadaan barang masuk ke gudang.</p>
        </div>

        {{-- Row untuk Tombol --}}
        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3">
            {{-- Tombol Export PDF (Desain Putih Outline) --}}
            <a href="{{ route('incomings.export-pdf') }}" target="_blank" 
                class="inline-flex items-center justify-center px-6 py-2.5 bg-white border border-slate-200 text-slate-700 text-xs font-black uppercase tracking-widest rounded-full hover:bg-slate-50 transition-all shadow-sm active:scale-95 group">
                
                <svg class="w-4 h-4 mr-2 text-red-600 transition-transform group-hover:translate-y-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                
                <span>Export PDF</span>
            </a>

            {{-- Tombol Stok Masuk Baru (Merah) --}}
            <a href="{{ route('incomings.create') }}" wire:navigate 
                class="inline-flex items-center justify-center px-6 py-2.5 bg-red-600 text-white text-xs font-bold uppercase tracking-widest rounded-full shadow-lg shadow-red-200 hover:bg-red-700 transition-all active:scale-95">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="3">
                    <path d="M12 4v16m8-8H4" />
                </svg>
                Stok Masuk Baru
            </a>
        </div>
    </div>

    {{-- Filter & Search Bar: Responsif --}}
    <div class="flex flex-col lg:flex-row gap-4 bg-white p-4 md:p-5 rounded-xl border border-slate-100 shadow-sm">
        <div class="relative flex-1 group">
            <span class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                <svg class="h-5 w-5 text-slate-300 group-focus-within:text-red-500 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </span>
            <input wire:model.live.debounce.300ms="search" type="text" class="block w-full pl-12 pr-4 py-3.5 bg-slate-50 border-none text-sm font-semibold rounded-xl focus:ring-2 focus:ring-red-500/20 transition-all placeholder:text-slate-300" placeholder="Cari Kode TRX atau Nama Barang...">
        </div>

        <div class="w-full lg:w-48">
            <input wire:model.live="date_filter" type="date" class="w-full bg-slate-50 border-none text-slate-600 text-sm font-bold rounded-xl focus:ring-2 focus:ring-red-500/20 py-3.5 px-5 transition-all cursor-pointer">
        </div>
    </div>

    {{-- Data Section: Responsive Table --}}
    <div class="bg-white border border-gray-200 rounded-xl overflow-hidden shadow-sm">
        
        {{-- DESKTOP VIEW: Normal Table --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50/50 border-b border-gray-200 text-[11px] font-bold text-gray-400 uppercase tracking-widest">
                        <th class="px-6 py-4">Waktu & Ref</th>
                        <th class="px-6 py-4">Informasi Barang</th>
                        <th class="px-6 py-4">Supplier</th>
                        <th class="px-6 py-4 text-center">Qty Masuk</th>
                        <th class="px-6 py-4 text-right">Total Biaya</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($stockLogs as $log)
                    <tr class="hover:bg-gray-50/50 transition-all">
                        <td class="px-6 py-4">
                            <button wire:click="openDetail({{ $log->id }})" class="text-xs font-mono font-bold text-red-600 hover:underline block mb-1 uppercase">
                                {{ $log->reference_code }}
                            </button>
                            <div class="text-[11px] text-gray-500">{{ $log->entry_date->format('d M Y | H:i') }} WIB</div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm font-bold text-gray-900 leading-tight">{{ $log->item->name }}</div>
                            <div class="text-[10px] text-gray-400 uppercase tracking-tight font-mono">{{ $log->item->sku }}</div>
                        </td>
                        <td class="px-6 py-4 text-xs font-semibold text-gray-700">
                            {{ $log->supplier->name }}
                        </td>
                        <td class="px-6 py-4 text-center">
                            <span class="inline-flex items-center text-sm font-bold text-green-600 bg-green-50 px-3 py-1 rounded-full">
                                +{{ $log->quantity }} <span class="ml-1 text-[10px] font-medium opacity-60">{{ $log->item->unit }}</span>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="text-sm font-bold text-gray-900">Rp {{ number_format($log->total_cost, 0, ',', '.') }}</div>
                            <span class="text-[10px] font-medium text-gray-500">Rata-Rata: Rp {{ $log->quantity > 0 ? number_format($log->total_cost / $log->quantity, 0, ',', '.') : '0' }}</span>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="px-6 py-20 text-center text-gray-300 italic font-medium uppercase text-[10px]">Belum ada data</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- MOBILE VIEW: Card Stack --}}
        <div class="md:hidden divide-y divide-gray-100">
            @forelse($stockLogs as $log)
            <div class="p-5 space-y-4 active:bg-slate-50 transition-colors" wire:click="openDetail({{ $log->id }})">
                <div class="flex justify-between items-start">
                    <div>
                        <div class="text-[10px] font-bold text-red-600 uppercase tracking-widest mb-1">{{ $log->reference_code }}</div>
                        <div class="text-sm font-bold text-slate-900 leading-tight">{{ $log->item->name }}</div>
                    </div>
                    <div class="text-right">
                        <div class="text-[10px] font-bold text-slate-400 uppercase leading-none">{{ $log->entry_date->format('d M Y') }}</div>
                        <div class="text-[10px] font-medium text-slate-300 uppercase leading-none">{{ $log->entry_date->format('H:i') }} WIB</div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="bg-slate-50 p-3 rounded-2xl">
                        <p class="text-[8px] font-bold text-slate-400 uppercase tracking-widest mb-1">Quantity</p>
                        <p class="text-xs font-bold text-green-600">+{{ $log->quantity }} {{ $log->item->unit }}</p>
                    </div>
                    <div class="bg-slate-50 p-3 rounded-2xl">
                        <p class="text-[8px] font-bold text-slate-400 uppercase tracking-widest mb-1">Total Biaya</p>
                        <p class="text-xs font-bold text-slate-900">Rp {{ number_format($log->total_cost, 0, ',', '.') }}</p>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-1">
                    <div class="flex items-center gap-2">
                        <div class="w-6 h-6 rounded-lg bg-slate-100 flex items-center justify-center text-[10px] font-bold text-slate-400">S</div>
                        <span class="text-[11px] font-bold text-slate-500 truncate max-w-[150px]">{{ $log->supplier->name }}</span>
                    </div>
                    <svg class="w-4 h-4 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
            </div>
            @empty
            <div class="px-6 py-20 text-center text-gray-300 italic font-medium uppercase text-[10px]">Belum ada data</div>
            @endforelse
        </div>

        {{-- PAGINATION: Responsif --}}
        @if($stockLogs->hasPages())
        <div class="px-4 md:px-6 py-4 border-t border-gray-100 bg-gray-50/30">
            {{ $stockLogs->links() }}
        </div>
        @endif
    </div>

    {{-- MODAL DETAIL: Tetap Ada & Responsif --}}
    @if($showDetail && $selectedLog)
    @teleport('body')
    <div class="fixed inset-0 z-[999] flex items-center justify-center p-3 md:p-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" wire:click="closeDetail"></div>
        
        <div class="relative bg-white rounded-xl w-full max-w-lg overflow-hidden shadow-2xl animate-in zoom-in duration-200 flex flex-col max-h-[90vh]">
            <div class="bg-red-600 p-6 md:p-8 text-white shrink-0">
                <div class="flex justify-between items-start mb-4">
                    <span class="bg-white/20 px-3 py-1 rounded-lg text-[9px] font-bold uppercase tracking-widest text-white">Detail Log Stok</span>
                    <button wire:click="closeDetail" class="text-white/60 hover:text-white transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <h2 class="text-2xl md:text-3xl font-bold tracking-tight uppercase">{{ $selectedLog->reference_code }}</h2>
                <p class="text-red-100 text-[11px] md:text-sm font-medium">{{ $selectedLog->entry_date->format('l, d F Y | H:i') }} WIB</p>
            </div>

            <div class="p-6 md:p-8 space-y-6 overflow-y-auto">
                <div class="grid grid-cols-2 gap-2">
                    <div class="col-span-2 p-4 bg-slate-50 rounded-xl border border-slate-100">
                        <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-1">Informasi Barang</p>
                        <h4 class="text-base md:text-lg font-bold text-slate-900">{{ $selectedLog->item->name }}</h4>
                        <p class="text-[10px] font-mono text-slate-400">{{ $selectedLog->item->sku }}</p>
                    </div>
                    <div class="p-4 border border-slate-100 rounded-xl">
                        <p class="text-[9px] font-bold text-slate-400 uppercase mb-1 tracking-widest">Supplier</p>
                        <p class="text-xs md:text-sm font-bold text-slate-800">{{ $selectedLog->supplier->name }}</p>
                    </div>
                    <div class="p-4 border border-slate-100 rounded-xl text-right">
                        <p class="text-[9px] font-bold text-slate-400 uppercase mb-1 tracking-widest">Admin</p>
                        <p class="text-xs md:text-sm font-bold text-red-600">{{ $selectedLog->user->name }}</p>
                    </div>
                    <div class="p-4 border border-slate-100 rounded-xl">
                        <p class="text-[9px] font-bold text-slate-400 uppercase mb-1 tracking-widest">Quantity</p>
                        <p class="text-lg md:text-xl font-bold text-green-600">+{{ $selectedLog->quantity }} <span class="text-[10px] text-slate-400">{{ $selectedLog->item->unit }}</span></p>
                    </div>
                    <div class="p-4 border border-slate-100 rounded-xl text-right">
                        <p class="text-[9px] font-bold text-slate-400 uppercase mb-1 tracking-widest">Total Biaya</p>
                        <p class="text-lg md:text-xl font-bold text-slate-900">Rp {{ number_format($selectedLog->total_cost, 0, ',', '.') }}</p>
                    </div>

                    <div class="col-span-2 p-4 bg-red-50/50 rounded-xl border border-red-100 flex justify-between items-center">
                        <p class="text-[9px] font-bold text-red-400 uppercase tracking-widest">Harga Rerata</p>
                        <p class="text-base font-bold text-red-600">Rp {{ $selectedLog->quantity > 0 ? number_format($selectedLog->total_cost / $selectedLog->quantity, 0, ',', '.') : '0' }}</p>
                    </div>
                </div>

                @if($selectedLog->note)
                <div class="p-4 bg-orange-50/50 rounded-xl border border-orange-100">
                    <p class="text-[9px] font-bold text-orange-400 uppercase mb-1 tracking-widest ">Catatan</p>
                    <p class="text-xs text-orange-700 leading-relaxed font-medium">{{ $selectedLog->note }}</p>
                </div>
                @endif

                <button wire:click="closeDetail" class="w-full py-4 bg-slate-100 hover:bg-slate-200 text-slate-600 text-[10px] font-bold uppercase tracking-[0.2em] rounded-2xl transition-all active:scale-[0.98]">Tutup</button>
            </div>
        </div>
    </div>
    @endteleport
    @endif
</div>