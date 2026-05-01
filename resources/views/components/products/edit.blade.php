<?php

use App\Models\Product;
use App\Models\Category;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Storage;

new class extends Component {
    use WithFileUploads;

    public Product $product;

    // Form Properties
    public $category_id;
    public $name;
    public $description;
    public $price;
    public $stock;
    public $image;
    public $old_image;

    public function mount(Product $product)
    {
        $this->product = $product;
        $this->category_id = $product->category_id;
        $this->name = $product->name;
        $this->description = $product->description;
        $this->price = $product->price;
        $this->stock = $product->stock;
        $this->old_image = $product->image;
    }

    public function update()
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
            if ($this->old_image) {
                Storage::disk('public')->delete($this->old_image);
            }

            $validated['image'] = $this->image->store('products', 'public');
        } else {
            $validated['image'] = $this->old_image; 
        }

        $validated['user_id'] = auth()->id();

        $this->product->update($validated);

        session()->flash('success', 'Data produk berhasil diperbarui!');

        return $this->redirectRoute('products', navigate: true);
    }

    public function render()
    {
        return $this->view()
            ->layout('layouts.app')
            ->title('Edit Produk | Hisana Telang');
    }
};
?>

<div class="max-w-6xl mx-auto py-4 md:py-4 px-4">
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-4">
        <div class="flex items-center gap-5">
            <a href="{{ route('products') }}" wire:navigate class="group p-3 bg-white border border-slate-100 rounded-2xl hover:bg-slate-50 transition-all shadow-sm">
                <svg class="w-5 h-5 text-slate-400 group-hover:text-red-600 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path d="M15 19l-7-7 7-7" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </a>
            <div>
                <h1 class="text-2xl md:text-3xl font-bold text-slate-900 tracking-tight">Edit Produk</h1>
                <p class="text-slate-400 text-xs md:text-sm font-medium">Update informasi berkala stok barang.</p>
            </div>
        </div>
        <div class="bg-red-50 px-4 py-2 rounded-2xl border border-red-100">
            <span class="text-[10px] font-bold text-red-400 uppercase tracking-widest block">SKU Produk</span>
            <p class="text-sm font-mono font-bold text-red-600">{{ $product->sku }}</p>
        </div>
    </div>

    <form wire:submit="update" class="space-y-4">
        <div class="bg-white/60 backdrop-blur-xl border border-white rounded-xl p-2 shadow-sm">
            <div class="bg-slate-50/50 rounded-xl p-8 border border-slate-100/50">
                <div class="flex flex-col items-center">
                    <div class="relative group">
                        <div class="w-36 h-36 md:w-44 md:h-44 rounded-[2.5rem] bg-white shadow-md border-4 border-white flex items-center justify-center overflow-hidden transition-all duration-500">
                            @if ($image)
                                <img src="{{ $image->temporaryUrl() }}" class="w-full h-full object-cover">
                            @elseif ($old_image)
                                <img src="{{ asset('/storage/' . $old_image) }}" class="w-full h-full object-cover">
                            @else
                                <div class="text-center p-6">
                                    <svg class="w-10 h-10 text-slate-200 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" stroke-width="2"/></svg>
                                </div>
                            @endif
                        </div>
                        
                        <input type="file" wire:model="image" id="file_edit" class="hidden" accept="image/*">
                        <label for="file_edit" class="absolute -bottom-2 -right-2 bg-red-600 text-white p-3 rounded-2xl shadow-xl cursor-pointer hover:bg-red-700 hover:scale-110 transition-all">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" stroke-width="2"/><path d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" stroke-width="2"/></svg>
                        </label>
                    </div>
                    @error('image') <span class="text-red-500 text-[10px] font-bold mt-5 uppercase tracking-wider">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl p-6 md:p-6 border border-slate-100 shadow-xl shadow-slate-200/20 space-y-10">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-6">
                <div class="space-y-3">
                    <label class="text-[11px] font-bold text-slate-400 uppercase tracking-[0.2em] ml-1">Kategori Produk</label>
                    <select wire:model="category_id" class="w-full bg-slate-50 border-none rounded-2xl focus:ring-2 focus:ring-red-500/20 py-4 px-6 font-semibold text-slate-600 transition-all appearance-none cursor-pointer">
                        @foreach(Category::orderBy('name')->get() as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-3">
                    <label class="text-[11px] font-bold text-slate-400 uppercase tracking-[0.2em] ml-1">Nama Produk</label>
                    <input type="text" wire:model="name" class="w-full bg-slate-50 border-none rounded-2xl focus:ring-2 focus:ring-red-500/20 py-4 px-6 font-semibold text-slate-900 transition-all">
                    @error('name') <span class="text-red-500 text-[10px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                </div>

                <div class="space-y-3">
                    <label class="text-[11px] font-bold text-slate-400 uppercase tracking-[0.2em] ml-1">Harga Jual (Rp)</label>
                    <input type="number" wire:model="price" class="w-full bg-slate-50 border-none rounded-2xl focus:ring-2 focus:ring-red-500/20 py-4 px-6 font-bold text-slate-900 transition-all">
                </div>

                <div class="space-y-3">
                    <label class="text-[11px] font-bold text-slate-400 uppercase tracking-[0.2em] ml-1">Jumlah Stok</label>
                    <input type="number" wire:model="stock" class="w-full bg-slate-50 border-none rounded-2xl focus:ring-2 focus:ring-red-500/20 py-4 px-6 font-bold text-slate-900 transition-all">
                </div>
            </div>

            <div class="space-y-3">
                <label class="text-[11px] font-bold text-slate-400 uppercase tracking-[0.2em] ml-1">Deskripsi Produk</label>
                <textarea wire:model="description" rows="3" class="w-full bg-slate-50 border-none rounded-2xl focus:ring-2 focus:ring-red-500/20 py-4 px-6 font-semibold text-slate-900 transition-all resize-none"></textarea>
            </div>
        </div>

        <div class="flex flex-col-reverse sm:flex-row items-center justify-between gap-6 px-6">
            <a href="{{ route('products') }}" wire:navigate class="text-[11px] font-bold text-slate-300 hover:text-slate-600 transition uppercase tracking-[0.3em]">Batalkan</a>
            
            <button type="submit" class="w-full sm:w-auto group relative inline-flex items-center justify-center px-14 py-5 bg-red-600 hover:bg-red-700 rounded-3xl transition-all duration-300 shadow-xl shadow-red-200 active:scale-95 overflow-hidden">
                <div wire:loading.remove wire:target="update" class="flex items-center gap-3">
                    <span class="text-[11px] font-bold text-white uppercase tracking-[0.2em]">Simpan Perubahan</span>
                </div>
                
                <div wire:loading wire:target="update">
                    <svg class="animate-spin h-5 w-5 text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                </div>
            </button>
        </div>
    </form>
</div>