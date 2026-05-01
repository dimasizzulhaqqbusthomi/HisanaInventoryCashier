<?php

use App\Models\Product;
use App\Models\Category;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    public $category_id = '';
    public $name = '';
    public $description = '';
    public $price = '';
    public $stock = '';
    public $image;

    public function save()
    {
        $validated = $this->validate([
            'category_id' => 'required|exists:categories,id',
            'name'        => 'required|min:3',
            'price'       => 'required|numeric|min:0',
            'stock'       => 'required|integer|min:0',
            'description' => 'nullable|string',
            'image'       => 'nullable|image|max:1024', 
        ]);

        if ($this->image) {
            $validated['image'] = $this->image->store('products', 'public');
        }

        $validated['user_id'] = auth()->id();
        
        $product = Product::create($validated + ['sku' => 'TEMP']);

        $product->update([
            'sku' => 'HSN-' . str_pad($product->id, 3, '0', STR_PAD_LEFT)
        ]);

        session()->flash('success', 'Produk berhasil ditambahkan!');
        
        return $this->redirectRoute('products', navigate: true);
    }

    public function render()
    {
        return $this->view()
            ->layout('layouts.app')
            ->title('Tambah Produk | Hisana Telang');
    }
};
?>

<div class="max-w-6xl mx-auto py-4 md:py-4 px-4">
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-4 md:mb-6">
        <div class="flex items-center gap-4 md:gap-5">
            <a href="{{ route('products') }}" wire:navigate class="group p-2.5 md:p-3 bg-white border border-slate-100 rounded-xl md:rounded-2xl hover:bg-slate-50 transition-all duration-300 shadow-sm">
                <svg class="w-5 h-5 text-slate-400 group-hover:text-red-600 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path d="M15 19l-7-7 7-7" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </a>
            <div>
                <h1 class="text-2xl md:text-3xl font-bold text-slate-900 tracking-tight">Barang Baru</h1>
                <p class="text-slate-400 text-xs md:text-sm font-medium">Lengkapi detail produk inventaris.</p>
            </div>
        </div>
        
        <div class="w-full sm:w-auto bg-slate-50 sm:bg-transparent p-3 sm:p-0 rounded-2xl sm:text-right border border-slate-100 sm:border-none">
            <span class="text-[9px] md:text-[10px] font-black text-slate-400 sm:text-slate-300 uppercase tracking-[0.2em] block">SKU</span>
            <p class="text-base md:text-lg font-mono font-bold text-red-600/40 tracking-wider">HSN-{{ str_pad(Product::max('id') + 1, 3, '0', STR_PAD_LEFT) }}</p>
        </div>
    </div>

    <form wire:submit="save" class="space-y-4 md:space-y-6">
        <div class="bg-white/60 backdrop-blur-xl border border-white rounded-xl md:rounded-xl p-1.5 md:p-2 shadow-sm">
            <div class="bg-slate-50/50 rounded-xl md:rounded-xl p-6 md:p-8 border border-slate-100/50">
                <div class="flex flex-col items-center">
                    <div class="relative group cursor-pointer">
                        <div class="w-32 h-32 md:w-40 md:h-40 rounded-[1.8rem] md:rounded-[2.5rem] bg-white shadow-inner border-2 border-dashed border-slate-200 flex items-center justify-center overflow-hidden transition-all duration-500 group-hover:border-red-400">
                            @if ($image)
                                <img src="{{ $image->temporaryUrl() }}" class="w-full h-full object-cover">
                            @else
                                <div class="text-center p-4">
                                    <svg class="w-8 h-8 md:w-10 md:h-10 text-slate-200 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" stroke-width="2"/></svg>
                                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Upload Foto</p>
                                </div>
                            @endif
                        </div>
                        <input type="file" wire:model="image" id="file_up" class="hidden" accept="image/*">
                        <label for="file_up" class="absolute inset-0 cursor-pointer"></label>
                        
                        @if($image)
                            <button type="button" wire:click="$set('image', null)" class="absolute -top-1 -right-1 md:-top-2 md:-right-2 bg-white text-red-500 p-2 rounded-full shadow-lg border border-slate-100">
                                <svg class="w-3.5 h-3.5 md:w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M6 18L18 6M6 6l12 12" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </button>
                        @endif
                    </div>
                    @error('image') <span class="text-red-500 text-[10px] font-bold mt-4 uppercase tracking-wider text-center">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl md:rounded-xl p-6 md:p-10 border border-slate-100 shadow-xl shadow-slate-200/20 space-y-8 md:space-y-10">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-6 md:gap-y-8">
                <div class="space-y-2.5">
                    <label class="text-[10px] md:text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">Kategori</label>
                    <select wire:model="category_id" class="w-full bg-slate-50 border-none rounded-xl md:rounded-2xl focus:ring-2 focus:ring-red-500/20 py-3.5 md:py-4 px-5 md:px-6 font-semibold text-slate-600 transition-all cursor-pointer text-sm md:text-base">
                        <option value="">Pilih Kategori</option>
                        @foreach(Category::orderBy('name')->get() as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id') <span class="text-red-500 text-[10px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                </div>

                <div class="space-y-2.5">
                    <label class="text-[10px] md:text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">Nama Produk</label>
                    <input type="text" wire:model="name" placeholder="Ayam Geprek..." class="w-full bg-slate-50 border-none rounded-xl md:rounded-2xl focus:ring-2 focus:ring-red-500/20 py-3.5 md:py-4 px-5 md:px-6 font-semibold text-slate-900 placeholder:text-slate-300 transition-all text-sm md:text-base">
                    @error('name') <span class="text-red-500 text-[10px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                </div>

                <div class="space-y-2.5">
                    <label class="text-[10px] md:text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">Harga Jual</label>
                    <div class="relative">
                        <span class="absolute left-5 md:left-6 inset-y-0 flex items-center text-slate-300 font-bold text-sm md:text-base">Rp</span>
                        <input type="number" wire:model="price" class="w-full bg-slate-50 border-none rounded-xl md:rounded-2xl focus:ring-2 focus:ring-red-500/20 py-3.5 md:py-4 pl-12 md:pl-14 pr-5 md:pr-6 font-black text-slate-900 transition-all text-sm md:text-base">
                    </div>
                    @error('price') <span class="text-red-500 text-[10px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                </div>

                <div class="space-y-2.5">
                    <label class="text-[10px] md:text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">Stok Awal</label>
                    <input type="number" wire:model="stock" class="w-full bg-slate-50 border-none rounded-xl md:rounded-2xl focus:ring-2 focus:ring-red-500/20 py-3.5 md:py-4 px-5 md:px-6 font-black text-slate-900 transition-all text-sm md:text-base">
                    @error('stock') <span class="text-red-500 text-[10px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="space-y-2.5">
                <label class="text-[10px] md:text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">Deskripsi</label>
                <textarea wire:model="description" rows="3" placeholder="Keterangan opsional..." class="w-full bg-slate-50 border-none rounded-xl md:rounded-2xl focus:ring-2 focus:ring-red-500/20 py-3.5 md:py-4 px-5 md:px-6 font-semibold text-slate-900 transition-all resize-none text-sm md:text-base"></textarea>
            </div>
        </div>

        <div class="flex flex-col-reverse sm:flex-row items-center justify-between gap-6 px-2 md:px-6">
            <a href="{{ route('products') }}" wire:navigate class="text-[10px] md:text-[11px] font-black text-slate-300 hover:text-slate-600 transition uppercase tracking-[0.3em]">Batal</a>
            
            <button type="submit" class="w-full sm:w-auto group relative inline-flex items-center justify-center px-10 md:px-12 py-4 md:py-5 bg-red-600 hover:bg-red-700 rounded-2xl md:rounded-3xl transition-all duration-300 shadow-xl shadow-red-200 active:scale-95 overflow-hidden">
                <div wire:loading.remove wire:target="save" class="flex items-center gap-3">
                    <span class="text-[10px] md:text-[11px] font-black text-white uppercase tracking-[0.2em]">Simpan Produk</span>
                </div>
                
                <div wire:loading wire:target="save">
                    <svg class="animate-spin h-5 w-5 text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                </div>
            </button>
        </div>
    </form>
</div>