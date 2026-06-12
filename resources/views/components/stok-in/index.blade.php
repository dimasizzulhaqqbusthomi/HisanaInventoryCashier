<?php

use App\Models\StockEntry;
use App\Models\Item;
use App\Models\Supplier;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\DB;

new class extends Component {
    use WithPagination;

    public $search = '';
    public $date_filter = '';
    
    // State untuk Modal Detail
    public $selectedLog = null;
    public $showDetail = false;

    // State untuk Modal Edit
    public $editingLog = null;
    public $showEdit = false;
    public $edit_quantity;
    public $edit_total_cost;
    public $edit_supplier_id;
    public $edit_entry_date;
    public $edit_note;
    public $edit_unit;

    // State untuk Modal Delete
    public $deletingLog = null;
    public $showDeleteConfirmation = false;

    // State untuk Modal Export PDF
    public $showReportModal = false;
    public $startDate = '';
    public $endDate = '';

    public function openReportModal()
    {
        $this->startDate = date('Y-m-01');
        $this->endDate   = date('Y-m-d');
        $this->showReportModal = true;
    }

    public function generateReport()
    {
        $this->validate([
            'startDate' => 'required|date',
            'endDate'   => 'required|date|after_or_equal:startDate',
        ]);

        $this->dispatch('open-pdf-tab', [
            'url' => route('incomings.export-pdf', [
                'start' => $this->startDate,
                'end'   => $this->endDate,
            ])
        ]);

        $this->showReportModal = false;
    }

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

    public function openEdit($id)
    {
        $this->editingLog = StockEntry::with('item')->findOrFail($id);
        $this->edit_quantity    = $this->editingLog->quantity;
        $this->edit_total_cost  = $this->editingLog->total_cost;
        $this->edit_supplier_id = $this->editingLog->supplier_id;
        $this->edit_entry_date  = $this->editingLog->entry_date->format('Y-m-d\TH:i');
        $this->edit_note        = $this->editingLog->note;
        $this->edit_unit        = $this->editingLog->item->unit;
        $this->showEdit = true;
    }

    public function closeEdit()
    {
        $this->showEdit = false;
        $this->editingLog = null;
        $this->reset(['edit_quantity', 'edit_total_cost', 'edit_supplier_id', 'edit_entry_date', 'edit_note', 'edit_unit']);
    }

    public function updateStockLog()
    {
        $this->validate([
            'edit_quantity'    => 'required|integer|min:0',
            'edit_total_cost'  => 'required|numeric|min:0',
            'edit_supplier_id' => 'required|exists:suppliers,id',
            'edit_entry_date'  => 'required',
            'edit_unit'        => 'required|string|in:Kg,Liter,Pcs,Box,Tabung,Pack,Gram,Lusin,Karung,Botol',
            'edit_note'        => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $log  = StockEntry::findOrFail($this->editingLog->id);
            $item = $log->item;

            // Hitung perbedaan qty untuk update stok barang
            $oldQty = $log->quantity;
            $newQty = (int) $this->edit_quantity;
            $diff   = $newQty - $oldQty;

            // Cek apakah perubahan ini membuat stok barang menjadi negatif
            if ($item->stock + $diff < 0) {
                session()->flash('modal_error', 'Stok barang tidak mencukupi untuk dikurangi (Stok saat ini: ' . $item->stock . ' ' . $item->unit . ', akan dikurangi: ' . abs($diff) . ').');
                DB::rollBack();
                return;
            }

            // Update stok & unit barang di tabel items
            $item->stock       += $diff;
            $item->unit         = $this->edit_unit;
            $item->supplier_id  = $this->edit_supplier_id;
            $item->save();

            // Update log stok masuk
            $log->update([
                'quantity'    => $newQty,
                'total_cost'  => $this->edit_total_cost,
                'supplier_id' => $this->edit_supplier_id,
                'entry_date'  => $this->edit_entry_date,
                'note'        => $this->edit_note,
            ]);

            DB::commit();

            session()->flash('success', 'Histori stok masuk berhasil diperbarui.');
            $this->closeEdit();
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('modal_error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function confirmDelete($id)
    {
        $this->deletingLog = StockEntry::with('item')->findOrFail($id);
        $this->showDeleteConfirmation = true;
    }

    public function deleteStockLog()
    {
        try {
            DB::beginTransaction();

            $log  = StockEntry::findOrFail($this->deletingLog->id);
            $item = $log->item;

            // Kurangi stok barang (set ke 0 jika stok kurang dari qty log)
            $item->stock = max(0, $item->stock - $log->quantity);
            $item->save();

            $log->delete();

            DB::commit();

            session()->flash('success', 'Histori stok masuk berhasil dihapus dan stok barang telah disesuaikan.');
            $this->showDeleteConfirmation = false;
            $this->deletingLog = null;
        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', 'Terjadi kesalahan saat menghapus: ' . $e->getMessage());
            $this->showDeleteConfirmation = false;
            $this->deletingLog = null;
        }
    }

    // Hapus hanya log-nya saja, tanpa menyentuh stok barang
    public function deleteLogOnly()
    {
        try {
            $log = StockEntry::findOrFail($this->deletingLog->id);
            $log->delete();

            session()->flash('success', 'Log stok masuk berhasil dihapus (stok barang tidak diubah).');
            $this->showDeleteConfirmation = false;
            $this->deletingLog = null;
        } catch (\Exception $e) {
            session()->flash('error', 'Terjadi kesalahan: ' . $e->getMessage());
            $this->showDeleteConfirmation = false;
            $this->deletingLog = null;
        }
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
            {{-- Tombol Export PDF dengan modal --}}
            <button wire:click="openReportModal"
                class="inline-flex items-center justify-center px-6 py-2.5 bg-white border border-slate-200 text-slate-700 text-xs font-black uppercase tracking-widest rounded-full hover:bg-slate-50 transition-all shadow-sm active:scale-95 group">
                <svg class="w-4 h-4 mr-2 text-red-600 transition-transform group-hover:translate-y-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                <span>Export PDF</span>
            </button>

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

    {{-- Flash Message --}}
    @if (session()->has('success'))
        <div class="p-4 text-sm text-green-700 bg-green-50 rounded-xl border border-green-100 shadow-sm">
            {{ session('success') }}
        </div>
    @endif

    @if (session()->has('error'))
        <div class="p-4 text-sm text-red-700 bg-red-50 rounded-xl border border-red-100 shadow-sm">
            {{ session('error') }}
        </div>
    @endif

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
                        <th class="px-6 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($stockLogs as $log)
                    <tr class="hover:bg-gray-50/50 transition-all">
                        <td class="px-6 py-4">
                            <button wire:click="openDetail({{ $log->id }})" class="text-xs font-mono font-bold text-red-600 hover:underline block mb-1 uppercase text-left">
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
                        <td class="px-6 py-4 text-right">
                            <div class="flex justify-end gap-2 items-center">
                                <button wire:click="openEdit({{ $log->id }})" class="p-2 text-slate-400 hover:text-blue-600 hover:bg-blue-50 rounded-xl transition-all shadow-sm bg-white border border-slate-100">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                </button>
                                <button wire:click="confirmDelete({{ $log->id }})" class="p-2 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-xl transition-all shadow-sm bg-white border border-slate-100">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                </button>
                            </div>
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

                <div class="flex items-center justify-between pt-1" wire:click.stop>
                    <div class="flex items-center gap-2">
                        <div class="w-6 h-6 rounded-lg bg-slate-100 flex items-center justify-center text-[10px] font-bold text-slate-400">S</div>
                        <span class="text-[11px] font-bold text-slate-500 truncate max-w-[100px]">{{ $log->supplier->name }}</span>
                    </div>
                    <div class="flex gap-2">
                        <button wire:click.stop="openEdit({{ $log->id }})" class="p-2 text-blue-600 bg-blue-50 rounded-xl active:scale-95 transition-all">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                        </button>
                        <button wire:click.stop="confirmDelete({{ $log->id }})" class="p-2 text-red-600 bg-red-50 rounded-xl active:scale-95 transition-all">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                        </button>
                    </div>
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
    @endif

    {{-- MODAL EDIT: Rapi & Premium --}}
    @if($showEdit && $editingLog)
    @teleport('body')
    <div class="fixed inset-0 z-[999] flex items-center justify-center p-3 md:p-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" wire:click="closeEdit"></div>
        
        <form wire:submit="updateStockLog" class="relative bg-white rounded-xl w-full max-w-lg overflow-hidden shadow-2xl animate-in zoom-in duration-200 flex flex-col max-h-[90vh]">
            <div class="bg-blue-600 p-6 md:p-8 text-white shrink-0">
                <div class="flex justify-between items-start mb-4">
                    <span class="bg-white/20 px-3 py-1 rounded-lg text-[9px] font-bold uppercase tracking-widest text-white">Edit Log Stok Masuk</span>
                    <button type="button" wire:click="closeEdit" class="text-white/60 hover:text-white transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <h2 class="text-2xl md:text-3xl font-bold tracking-tight uppercase">{{ $editingLog->reference_code }}</h2>
                <p class="text-blue-100 text-[11px] md:text-sm font-medium">Barang: {{ $editingLog->item->name }}</p>
            </div>

            <div class="p-6 md:p-8 space-y-4 overflow-y-auto">
                @if (session()->has('modal_error'))
                    <div class="p-4 bg-red-50 border border-red-200 text-red-600 rounded-xl text-xs font-bold uppercase tracking-wide">
                        {{ session('modal_error') }}
                    </div>
                @endif

                <div class="grid grid-cols-2 gap-4">

                    {{-- Quantity + Unit (satu baris) --}}
                    <div class="col-span-2 space-y-2">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Quantity & Satuan Unit</label>
                        <div class="flex gap-2">
                            <input type="number" wire:model="edit_quantity" min="0"
                                class="flex-1 bg-slate-50 border-none rounded-xl focus:ring-2 focus:ring-blue-500/20 py-3 px-4 font-bold text-slate-900 transition-all text-sm"
                                placeholder="0">
                            <select wire:model="edit_unit"
                                class="w-28 bg-slate-50 border-none rounded-xl focus:ring-2 focus:ring-blue-500/20 py-3 px-3 font-bold text-slate-700 transition-all cursor-pointer text-sm">
                                <option value="Kg">Kg</option>
                                <option value="Gram">Gram</option>
                                <option value="Liter">Liter</option>
                                <option value="Pcs">Pcs</option>
                                <option value="Box">Box</option>
                                <option value="Pack">Pack</option>
                                <option value="Tabung">Tabung</option>
                                <option value="Lusin">Lusin</option>
                                <option value="Karung">Karung</option>
                                <option value="Botol">Botol</option>
                            </select>
                        </div>
                        @error('edit_quantity') <span class="text-red-500 text-[9px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                        @error('edit_unit') <span class="text-red-500 text-[9px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                    </div>

                    {{-- Total Biaya --}}
                    <div class="col-span-2 sm:col-span-1 space-y-2">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Total Biaya (Rp)</label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-xs font-black text-slate-300">Rp</span>
                            <input type="number" wire:model="edit_total_cost" min="0"
                                class="w-full bg-slate-50 border-none rounded-xl focus:ring-2 focus:ring-blue-500/20 py-3 pl-10 pr-4 font-bold text-red-600 transition-all text-sm"
                                placeholder="0">
                        </div>
                        @error('edit_total_cost') <span class="text-red-500 text-[9px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                    </div>

                    {{-- Harga per Unit (computed, readonly) --}}
                    <div class="col-span-2 sm:col-span-1 space-y-2">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Harga / Unit (otomatis)</label>
                        <div class="bg-slate-50 rounded-xl py-3 px-4 flex items-center gap-2">
                            <span class="text-xs font-black text-slate-300">Rp</span>
                            <span class="text-sm font-bold text-slate-500">
                                @if((int)$edit_quantity > 0)
                                    {{ number_format((float)$edit_total_cost / (int)$edit_quantity, 0, ',', '.') }}
                                @else
                                    —
                                @endif
                            </span>
                            <span class="text-[10px] font-bold text-slate-300 uppercase">/ {{ $edit_unit ?: $editingLog->item->unit }}</span>
                        </div>
                    </div>

                    {{-- Supplier --}}
                    <div class="col-span-2 space-y-2">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Supplier / Pemasok</label>
                        <select wire:model="edit_supplier_id"
                            class="w-full bg-slate-50 border-none rounded-xl focus:ring-2 focus:ring-blue-500/20 py-3 px-4 font-semibold text-slate-600 transition-all cursor-pointer text-sm">
                            @foreach(Supplier::orderBy('name')->get() as $sup)
                                <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                            @endforeach
                        </select>
                        @error('edit_supplier_id') <span class="text-red-500 text-[9px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                    </div>

                    {{-- Waktu Masuk --}}
                    <div class="col-span-2 space-y-2">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Waktu Masuk</label>
                        <input type="datetime-local" wire:model="edit_entry_date"
                            class="w-full bg-slate-50 border-none rounded-xl focus:ring-2 focus:ring-blue-500/20 py-3 px-4 font-semibold text-slate-600 transition-all cursor-pointer text-sm">
                        @error('edit_entry_date') <span class="text-red-500 text-[9px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                    </div>

                    {{-- Catatan --}}
                    <div class="col-span-2 space-y-2">
                        <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Keterangan / Catatan</label>
                        <textarea wire:model="edit_note" rows="2"
                            class="w-full bg-slate-50 border-none rounded-xl focus:ring-2 focus:ring-blue-500/20 py-3 px-4 font-semibold text-slate-900 transition-all resize-none text-sm"
                            placeholder="Tambahkan catatan jika perlu..."></textarea>
                        @error('edit_note') <span class="text-red-500 text-[9px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row gap-3 pt-2">
                    <button type="submit"
                        class="flex-1 py-4 bg-blue-600 hover:bg-blue-700 text-white text-[10px] font-bold uppercase tracking-[0.2em] rounded-2xl transition-all active:scale-[0.98] shadow-lg shadow-blue-200">
                        <span wire:loading.remove wire:target="updateStockLog">Simpan Perubahan</span>
                        <span wire:loading wire:target="updateStockLog">
                            <svg class="animate-spin h-4 w-4 mx-auto text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                        </span>
                    </button>
                    <button type="button" wire:click="closeEdit"
                        class="flex-1 py-4 bg-slate-100 hover:bg-slate-200 text-slate-600 text-[10px] font-bold uppercase tracking-[0.2em] rounded-2xl transition-all active:scale-[0.98]">
                        Batal
                    </button>
                </div>
            </div>
        </form>
    </div>
    @endteleport
    @endif

    {{-- MODAL DELETE CONFIRMATION --}}
    @if($showDeleteConfirmation && $deletingLog)
    @teleport('body')
    <div class="fixed inset-0 z-[999] flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" wire:click="$set('showDeleteConfirmation', false)"></div>
        <div class="relative bg-white rounded-xl p-8 md:p-10 max-w-lg w-full shadow-2xl border border-white animate-in zoom-in duration-200">
            <div class="text-center">
                <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-[2rem] bg-red-50 mb-6 border border-red-100">
                    <svg class="h-10 w-10 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </div>
                <h3 class="text-xl font-bold text-slate-900 mb-2 tracking-tight">Hapus Log Stok Masuk?</h3>
                <p class="text-slate-500 text-sm font-medium leading-relaxed">
                    Log <span class="font-mono font-bold text-red-600">{{ $deletingLog->reference_code }}</span> -
                    <span class="font-bold text-slate-800">{{ $deletingLog->item->name }}</span>,
                    <span class="font-bold text-green-600">+{{ $deletingLog->quantity }} {{ $deletingLog->item->unit }}</span>
                </p>
            </div>

            {{-- Peringatan jika stok tidak cukup untuk rollback --}}
            @if($deletingLog->item->stock < $deletingLog->quantity)
            <div class="mt-5 p-4 bg-amber-50 border border-amber-200 rounded-xl">
                <div class="flex gap-3">
                    <svg class="w-5 h-5 text-amber-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <div>
                        <p class="text-xs font-bold text-amber-700 uppercase tracking-wide mb-1">Stok Tidak Mencukupi untuk Rollback</p>
                        <p class="text-xs text-amber-600 leading-relaxed">
                            Stok <strong>{{ $deletingLog->item->name }}</strong> saat ini hanya
                            <strong>{{ $deletingLog->item->stock }} {{ $deletingLog->item->unit }}</strong>,
                            sedangkan log ini mencatat <strong>{{ $deletingLog->quantity }} {{ $deletingLog->item->unit }}</strong>.
                            Pilih salah satu opsi di bawah:
                        </p>
                    </div>
                </div>
            </div>
            @endif

            <div class="mt-6 flex flex-col gap-3">
                {{-- Tombol utama: hapus log + sesuaikan stok (set ke 0 jika kurang) --}}
                <button wire:click="deleteStockLog"
                    class="w-full py-4 bg-red-600 hover:bg-red-700 text-white text-xs font-bold uppercase tracking-[0.2em] rounded-2xl active:scale-95 transition-all shadow-lg shadow-red-200 flex flex-col items-center gap-0.5">
                    <span>Hapus Log & Sesuaikan Stok</span>
                    @if($deletingLog->item->stock < $deletingLog->quantity)
                    <span class="text-[9px] font-medium text-red-200 normal-case tracking-normal">
                        Stok akan diset ke {{ max(0, $deletingLog->item->stock - $deletingLog->quantity) }} {{ $deletingLog->item->unit }}
                    </span>
                    @else
                    <span class="text-[9px] font-medium text-red-200 normal-case tracking-normal">
                        Stok akan berkurang {{ $deletingLog->quantity }} {{ $deletingLog->item->unit }}
                    </span>
                    @endif
                </button>

                {{-- Tombol opsional: hapus log saja tanpa ubah stok --}}
                <button wire:click="deleteLogOnly"
                    class="w-full py-3 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold uppercase tracking-[0.2em] rounded-2xl active:scale-95 transition-all flex flex-col items-center gap-0.5">
                    <span>Hapus Log Saja</span>
                    <span class="text-[9px] font-medium text-slate-400 normal-case tracking-normal">Stok barang tidak akan diubah</span>
                </button>

                <button wire:click="$set('showDeleteConfirmation', false)"
                    class="w-full py-3 bg-white border border-slate-200 hover:bg-slate-50 text-slate-400 text-xs font-bold uppercase tracking-[0.2em] rounded-2xl transition-all">
                    Batalkan
                </button>
            </div>
        </div>
    </div>
    @endteleport
    @endif

    {{-- MODAL EXPORT PDF --}}
    @if($showReportModal)
    @teleport('body')
    <div class="fixed inset-0 z-[999] flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" wire:click="$set('showReportModal', false)"></div>
        <div class="relative bg-white rounded-[2.5rem] w-full max-w-lg overflow-hidden shadow-2xl animate-in zoom-in duration-200 font-sans">
            <div class="p-8 space-y-6">
                <div class="flex justify-between items-start">
                    <div>
                        <h3 class="text-xl font-black text-slate-900 uppercase">Laporan Stok Masuk</h3>
                        <p class="text-xs font-black text-red-600 mt-1">Rentang Laporan</p>
                    </div>
                    <button wire:click="$set('showReportModal', false)" class="text-slate-300 hover:text-slate-900 transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <div class="space-y-5">
                    <div>
                        <label class="text-[10px] font-black text-slate-400 tracking-widest mb-2 block ml-1">Dari Tanggal</label>
                        <input type="date" wire:model="startDate" 
                            class="w-full bg-slate-50 border-none text-slate-900 font-bold rounded-2xl py-4 px-5 focus:ring-2 focus:ring-red-500">
                        @error('startDate') <p class="text-red-500 text-[10px] font-bold mt-1 ml-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="text-[10px] font-black text-slate-400 tracking-widest mb-2 block ml-1">Sampai Tanggal</label>
                        <input type="date" wire:model="endDate" 
                            class="w-full bg-slate-50 border-none text-slate-900 font-bold rounded-2xl py-4 px-5 focus:ring-2 focus:ring-red-500">
                        @error('endDate') <p class="text-red-500 text-[10px] font-bold mt-1 ml-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="pt-4">
                        <button wire:click="generateReport" 
                            wire:loading.attr="disabled"
                            class="w-full py-4 bg-red-600 text-white rounded-2xl font-black text-xs tracking-[0.2em] shadow-xl shadow-red-100 hover:bg-red-700 active:scale-95 transition-all flex items-center justify-center gap-2">
                            
                            <span wire:loading.remove wire:target="generateReport">Unduh PDF Sekarang</span>
                            
                            <div wire:loading wire:target="generateReport" class="flex items-center gap-2">
                                <span>Menyiapkan Dokumen...</span>
                            </div>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endteleport
    @endif

    {{-- Script untuk buka PDF di tab baru --}}
    <script>
        document.addEventListener('livewire:initialized', () => {
            @this.on('open-pdf-tab', (event) => {
                window.open(event[0].url, '_blank');
            });
        });
    </script>
</div>