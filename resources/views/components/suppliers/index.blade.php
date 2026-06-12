<?php

use App\Models\Supplier;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public $search = '';
    public $confirmingID = null; // Properti untuk state modal

    public function updatedSearch()
    {
        $this->resetPage();
    }

    // Memicu modal muncul
    public function confirmDelete($id)
    {
        $this->confirmingID = $id;
    }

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
            'url' => route('suppliers.export-pdf', [
                'start' => $this->startDate,
                'end'   => $this->endDate,
            ])
        ]);

        $this->showReportModal = false;
    }

    public function delete()
    {
        $supplier = Supplier::findOrFail($this->confirmingID);
        
        if ($supplier->items()->count() > 0) {
            session()->flash('error', 'Supplier tidak bisa dihapus karena masih memasok barang inventaris.');
        } else {
            $supplier->delete();
            session()->flash('success', 'Data mitra supplier berhasil dihapus.');
        }

        $this->confirmingID = null;
    }

    public function render()
    {
        $suppliers = Supplier::query()
            ->when($this->search, function ($query) {
                $query->where('name', 'like', '%' . $this->search . '%')
                      ->orWhere('contact_person', 'like', '%' . $this->search . '%')
                      ->orWhere('address', 'like', '%' . $this->search . '%');
            })
            ->latest()
            ->paginate(8);

        return $this->view([
            'suppliers' => $suppliers,
            'totalActive' => Supplier::count()
        ])
        ->layout('layouts.app')
        ->title('Data Supplier | Hisana Telang');
    }
};

?>

