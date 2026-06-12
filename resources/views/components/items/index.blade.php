<?php

use App\Models\Item;
use App\Models\CategoryItem;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public $search = '';
    public $category = '';
    public $confirmingID = null;

    protected $queryString = [
        'search' => ['except' => ''],
        'category' => ['except' => '']
    ];

    public function updatingSearch() { $this->resetPage(); }
    public function updatingCategory() { $this->resetPage(); }

    // Di dalam class Livewire
    public function confirmToggle($id)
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
            'url' => route('items.export-pdf', [
                'start' => $this->startDate,
                'end'   => $this->endDate,
            ])
        ]);

        $this->showReportModal = false;
    }

    public function toggleStatus()
    {
        try {
            $item = Item::findOrFail($this->confirmingID);
            $item->is_active = !$item->is_active;
            $item->save();

            $this->confirmingID = null;
            // Jangan resetPage() jika ingin user tetap di posisi yang sama saat scroll
            session()->flash('success', 'Status barang berhasil diubah.');
        } catch (\Throwable $e) {
            $this->confirmingID = null;
            session()->flash('error', 'Gagal mengubah status.');
        }
    }

    public function render()
    {
        $items = Item::query()
            ->with(['category', 'user', 'supplier'])
            
            // 🔥 FILTER SEARCH
            ->when(trim($this->search), function($query) {
                $query->where(function($q) {
                    $q->where('name', 'like', '%'.$this->search.'%')
                      ->orWhere('sku', 'like', '%'.$this->search.'%');
                });
            })

            // 🔥 FILTER KATEGORI
            ->when($this->category, function($query) {
                $query->whereHas('category', function($q) {
                    $q->where('slug', $this->category);
                });
            })

            // 🔥 OPTIONAL: kalau mau hanya tampil aktif saja
            // ->where('is_active', true)

            ->latest()
            ->paginate(10);

        return view('components.items.index', [
            'items' => $items,
            'categories' => CategoryItem::orderBy('name')->get()
        ])
        ->layout('layouts.app')
        ->title('Data Barang | Hisana Telang');
    }
};

?>

