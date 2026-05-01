<?php

use App\Models\Product;
use App\Models\Category;
use Livewire\Component; 
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public $search = '';
    public $category = '';
    public $confirmingID = null;

    protected $queryString = [
        'search' => ['except' => ''],
        'category' => ['except' => ''],
    ];

    public function updatingSearch() { $this->resetPage(); }
    public function updatingCategory() { $this->resetPage(); }

    public function confirmDelete($id)
    {
        $this->confirmingID = $id;
    }

    // 🔥 GANTI DELETE → TOGGLE STATUS
    public function toggleStatus()
    {
        try {
            $product = Product::findOrFail($this->confirmingID);

            $product->is_active = !$product->is_active;
            $product->save();

            $this->confirmingID = null;
            $this->resetPage();

            session()->flash('success', 'Status produk berhasil diubah.');
        } catch (\Throwable $e) {
            $this->confirmingID = null;
            session()->flash('error', 'Gagal mengubah status.');
        }
    }

    public function render()
    {
        $products = Product::query()
            ->with(['category', 'user'])
            ->when(trim($this->search), function($query) {
                $query->where(function($q) {
                    $q->where('name', 'like', '%'.$this->search.'%')
                      ->orWhere('sku', 'like', '%'.$this->search.'%');
                });
            })
            ->when($this->category, function($query) {
                $query->whereHas('category', function($q) {
                    $q->where('slug', $this->category);
                });
            })
            ->latest()
            ->paginate(10);

        return view('components.products.index', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get()
        ])
        ->layout('layouts.app')
        ->title('Data Produk | Hisana Telang');
    }
};
?>

