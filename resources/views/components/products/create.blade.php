<?php

use App\Models\Product;
use App\Models\Category;
use App\Models\Item;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    public $category_id = '';
    public $name = '';
    public $description = '';
    public $original_price = '';
    public $discount = '';
    public $price = '';
    public $stock = '';
    public $image;

    // Bahan Baku (Raw Materials)
    public $selected_items = [];
    public $total_materials_cost = 0;
    public $cost_per_unit = 0;
    public $recommended_price_30 = 0;
    public $recommended_price_50 = 0;
    public $recommended_price_100 = 0;

    public function addMaterial()
    {
        $this->selected_items[] = [
            'item_id' => '',
            'quantity' => 1,
            'unit' => '',
            'cost' => 0,
            'stock' => 0,
            'name' => ''
        ];
    }

    public function removeMaterial($index)
    {
        unset($this->selected_items[$index]);
        $this->selected_items = array_values($this->selected_items);
        $this->calculateMaterialsCost();
    }

    public function updatedSelectedItems($value, $key)
    {
        $parts = explode('.', $key);
        if (count($parts) >= 2) {
            $index = $parts[0];
            $field = $parts[1];
            
            if ($field === 'item_id') {
                $itemId = $this->selected_items[$index]['item_id'];
                $item = Item::find($itemId);
                if ($item) {
                    $this->selected_items[$index]['unit'] = $item->unit;
                    $this->selected_items[$index]['stock'] = $item->stock;
                    $this->selected_items[$index]['name'] = $item->name;
                    $this->selected_items[$index]['cost'] = $this->getItemUnitCost($itemId);
                } else {
                    $this->selected_items[$index]['unit'] = '';
                    $this->selected_items[$index]['stock'] = 0;
                    $this->selected_items[$index]['name'] = '';
                    $this->selected_items[$index]['cost'] = 0;
                }
            }
        }
        $this->calculateMaterialsCost();
    }

    private function getItemUnitCost($itemId)
    {
        $item = Item::find($itemId);
        if (!$item) return 0;
        
        $totalQty = $item->stockEntries()->sum('quantity');
        $totalCost = $item->stockEntries()->sum('total_cost');
        
        if ($totalQty > 0) {
            return round($totalCost / $totalQty);
        }
        
        return 0;
    }

    public function calculateMaterialsCost()
    {
        $total = 0;
        foreach ($this->selected_items as $sel) {
            $qty = floatval($sel['quantity']);
            $cost = floatval($sel['cost']);
            $total += $qty * $cost;
        }
        $this->total_materials_cost = $total;
        
        $prodStock = floatval($this->stock);
        if ($prodStock > 0) {
            $this->cost_per_unit = round($total / $prodStock);
            $this->recommended_price_30 = round($this->cost_per_unit * 1.3);
            $this->recommended_price_50 = round($this->cost_per_unit * 1.5);
            $this->recommended_price_100 = round($this->cost_per_unit * 2);
        } else {
            $this->cost_per_unit = 0;
            $this->recommended_price_30 = 0;
            $this->recommended_price_50 = 0;
            $this->recommended_price_100 = 0;
        }
    }

    public function updatedOriginalPrice()
    {
        $this->calculatePrice();
    }

    public function updatedDiscount()
    {
        $this->calculatePrice();
    }

    public function updatedStock()
    {
        $this->calculateMaterialsCost();
    }

    private function calculatePrice()
    {
        $base = floatval($this->original_price);
        $disc = floatval($this->discount);
        
        if ($disc > 0) {
            $this->price = round($base * (1 - ($disc / 100)));
        } else {
            $this->price = $base > 0 ? $base : '';
        }
    }

    public function save()
    {
        $this->calculatePrice();
        $this->calculateMaterialsCost();

        $rules = [
            'category_id'    => 'required|exists:categories,id',
            'name'           => 'required|min:3',
            'original_price' => 'required|numeric|min:0',
            'discount'       => 'nullable|numeric|min:0|max:100',
            'price'          => 'required|numeric|min:0',
            'stock'          => 'required|integer|min:1',
            'description'    => 'nullable|string',
            'image'          => 'nullable|image|max:1024',
            'selected_items.*.item_id' => 'required|exists:items,id',
            'selected_items.*.quantity' => 'required|numeric|min:0.01',
        ];

        $validated = $this->validate($rules, [
            'selected_items.*.item_id.required' => 'Bahan baku wajib dipilih.',
            'selected_items.*.quantity.required' => 'Jumlah pemakaian wajib diisi.',
            'selected_items.*.quantity.min' => 'Jumlah pemakaian minimal 0.01.',
        ]);

        // Check stock availability
        foreach ($this->selected_items as $index => $sel) {
            $item = Item::find($sel['item_id']);
            if ($item && $item->stock < floatval($sel['quantity'])) {
                $this->addError("selected_items.{$index}.quantity", "Stok bahan baku tidak mencukupi. Tersedia: {$item->stock} {$item->unit}");
                return;
            }
        }

        if ($this->image) {
            $validated['image'] = $this->image->store('products', 'public');
        }

        $validated['user_id'] = auth()->id();
        
        $product = Product::create([
            'category_id' => $this->category_id,
            'user_id' => auth()->id(),
            'name' => $this->name,
            'description' => $this->description,
            'original_price' => $this->original_price,
            'discount' => $this->discount ?: 0,
            'price' => $this->price,
            'stock' => $this->stock,
            'image' => $validated['image'] ?? null,
            'sku' => 'TEMP'
        ]);

        $product->update([
            'sku' => 'HSN-' . str_pad($product->id, 3, '0', STR_PAD_LEFT)
        ]);

        // Decrement items stock and save ingredients
        foreach ($this->selected_items as $sel) {
            $item = Item::find($sel['item_id']);
            if ($item) {
                $item->decrement('stock', floatval($sel['quantity']));
                
                \App\Models\ProductIngredient::create([
                    'product_id' => $product->id,
                    'item_id'    => $sel['item_id'],
                    'quantity'   => floatval($sel['quantity']),
                ]);
            }
        }

        session()->flash('success', 'Produk berhasil ditambahkan dan stok bahan baku telah dikurangi!');
        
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
                    <label class="text-[10px] md:text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">Harga Jual (Rp)</label>
                    <input type="number" wire:model.live="original_price" placeholder="10000" class="w-full bg-slate-50 border-none rounded-xl md:rounded-2xl focus:ring-2 focus:ring-red-500/20 py-3.5 md:py-4 px-5 md:px-6 font-black text-slate-900 transition-all text-sm md:text-base">
                    @error('original_price') <span class="text-red-500 text-[10px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                </div>

                <div class="space-y-2.5">
                    <label class="text-[10px] md:text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">Diskon (%)</label>
                    <input type="number" wire:model.live="discount" placeholder="10" min="0" max="100" class="w-full bg-slate-50 border-none rounded-xl md:rounded-2xl focus:ring-2 focus:ring-red-500/20 py-3.5 md:py-4 px-5 md:px-6 font-black text-slate-900 transition-all text-sm md:text-base">
                    @error('discount') <span class="text-red-500 text-[10px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                </div>

                <div class="space-y-2.5">
                    <label class="text-[10px] md:text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">Harga Akhir (Rp)</label>
                    <input type="number" wire:model="price" readonly disabled class="w-full bg-slate-100 border-none rounded-xl md:rounded-2xl py-3.5 md:py-4 px-5 md:px-6 font-black text-slate-500 transition-all text-sm md:text-base cursor-not-allowed">
                    @error('price') <span class="text-red-500 text-[10px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                </div>

                <div class="space-y-2.5">
                    <label class="text-[10px] md:text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">Stok Awal</label>
                    <input type="number" wire:model="stock" class="w-full bg-slate-50 border-none rounded-xl md:rounded-2xl focus:ring-2 focus:ring-red-500/20 py-3.5 md:py-4 px-5 md:px-6 font-black text-slate-900 transition-all text-sm md:text-base">
                    @error('stock') <span class="text-red-500 text-[10px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                </div>
            </div>

        </div>

        {{-- Section: Bahan Baku yang Digunakan --}}
        <div class="bg-white rounded-xl md:rounded-xl p-6 md:p-10 border border-slate-100 shadow-xl shadow-slate-200/20 space-y-6 md:space-y-8">
            <div>
                <h3 class="text-base md:text-lg font-bold text-slate-900 tracking-tight">Bahan Baku yang Digunakan</h3>
                <p class="text-slate-400 text-xs font-medium">Tentukan bahan baku yang dikurangi stoknya saat pembuatan produk ini.</p>
            </div>

            <div class="space-y-4">
                @foreach($selected_items as $index => $sel)
                    <div wire:key="material-row-{{ $index }}" class="flex flex-col lg:flex-row items-start lg:items-center gap-4 bg-slate-50 p-4 rounded-2xl border border-slate-100/50">
                        <div class="flex-1 w-full space-y-2">
                            <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Pilih Bahan Baku</label>
                            <select wire:model.live="selected_items.{{ $index }}.item_id" class="w-full bg-white border border-slate-200 rounded-xl py-3 px-4 text-slate-700 text-sm font-semibold cursor-pointer">
                                <option value="">Pilih Bahan Baku</option>
                                @foreach(\App\Models\Item::whereHas('category', function ($query) { $query->where('slug', 'bahan-baku'); })->orderBy('name')->get() as $item)
                                    <option value="{{ $item->id }}">{{ $item->name }} (Stok: {{ $item->stock }} {{ $item->unit }})</option>
                                @endforeach
                            </select>
                            @error("selected_items.{$index}.item_id") <span class="text-red-500 text-[10px] font-bold uppercase ml-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="w-full lg:w-36 space-y-2">
                            <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-1">Jumlah</label>
                            <div class="relative">
                                <input type="number" step="any" wire:model.live="selected_items.{{ $index }}.quantity" class="w-full bg-white border border-slate-200 rounded-xl py-3 px-4 text-slate-950 font-bold text-sm">
                                @if(!empty($sel['unit']))
                                    <span class="absolute right-4 inset-y-0 flex items-center text-xs text-slate-400 font-bold">{{ $sel['unit'] }}</span>
                                @endif
                            </div>
                            @error("selected_items.{$index}.quantity") <span class="text-red-500 text-[10px] font-bold uppercase ml-1 block">{{ $message }}</span> @enderror
                        </div>

                        @if(!empty($sel['cost']))
                            <div class="w-full lg:w-44 space-y-1">
                                <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest block">Estimasi Biaya</span>
                                <p class="text-sm font-black text-slate-700">Rp {{ number_format($sel['cost'] * floatval($sel['quantity']), 0, ',', '.') }}</p>
                                <p class="text-[10px] text-slate-400 font-medium">Rp {{ number_format($sel['cost'], 0, ',', '.') }} / {{ $sel['unit'] }}</p>
                            </div>
                        @endif

                        <div class="pt-2 lg:pt-6">
                            <button type="button" wire:click="removeMaterial({{ $index }})" class="p-3 bg-red-50 text-red-500 hover:bg-red-100 hover:text-red-600 rounded-xl transition duration-300">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-4">
                <button type="button" wire:click="addMaterial" class="inline-flex items-center gap-2 px-5 py-3 bg-slate-900 text-white text-xs font-black uppercase tracking-widest rounded-xl hover:bg-slate-800 transition duration-300">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M12 4v16m8-8H4" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Tambah Bahan Baku
                </button>

                @if(count($selected_items) > 0)
                    <div class="bg-red-50/50 border border-red-100/50 rounded-2xl p-5 w-full lg:w-auto min-w-[320px] space-y-2.5">
                        <div class="flex justify-between items-center text-xs font-bold text-slate-600 gap-4">
                            <span>Total Biaya Bahan Baku:</span>
                            <span class="text-sm font-black text-slate-800">Rp {{ number_format($total_materials_cost, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between items-center text-xs font-bold text-slate-600 gap-4">
                            <span>Biaya per Pcs (Stok: {{ $stock ?: 0 }}):</span>
                            <span class="text-sm font-black text-slate-800">Rp {{ number_format($cost_per_unit, 0, ',', '.') }}</span>
                        </div>
                        <div class="border-t border-red-200/50 pt-2.5 space-y-1">
                            <span class="text-[9px] font-black text-red-500 uppercase tracking-wider block">Rekomendasi Harga Jual:</span>
                            <div class="grid grid-cols-3 gap-2 text-center text-[10px]">
                                <div class="bg-white p-2 rounded-lg border border-red-100/50">
                                    <span class="text-slate-400 font-bold block">Untung 30%</span>
                                    <span class="font-black text-red-600">Rp {{ number_format($recommended_price_30, 0, ',', '.') }}</span>
                                </div>
                                <div class="bg-white p-2 rounded-lg border border-red-100/50">
                                    <span class="text-slate-400 font-bold block">Untung 50%</span>
                                    <span class="font-black text-red-600">Rp {{ number_format($recommended_price_50, 0, ',', '.') }}</span>
                                </div>
                                <div class="bg-white p-2 rounded-lg border border-red-100/50">
                                    <span class="text-slate-400 font-bold block">Untung 100%</span>
                                    <span class="font-black text-red-600">Rp {{ number_format($recommended_price_100, 0, ',', '.') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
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