<div class="space-y-4 p-2 md:p-4 font-sans">
    {{-- Header Section --}}
    <div class="flex flex-col space-y-1">
        <h1 class="text-3xl md:text-3xl font-bold text-slate-900 ">
            Katalog Barang
        </h1>
        <p class="text-sm md:text-base text-slate-500 font-medium">
            Total terdata: <span class="font-bold text-slate-700">{{ $items->total() }} Item</span>
        </p>
    </div>

    {{-- Tombol Aksi --}}
    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3">
        <button wire:click="openReportModal"
            class="inline-flex items-center justify-center px-6 py-2.5 bg-white border border-slate-200 text-slate-700 text-xs font-black uppercase tracking-widest rounded-full hover:bg-slate-50 transition-all shadow-sm active:scale-95 group">
            <svg class="w-4 h-4 mr-2 text-red-600 transition-transform group-hover:translate-y-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
            </svg>
            <span>Export PDF</span>
        </button>

        <a href="{{ route('incomings.create') }}" wire:navigate 
            class="inline-flex items-center justify-center px-6 py-2.5 bg-red-600 text-white text-xs font-bold uppercase tracking-widest rounded-full shadow-lg shadow-red-200 hover:bg-red-700 transition-all active:scale-95">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
            </svg>
            Tambah Barang / Stok
        </a>
    </div>

    {{-- Filter Bar --}}
    <div class="flex flex-col lg:flex-row gap-4 bg-white p-4 md:p-5 rounded-xl border border-slate-200 shadow-sm">
        <div class="relative flex-1 group">
            <span class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                <svg class="h-5 w-5 text-slate-300 group-focus-within:text-red-500 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </span>
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari SKU atau nama barang..." class="block w-full pl-12 pr-4 py-3.5 bg-slate-50 border-none focus:ring-2 focus:ring-red-500 rounded-xl text-sm font-semibold transition-all">
        </div>
        
        <div class="flex flex-row gap-3 w-full lg:w-auto">
            <select wire:model.live="category" class="flex-1 lg:w-48 bg-slate-50 border-none text-slate-600 text-sm rounded-xl focus:ring-2 focus:ring-red-500 py-3.5 px-4 cursor-pointer font-semibold uppercase tracking-tight">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->slug }}">{{ $cat->name }}</option>
                @endforeach
            </select>
            @if($search || $category)
                <button wire:click="$set('search', ''); $set('category', '')" class="px-4 py-2 text-xs font-bold text-red-600 uppercase tracking-widest hover:bg-red-50 rounded-xl transition-all">Reset</button>
            @endif
        </div>
    </div>

    {{-- Data Container --}}
    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-sm">
        {{-- DESKTOP VIEW: Table --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-slate-50/50 border-b border-slate-200 text-[10px] font-bold text-slate-400 uppercase tracking-widest">
                    <tr>
                        <th class="px-6 py-5">Info Barang</th>
                        <th class="px-6 py-5">Supplier</th>
                        <th class="px-6 py-5">Kategori</th>
                        <th class="px-6 py-5">Stok</th>
                        <th class="px-6 py-5">Admin</th>
                        <th class="px-6 py-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($items as $item)
                    <tr wire:key="item-{{ $item->id }}" class="hover:bg-slate-50/50 transition-colors group">
                        <td class="px-6 py-4">
                            <div class="flex items-center">
                                <div class="h-12 w-12 rounded-2xl bg-slate-100 overflow-hidden border border-slate-200 flex-shrink-0">
                                    @if($item->image)
                                        <img src="{{ asset('storage/' . $item->image) }}" class="h-full w-full object-cover">
                                    @else
                                        <div class="h-full w-full flex items-center justify-center text-slate-300">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" stroke-width="2"/></svg>
                                        </div>
                                    @endif
                                </div>
                                <div class="ml-4">
                                    <div class="text-sm font-bold text-slate-900 leading-tight">{{ $item->name }}</div>
                                    <div class="text-[10px] font-mono font-bold text-red-500 uppercase mt-0.5 tracking-tighter">{{ $item->sku }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="text-xs font-bold text-slate-600 tracking-tight">{{ $item->supplier->name }}</span>
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 bg-indigo-50 text-indigo-600 text-[9px] font-bold rounded-lg uppercase border border-indigo-100 tracking-widest">{{ $item->category->name }}</span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm font-bold text-slate-900">{{ $item->stock }} <span class="text-slate-400 font-bold text-[10px] uppercase ml-0.5">{{ $item->unit }}</span></div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="text-[11px] font-bold text-slate-400 leading-none">{{ explode(' ', $item->user->name)[0] }}</span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex justify-end gap-2 items-center">
                                <a href="{{ route('items.edit', $item->id) }}" wire:navigate class="p-2 text-slate-400 hover:text-blue-600 hover:bg-blue-50 rounded-xl transition-all">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" stroke-width="2.5"/></svg>
                                </a>
                                {{-- Tombol Status Desktop --}}
                                <button wire:click="confirmToggle({{ $item->id }})" 
                                    class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg border transition-all {{ $item->is_active ? 'bg-emerald-50 border-emerald-100 text-emerald-600 hover:bg-emerald-100' : 'bg-slate-50 border-slate-200 text-slate-400 hover:bg-slate-100' }}">
                                    <span class="text-[9px] font-black uppercase tracking-widest">{{ $item->is_active ? 'Aktif' : 'Non-Aktif' }}</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="py-20 text-center text-slate-400 font-bold uppercase text-xs tracking-widest">Belum ada barang terdaftar</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- MOBILE VIEW: Stackable Cards --}}
        <div class="md:hidden divide-y divide-slate-100">
            @forelse($items as $item)
            <div class="p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-4">
                        <div class="h-14 w-14 rounded-2xl bg-slate-50 overflow-hidden border border-slate-100 flex-shrink-0">
                            @if($item->image)
                                <img src="{{ asset('storage/' . $item->image) }}" class="h-full w-full object-cover">
                            @else
                                <div class="h-full w-full flex items-center justify-center text-slate-200">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" stroke-width="2"/></svg>
                                </div>
                            @endif
                        </div>
                        <div>
                            <div class="text-base font-bold text-slate-900 leading-tight">{{ $item->name }}</div>
                            <div class="text-[10px] font-mono font-bold text-red-500 uppercase tracking-tighter">{{ $item->sku }}</div>
                        </div>
                    </div>
                    <div class="text-right">
                        <span class="px-2 py-1 bg-indigo-50 text-indigo-600 text-[8px] font-bold rounded-lg uppercase tracking-widest border border-indigo-100">{{ $item->category->name }}</span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="bg-slate-50 p-3 rounded-2xl border border-slate-100/50">
                        <p class="text-[8px] font-bold text-slate-400 uppercase tracking-widest mb-1">Stok Tersedia</p>
                        <p class="text-sm font-bold text-slate-900">{{ $item->stock }} <span class="text-[10px] font-bold text-slate-400 uppercase">{{ $item->unit }}</span></p>
                    </div>
                    <div class="bg-slate-50 p-3 rounded-2xl border border-slate-100/50">
                        <p class="text-[8px] font-bold text-slate-400 tracking-widest mb-1">Supplier</p>
                        <p class="text-[11px] font-bold text-slate-600 truncate">{{ $item->supplier->name }}</p>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-2">
                    <div class="flex items-center gap-2">
                        <div class="w-6 h-6 rounded-lg bg-slate-100 flex items-center justify-center text-[9px] font-bold text-slate-400 uppercase">
                            {{ substr($item->user->name, 0, 1) }}
                        </div>
                        <span class="text-[10px] font-bold text-slate-400 ">Admin: {{ explode(' ', $item->user->name)[0] }}</span>
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('items.edit', $item->id) }}" wire:navigate class="p-2.5 bg-blue-50 text-blue-600 rounded-xl active:scale-95 transition-all">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" stroke-width="2.5"/></svg>
                        </a>
                        {{-- Tombol Status Mobile --}}
                        <button wire:click="confirmToggle({{ $item->id }})" 
                            class="px-4 py-2 text-[9px] font-black uppercase tracking-widest rounded-xl transition-all {{ $item->is_active ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-400' }}">
                            {{ $item->is_active ? 'Aktif' : 'Non-Aktif' }}
                        </button>
                    </div>
                </div>
            </div>
            @empty
            <div class="py-20 text-center text-slate-400 font-bold uppercase text-xs tracking-widest">Belum ada barang</div>
            @endforelse
        </div>

        {{-- Pagination --}}
        @if($items->hasPages())
            <div class="px-6 py-4 bg-slate-50/50 border-t border-slate-100">
                {{ $items->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Konfirmasi Status --}}
    @if($confirmingID)
        @teleport('body')
        <div class="fixed inset-0 z-[999] flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" wire:click="$set('confirmingID', null)"></div>
            <div class="relative bg-white rounded-xl p-8 md:p-12 max-w-lg w-full shadow-2xl border border-white animate-in zoom-in duration-200">
                <div class="text-center">
                    <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-[2rem] bg-blue-50 mb-8 border border-blue-100">
                        <svg class="h-10 w-10 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                        </svg>
                    </div>
                    <h3 class="text-2xl font-bold text-slate-900 mb-2 tracking-tight">Ubah Status Barang?</h3>
                    <p class="text-slate-500 text-sm font-medium leading-relaxed">
                        Anda akan mengubah status visibilitas/aktifasi item ini di sistem.
                    </p>
                </div>
                <div class="mt-10 flex flex-col sm:flex-row gap-3">
                    <button wire:click="toggleStatus" class="flex-1 py-4 bg-slate-900 text-white text-xs font-bold uppercase tracking-[0.2em] rounded-2xl active:scale-95 transition-all shadow-lg shadow-slate-200">
                        Update Status
                    </button>
                    <button wire:click="$set('confirmingID', null)" class="flex-1 py-4 bg-slate-100 text-slate-500 text-xs font-bold uppercase tracking-[0.2em] rounded-2xl">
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
                        <h3 class="text-xl font-black text-slate-900 uppercase">Laporan Barang</h3>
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