<div class="space-y-4">
    {{-- Header Section --}}
    <div class="flex flex-col gap-4">
        {{-- Judul dan Deskripsi --}}
        <div>
            <h1 class="text-2xl md:text-3xl font-bold text-slate-900 tracking-tight">
                Data Supplier
            </h1>
            <p class="text-sm text-slate-500 font-medium">Daftar mitra pemasok Hisana Telang.</p>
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

            {{-- Tombol Tambah Supplier --}}
            <a href="{{ route('suppliers.create') }}" wire:navigate 
                class="inline-flex items-center justify-center px-6 py-2.5 bg-red-600 text-white text-xs font-bold uppercase tracking-widest rounded-full shadow-lg shadow-red-200 hover:bg-red-700 transition-all active:scale-95">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
                Tambah Supplier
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

    {{-- Search & Statistics --}}
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-4">
        <div class="lg:col-span-3 relative">
            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>
            <input wire:model.live.debounce.300ms="search" type="text" class="block w-full pl-11 pr-4 py-3.5 bg-white border border-gray-200 text-sm rounded-xl focus:ring-red-500 transition-all shadow-sm" placeholder="Cari nama supplier...">
        </div>
        <div class="bg-white border border-gray-200 rounded-xl p-3.5 flex items-center justify-center gap-3 shadow-sm">
            <span class="text-xs font-bold text-gray-400 uppercase">Total:</span>
            <span class="text-lg font-bold text-red-600">{{ $totalActive }}</span>
            <span class="text-xs font-medium text-gray-500 tracking-tight">Mitra Aktif</span>
        </div>
    </div>

    {{-- Container Data --}}
    <div class="bg-white border border-gray-200 rounded-md overflow-hidden shadow-sm">
        
        {{-- Desktop Table View --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50/50 text-[11px] font-bold text-slate-400 uppercase tracking-widest border-b border-slate-100">
                        <th class="px-6 py-4 text-center w-16">#</th>
                        <th class="px-6 py-4">Perusahaan / CP</th>
                        <th class="px-6 py-4">Kontak</th>
                        <th class="px-6 py-4">Alamat</th>
                        <th class="px-6 py-4">Terdaftar</th>
                        <th class="px-6 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($suppliers as $sup)
                    <tr wire:key="supplier-desktop-{{ $sup->id }}" class="hover:bg-gray-50/50 transition-colors group">
                        <td class="px-6 py-4 text-center text-xs font-bold text-slate-400">
                            {{ ($suppliers->currentPage() - 1) * $suppliers->perPage() + $loop->index + 1 }}
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm font-bold text-gray-900">{{ $sup->name }}</div>
                            <div class="text-[11px] text-red-600 font-bold uppercase tracking-wider">{{ $sup->contact_person }}</div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex flex-col gap-1">
                                <div class="flex items-center text-xs text-gray-600 font-bold">
                                    <svg class="w-3.5 h-3.5 mr-2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" /></svg>
                                    {{ $sup->phone }}
                                </div>
                                <div class="flex items-center text-[10px] text-gray-400 font-medium">
                                    <svg class="w-3.5 h-3.5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                                    {{ $sup->email ?? '-' }}
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <p class="text-xs text-gray-500 max-w-xs leading-relaxed truncate">{{ $sup->address }}</p>
                        </td>
                        <td class="px-6 py-4">
                            <span class="text-xs text-slate-500 font-medium">{{ $sup->created_at ? $sup->created_at->translatedFormat('d F Y') : '-' }}</span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('suppliers.edit', $sup->id) }}" wire:navigate class="p-2 text-slate-400 hover:text-blue-600 hover:bg-blue-50 rounded-xl transition-all shadow-sm bg-white border border-slate-100">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                </a>
                                <button wire:click="confirmDelete({{ $sup->id }})" class="p-2 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-xl transition-all shadow-sm bg-white border border-slate-100">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="px-6 py-20 text-center text-slate-300 font-bold uppercase text-[10px] tracking-widest italic">Tidak ada data supplier</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Card View --}}
        <div class="md:hidden divide-y divide-gray-100">
            @forelse($suppliers as $sup)
            <div wire:key="supplier-mobile-{{ $sup->id }}" class="p-5 space-y-4">
                <div class="flex items-start justify-between">
                    <div class="space-y-1">
                        <h3 class="text-sm font-bold text-gray-900 leading-tight">{{ $sup->name }}</h3>
                        <span class="inline-block text-[10px] text-red-600 font-bold uppercase tracking-wider px-2 py-0.5 bg-red-50 rounded-lg">
                            {{ $sup->contact_person }}
                        </span>
                    </div>
                    <span class="text-[10px] font-bold text-slate-300">
                        #{{ ($suppliers->currentPage() - 1) * $suppliers->perPage() + $loop->index + 1 }}
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-2">
                    <div class="flex items-center text-xs text-gray-600 font-medium bg-slate-50 p-2 rounded-xl">
                        <svg class="w-4 h-4 mr-2.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" /></svg>
                        {{ $sup->phone }}
                    </div>
                    <div class="flex items-start text-xs text-gray-500 leading-relaxed bg-slate-50 p-2 rounded-xl">
                        <svg class="w-4 h-4 mr-2.5 text-slate-400 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        {{ $sup->address }}
                    </div>
                    <div class="flex items-center text-xs text-gray-500 bg-slate-50 p-2 rounded-xl">
                        <svg class="w-4 h-4 mr-2.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                        Terdaftar: {{ $sup->created_at ? $sup->created_at->translatedFormat('d F Y') : '-' }}
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-2">
                    <a href="{{ route('suppliers.edit', $sup->id) }}" wire:navigate class="flex-1 flex items-center justify-center gap-2 py-2.5 bg-blue-50 text-blue-600 text-[11px] font-bold uppercase tracking-wider rounded-xl transition-all active:scale-95">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                        Edit
                    </a>
                    <button wire:click="confirmDelete({{ $sup->id }})" class="flex-1 flex items-center justify-center gap-2 py-2.5 bg-red-50 text-red-600 text-[11px] font-bold uppercase tracking-wider rounded-xl transition-all active:scale-95">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                        Hapus
                    </button>
                </div>
            </div>
            @empty
            <div class="px-6 py-20 text-center text-slate-300 font-bold uppercase text-[10px] tracking-widest italic">Tidak ada data supplier</div>
            @endforelse
        </div>

        {{-- Pagination Section --}}
        @if($suppliers->hasPages())
            <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/30">
                {{ $suppliers->links() }}
            </div>
        @endif
    </div>

    {{-- MODAL DELETE --}}
    @if($confirmingID)
        @teleport('body')
        <div class="fixed inset-0 z-[999] flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" wire:click="$set('confirmingID', null)"></div>
            <div class="relative bg-white rounded-[2.5rem] p-10 max-w-lg w-full shadow-2xl border border-white animate-in zoom-in duration-200 text-center font-sans">
                <div class="mx-auto flex h-24 w-24 items-center justify-center rounded-[2.5rem] bg-red-50 mb-8 border border-red-100">
                    <svg class="h-12 w-12 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </div>
                <h3 class="text-2xl font-bold text-slate-900 mb-3 tracking-tight">Hapus Supplier?</h3>
                <p class="text-slate-500 text-sm font-medium leading-relaxed px-4">Seluruh data mitra ini akan dihapus permanen. Pastikan tidak ada barang yang terkait dengan supplier ini.</p>
                
                <div class="mt-12 flex flex-col sm:flex-row gap-4">
                    <button wire:click="delete" class="flex-1 py-5 bg-red-600 text-white text-[11px] font-bold uppercase tracking-[0.2em] rounded-2xl active:scale-95 transition-all shadow-xl shadow-red-200">
                        Hapus Sekarang
                    </button>
                    <button wire:click="$set('confirmingID', null)" class="flex-1 py-5 bg-slate-100 text-slate-500 text-[11px] font-bold uppercase tracking-[0.2em] rounded-2xl">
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
                        <h3 class="text-xl font-black text-slate-900 uppercase">Laporan Supplier</h3>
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

    <script>
        document.addEventListener('livewire:initialized', () => {
            @this.on('open-pdf-tab', (event) => {
                window.open(event[0].url, '_blank');
            });
        });
    </script>
</div>