<div class="space-y-4 p-2 md:p-4 font-sans text-slate-900">
    {{-- Header Section --}}
    <div class="flex flex-col space-y-1">
        <h1 class="text-3xl md:text-3xl font-bold text-slate-900">
            Katalog Produk
        </h1>
        <p class="text-sm md:text-base text-slate-500 font-medium">
            Total terdata: <span class="font-bold text-slate-700">{{ $products->total() }} Item</span>
        </p>
    </div>

    {{-- Action Buttons --}}
    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3">
        <a href="{{ route('products.export-pdf') }}" target="_blank" 
            class="inline-flex items-center justify-center px-6 py-2.5 bg-white border border-slate-200 text-slate-700 text-xs font-black uppercase tracking-widest rounded-full hover:bg-slate-50 transition-all shadow-sm active:scale-95 group">
            <svg class="w-4 h-4 mr-2 text-red-600 transition-transform group-hover:translate-y-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
            </svg>
            <span>Export PDF</span>
        </a>

        <a href="{{ route('products.create') }}" wire:navigate 
            class="inline-flex items-center justify-center px-6 py-2.5 bg-red-600 text-white text-xs font-black uppercase tracking-widest rounded-full shadow-lg shadow-red-200 hover:bg-red-700 transition-all active:scale-95">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
            </svg>
            Tambah Produk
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
            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari SKU atau nama produk..." class="block w-full pl-12 pr-4 py-3.5 bg-slate-50 border-none focus:ring-2 focus:ring-red-500 rounded-xl text-sm font-semibold transition-all placeholder:text-slate-300">
        </div>

        <div class="flex flex-row gap-3 w-full lg:w-auto">
            <select wire:model.live="category" class="flex-1 lg:w-56 bg-slate-50 border-none text-slate-600 text-sm rounded-xl focus:ring-2 focus:ring-red-500 py-3.5 px-5 cursor-pointer font-semibold uppercase tracking-tight">
                <option value="">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->slug }}">{{ $cat->name }}</option>
                @endforeach
            </select>
            @if($search || $category)
                <button wire:click="$set('search', ''); $set('category', '')" class="px-4 py-2 text-xs font-bold text-red-600 tracking-widest hover:bg-red-50 rounded-xl transition-all">Reset</button>
            @endif
        </div>
    </div>

    {{-- Data Container --}}
    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-sm">
        
        {{-- DESKTOP VIEW --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-slate-50/50 border-b border-slate-200 text-[10px] font-bold text-slate-400 uppercase tracking-widest">
                    <tr>
                        <th class="px-6 py-5">Info Produk</th>
                        <th class="px-6 py-5">Kategori</th>
                        <th class="px-6 py-5 text-center">Harga & Stok</th>
                        <th class="px-6 py-5 text-center">Admin</th>
                        <th class="px-6 py-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($products as $item)
                    <tr wire:key="desktop-prod-{{ $item->id }}" class="hover:bg-slate-50/50 transition-colors group">
                        <td class="px-6 py-4">
                            <div class="flex items-center">
                                <div class="h-12 w-12 rounded-2xl bg-slate-100 overflow-hidden border border-slate-200 flex-shrink-0 transition-transform group-hover:scale-105">
                                    @if($item->image)
                                        <img src="{{ asset('storage/' . $item->image) }}" class="h-full w-full object-cover">
                                    @else
                                        <div class="h-full w-full flex items-center justify-center text-slate-300">
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" stroke-width="2"/></svg>
                                        </div>
                                    @endif
                                </div>
                                <div class="ml-4">
                                    <div class="text-sm font-bold text-slate-900 leading-tight {{ !$item->is_active ? 'opacity-50' : '' }}">{{ $item->name }}</div>
                                    <div class="text-[10px] font-mono font-bold text-red-500 uppercase mt-0.5 tracking-tighter">{{ $item->sku }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 bg-indigo-50 text-indigo-600 text-[9px] font-bold rounded-lg uppercase border border-indigo-100 tracking-widest">{{ $item->category->name }}</span>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <div class="text-sm font-bold text-slate-900">Rp {{ number_format($item->price, 0, ',', '.') }}</div>
                            <div class="text-[10px] font-bold {{ $item->stock <= 5 ? 'text-red-500 animate-pulse' : 'text-slate-400' }}">Stok: {{ $item->stock }} Pcs</div>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <span class="text-sm font-bold text-slate-400">{{ explode(' ', $item->user->name)[0] }}</span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex justify-end items-center gap-2">
                                {{-- Button Status Desktop --}}
                                <button wire:click="confirmDelete({{ $item->id }})" 
                                    class="px-4 py-1.5 rounded-lg text-[10px] font-black uppercase tracking-widest transition-all shadow-sm active:scale-95 border
                                    {{ $item->is_active ? 'bg-green-50 text-green-600 border-green-100 hover:bg-green-100' : 'bg-red-50 text-red-600 border-red-100 hover:bg-red-100' }}">
                                    {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>

                                <a href="{{ route('products.edit', $item->id) }}" wire:navigate class="p-2 text-slate-400 hover:text-blue-600 hover:bg-blue-50 rounded-xl transition-all">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="5" class="py-20 text-center text-slate-400 font-bold uppercase text-xs tracking-widest">Produk tidak tersedia</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- MOBILE VIEW --}}
        <div class="md:hidden divide-y divide-slate-100">
            @forelse($products as $item)
            <div wire:key="mobile-prod-{{ $item->id }}" class="p-5 space-y-4 active:bg-slate-50 transition-colors">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <div class="h-14 w-14 rounded-2xl bg-slate-50 overflow-hidden border border-slate-100 flex-shrink-0 {{ !$item->is_active ? 'grayscale opacity-50' : '' }}">
                            @if($item->image)
                                <img src="{{ asset('storage/' . $item->image) }}" class="h-full w-full object-cover">
                            @else
                                <div class="h-full w-full flex items-center justify-center text-slate-200">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14" stroke-width="2"/></svg>
                                </div>
                            @endif
                        </div>
                        <div>
                            <div class="text-sm font-bold text-slate-900 {{ !$item->is_active ? 'text-slate-400' : '' }}">
                                {{ $item->name }}
                            </div>
                            <div class="text-[10px] font-mono font-bold text-red-500 uppercase tracking-tighter">{{ $item->sku }}</div>
                        </div>
                    </div>
                    <span class="px-2 py-1 bg-indigo-50 text-indigo-600 text-[8px] font-bold rounded-lg uppercase tracking-widest border border-indigo-100">{{ $item->category->name }}</span>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="bg-slate-50 p-3 rounded-2xl border border-slate-100/50 text-center">
                        <p class="text-[8px] font-bold text-slate-400 uppercase tracking-widest mb-1">Harga Jual</p>
                        <p class="text-sm font-bold text-slate-900">Rp {{ number_format($item->price, 0, ',', '.') }}</p>
                    </div>
                    <div class="bg-slate-50 p-3 rounded-2xl border border-slate-100/50 text-center">
                        <p class="text-[8px] font-bold text-slate-400 uppercase tracking-widest mb-1">Stok</p>
                        <p class="text-sm font-bold {{ $item->stock <= 5 ? 'text-red-600' : 'text-slate-900' }}">{{ $item->stock }} Pcs</p>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-2">
                    <div class="flex items-center gap-2">
                        <div class="w-6 h-6 rounded-lg bg-slate-100 flex items-center justify-center text-[9px] font-black text-slate-400 uppercase">
                            {{ substr($item->user->name, 0, 1) }}
                        </div>
                        <span class="text-[10px] font-bold text-slate-400">Admin: {{ explode(' ', $item->user->name)[0] }}</span>
                    </div>
                    <div class="flex gap-2 items-center">
                        {{-- Button Status Mobile --}}
                        <button wire:click="confirmDelete({{ $item->id }})" 
                            class="px-3 py-2 rounded-xl text-[9px] font-bold uppercase tracking-tight border transition-all active:scale-95
                            {{ $item->is_active ? 'bg-green-50 text-green-600 border-green-100' : 'bg-red-50 text-red-600 border-red-100' }}">
                            {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                        </button>

                        <a href="{{ route('products.edit', $item->id) }}" wire:navigate class="p-2.5 bg-blue-50 text-blue-600 rounded-xl active:scale-95 transition-all shadow-sm">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                        </a>
                    </div>
                </div>
            </div>
            @empty
            <div class="py-20 text-center text-slate-400 font-bold uppercase text-xs tracking-widest">Belum ada produk</div>
            @endforelse
        </div>

        {{-- PAGINATION --}}
        @if($products->hasPages())
            <div class="px-6 py-4 bg-slate-50/50 border-t border-slate-100">
                {{ $products->links() }}
            </div>
        @endif
    </div>

    {{-- MODAL TOGGLE STATUS --}}
    @if($confirmingID)
        @php $targetProduct = $products->find($confirmingID); @endphp
        @teleport('body')
        <div class="fixed inset-0 z-[999] flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" wire:click="$set('confirmingID', null)"></div>
            <div class="relative bg-white rounded-xl p-8 md:p-12 max-w-lg w-full shadow-2xl border border-white animate-in zoom-in duration-200">
                <div class="text-center">
                    <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-[2rem] mb-8 border 
                        {{ $targetProduct?->is_active ? 'bg-orange-50 border-orange-100' : 'bg-green-50 border-green-100' }}">
                        @if($targetProduct?->is_active)
                            <svg class="h-10 w-10 text-orange-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" /></svg>
                        @else
                            <svg class="h-10 w-10 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                        @endif
                    </div>
                    <h3 class="text-xl font-bold text-slate-900">
                        {{ $targetProduct?->is_active ? 'Nonaktifkan Produk?' : 'Aktifkan Produk?' }}
                    </h3>
                    <p class="text-slate-500 text-sm font-medium leading-relaxed mt-2">
                        {{ $targetProduct?->is_active 
                            ? 'Produk "' . $targetProduct->name . '" tidak akan muncul di daftar transaksi kasir sementara waktu.' 
                            : 'Produk "' . $targetProduct->name . '" akan kembali aktif dan dapat dipilih dalam transaksi.' }}
                    </p>
                </div>
                <div class="mt-10 flex flex-col sm:flex-row gap-3">
                    <button wire:click="toggleStatus" class="flex-1 py-4 text-white text-xs font-black uppercase tracking-widest rounded-2xl active:scale-95 transition-all shadow-lg 
                        {{ $targetProduct?->is_active ? 'bg-orange-600 shadow-orange-200 hover:bg-orange-700' : 'bg-green-600 shadow-green-200 hover:bg-green-700' }}">
                        <span wire:loading.remove wire:target="toggleStatus">Ya, Konfirmasi</span>
                        <span wire:loading wire:target="toggleStatus">Proses...</span>
                    </button>
                    <button wire:click="$set('confirmingID', null)" class="flex-1 py-4 bg-slate-100 text-slate-500 text-xs font-black uppercase tracking-widest rounded-2xl hover:bg-slate-200 transition-colors">Batalkan</button>
                </div>
            </div>
        </div>
        @endteleport
    @endif
</div>