<?php

use App\Models\Product;
use App\Models\Category;
use App\Models\Item;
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
    public $original_price;
    public $discount;
    public $price;
    public $stock;
    public $image;
    public $old_image;

    // Stock change tracking
    public $original_stock;
    public $existing_ingredients = [];
    public $stock_add_type = 'correction'; // 'correction' or 'production'
    
    // New raw materials (for added stock)
    public $selected_items = [];
    public $total_materials_cost = 0;
    public $cost_per_unit = 0;
    public $recommended_price_30 = 0;
    public $recommended_price_50 = 0;
    public $recommended_price_100 = 0;

    public function mount(Product $product)
    {
        $this->product = $product;
        $this->category_id = $product->category_id;
        $this->name = $product->name;
        $this->description = $product->description;
        $this->original_price = $product->original_price ?? $product->price;
        $this->discount = $product->discount ?? 0;
        $this->price = $product->price;
        $this->stock = $product->stock;
        $this->original_stock = $product->stock;
        $this->old_image = $product->image;
        
        $this->existing_ingredients = $product->ingredients()->with('item')->get()->map(function($ing) {
            return [
                'name' => $ing->item?->name ?? 'Barang Terhapus',
                'quantity' => $ing->quantity,
                'unit' => $ing->item?->unit ?? '',
                'created_at' => $ing->created_at ? $ing->created_at->format('d/m/Y H:i') : '-'
            ];
        })->toArray();
    }

    public function updatedStock()
    {
        $this->calculateMaterialsCost();
    }

    public function updatedStockAddType()
    {
        if ($this->stock_add_type === 'production') {
            $this->populatePreviousIngredients();
        } else {
            $this->selected_items = [];
        }
        $this->calculateMaterialsCost();
    }

    public function populatePreviousIngredients()
    {
        if (empty($this->selected_items)) {
            $uniqueIngredients = $this->product->ingredients()
                ->select('item_id')
                ->distinct()
                ->with('item')
                ->get();

            foreach ($uniqueIngredients as $ing) {
                if ($ing->item) {
                    $this->selected_items[] = [
                        'item_id' => $ing->item_id,
                        'quantity' => 1,
                        'unit' => $ing->item->unit,
                        'stock' => $ing->item->stock,
                        'name' => $ing->item->name,
                        'cost' => $this->getItemUnitCost($ing->item_id)
                    ];
                }
            }
        }
    }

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
        
        $addedStock = floatval($this->stock) - floatval($this->original_stock);
        if ($addedStock > 0) {
            $this->cost_per_unit = round($total / $addedStock);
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

    public function update()
    {
        $this->calculatePrice();

        $rules = [
            'category_id'    => 'required|exists:categories,id',
            'name'           => 'required|min:3',
            'original_price' => 'required|numeric|min:0',
            'discount'       => 'nullable|numeric|min:0|max:100',
            'price'          => 'required|numeric|min:0',
            'stock'          => 'required|integer|min:0',
            'description'    => 'nullable|string',
            'image'          => 'nullable|image|max:1024', 
        ];

        $addedStock = intval($this->stock) - intval($this->original_stock);
        if ($addedStock > 0 && $this->stock_add_type === 'production') {
            if (empty($this->selected_items)) {
                $this->addError('selected_items', 'Minimal harus menambahkan 1 bahan baku untuk produksi baru.');
                return;
            }
            $rules['selected_items.*.item_id'] = 'required|exists:items,id';
            $rules['selected_items.*.quantity'] = 'required|numeric|min:0.01';
        }

        $validated = $this->validate($rules, [
            'selected_items.*.item_id.required' => 'Bahan baku wajib dipilih.',
            'selected_items.*.quantity.required' => 'Jumlah pemakaian wajib diisi.',
            'selected_items.*.quantity.min' => 'Jumlah pemakaian minimal 0.01.',
        ]);

        if ($addedStock > 0 && $this->stock_add_type === 'production') {
            foreach ($this->selected_items as $index => $sel) {
                $item = Item::find($sel['item_id']);
                if ($item && $item->stock < floatval($sel['quantity'])) {
                    $this->addError("selected_items.{$index}.quantity", "Stok bahan baku tidak mencukupi. Tersedia: {$item->stock} {$item->unit}");
                    return;
                }
            }
        }

        if ($this->image) {
            if ($this->old_image) {
                Storage::disk('public')->delete($this->old_image);
            }
            $validated['image'] = $this->image->store('products', 'public');
        } else {
            $validated['image'] = $this->old_image; 
        }

        $validated['user_id'] = auth()->id();

        // Update product
        $this->product->update([
            'category_id'    => $this->category_id,
            'name'           => $this->name,
            'description'    => $this->description,
            'original_price' => $this->original_price,
            'discount'       => $this->discount ?: 0,
            'price'          => $this->price,
            'stock'          => $this->stock,
            'image'          => $validated['image'],
            'user_id'        => auth()->id(),
        ]);

        // Decrement items stock and save ingredients if new production
        if ($addedStock > 0 && $this->stock_add_type === 'production') {
            foreach ($this->selected_items as $sel) {
                $item = Item::find($sel['item_id']);
                if ($item) {
                    $item->decrement('stock', floatval($sel['quantity']));
                    
                    \App\Models\ProductIngredient::create([
                        'product_id' => $this->product->id,
                        'item_id'    => $sel['item_id'],
                        'quantity'   => floatval($sel['quantity']),
                    ]);
                }
            }
        }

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
                    <input type="number" wire:model.live="original_price" class="w-full bg-slate-50 border-none rounded-2xl focus:ring-2 focus:ring-red-500/20 py-4 px-6 font-bold text-slate-900 transition-all">
                    @error('original_price') <span class="text-red-500 text-[10px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                </div>

                <div class="space-y-3">
                    <label class="text-[11px] font-bold text-slate-400 uppercase tracking-[0.2em] ml-1">Diskon (%)</label>
                    <input type="number" wire:model.live="discount" class="w-full bg-slate-50 border-none rounded-2xl focus:ring-2 focus:ring-red-500/20 py-4 px-6 font-bold text-slate-900 transition-all" min="0" max="100">
                    @error('discount') <span class="text-red-500 text-[10px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                </div>

                <div class="space-y-3">
                    <label class="text-[11px] font-bold text-slate-400 uppercase tracking-[0.2em] ml-1">Harga Akhir (Rp)</label>
                    <input type="number" wire:model="price" readonly disabled class="w-full bg-slate-100 border-none rounded-2xl py-4 px-6 font-black text-slate-500 transition-all cursor-not-allowed">
                    @error('price') <span class="text-red-500 text-[10px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                </div>

                <div class="space-y-3">
                    <label class="text-[11px] font-bold text-slate-400 uppercase tracking-[0.2em] ml-1">Jumlah Stok</label>
                    <input type="number" wire:model.live="stock" class="w-full bg-slate-50 border-none rounded-2xl focus:ring-2 focus:ring-red-500/20 py-4 px-6 font-bold text-slate-900 transition-all">
                    @error('stock') <span class="text-red-500 text-[10px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                </div>
            </div>

        </div>

        {{-- Section: Riwayat Bahan Baku yang Digunakan (Read-Only) --}}
        <div class="bg-white rounded-xl p-6 md:p-10 border border-slate-100 shadow-xl shadow-slate-200/20 space-y-6">
            <div>
                <h3 class="text-base md:text-lg font-bold text-slate-900 tracking-tight">Riwayat Bahan Baku yang Digunakan</h3>
                <p class="text-slate-400 text-xs font-medium">Daftar bahan baku yang pernah ditambahkan untuk produk ini (Read-Only).</p>
            </div>

            @if(count($existing_ingredients) > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-100">
                                <th class="py-3 px-4 text-[10px] font-black text-slate-400 uppercase tracking-widest">Nama Bahan Baku</th>
                                <th class="py-3 px-4 text-[10px] font-black text-slate-400 uppercase tracking-widest text-right">Kuantitas</th>
                                <th class="py-3 px-4 text-[10px] font-black text-slate-400 uppercase tracking-widest text-right">Tanggal Input</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($existing_ingredients as $ing)
                                <tr class="border-b border-slate-50 hover:bg-slate-50/50 transition">
                                    <td class="py-3 px-4 text-sm font-semibold text-slate-700">{{ $ing['name'] }}</td>
                                    <td class="py-3 px-4 text-sm font-bold text-slate-900 text-right">{{ number_format($ing['quantity'], 2, ',', '.') }} {{ $ing['unit'] }}</td>
                                    <td class="py-3 px-4 text-xs font-medium text-slate-400 text-right">{{ $ing['created_at'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="flex flex-col items-center justify-center p-6 bg-slate-50 rounded-2xl border border-dashed border-slate-200">
                    <svg class="w-8 h-8 text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <p class="text-xs font-semibold text-slate-400">Belum ada bahan baku yang terdaftar untuk produk ini.</p>
                </div>
            @endif
        </div>

        {{-- Conditional Stock Addition Validation Prompt --}}
        @if(intval($stock) > intval($original_stock))
            <div class="bg-amber-50/50 border border-amber-100 rounded-xl p-6 md:p-10 shadow-xl shadow-amber-100/10 space-y-6">
                <div>
                    <h3 class="text-base md:text-lg font-bold text-amber-900 tracking-tight flex items-center gap-2">
                        <svg class="w-5 h-5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        Konfirmasi Penambahan Stok (+{{ intval($stock) - intval($original_stock) }} Pcs)
                    </h3>
                    <p class="text-amber-700/70 text-xs font-medium mt-1">Anda menaikkan stok produk dari {{ $original_stock }} menjadi {{ $stock }}. Silakan pilih jenis penambahan stok ini:</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <label class="relative flex flex-col p-4 bg-white border rounded-2xl cursor-pointer transition focus-within:ring-2 focus-within:ring-amber-500/20 {{ $stock_add_type === 'correction' ? 'border-amber-500 ring-2 ring-amber-500/10' : 'border-slate-200 hover:border-slate-300' }}">
                        <div class="flex items-center gap-3">
                            <input type="radio" wire:model.live="stock_add_type" value="correction" class="text-amber-600 focus:ring-amber-500 border-slate-300 w-4 h-4">
                            <span class="text-sm font-bold text-slate-800">Koreksi Data / Salah Input</span>
                        </div>
                        <span class="text-[11px] text-slate-400 font-medium ml-7 mt-1">Hanya memperbarui angka stok di sistem tanpa mengurangi stok bahan baku manapun.</span>
                    </label>

                    <label class="relative flex flex-col p-4 bg-white border rounded-2xl cursor-pointer transition focus-within:ring-2 focus-within:ring-amber-500/20 {{ $stock_add_type === 'production' ? 'border-amber-500 ring-2 ring-amber-500/10' : 'border-slate-200 hover:border-slate-300' }}">
                        <div class="flex items-center gap-3">
                            <input type="radio" wire:model.live="stock_add_type" value="production" class="text-amber-600 focus:ring-amber-500 border-slate-300 w-4 h-4">
                            <span class="text-sm font-bold text-slate-800">Produksi Stok Baru</span>
                        </div>
                        <span class="text-[11px] text-slate-400 font-medium ml-7 mt-1">Menambahkan bahan baku baru untuk memproduksi penambahan stok ini (stok bahan baku akan ikut dikurangi).</span>
                    </label>
                </div>
            </div>

            @if($stock_add_type === 'production')
                {{-- Form Penambahan Bahan Baku Baru untuk Stok Baru --}}
                <div class="bg-white rounded-xl p-6 md:p-10 border border-slate-100 shadow-xl shadow-slate-200/20 space-y-6">
                    <div>
                        <h3 class="text-base md:text-lg font-bold text-slate-900 tracking-tight">Bahan Baku Tambahan untuk Produksi Baru</h3>
                        <p class="text-slate-400 text-xs font-medium">Tentukan bahan baku yang digunakan untuk memproduksi penambahan +{{ intval($stock) - intval($original_stock) }} pcs produk ini.</p>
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
                        <div>
                            <button type="button" wire:click="addMaterial" class="inline-flex items-center gap-2 px-5 py-3 bg-slate-900 text-white text-xs font-black uppercase tracking-widest rounded-xl hover:bg-slate-800 transition duration-300">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M12 4v16m8-8H4" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                Tambah Bahan Baku
                            </button>
                            @error('selected_items') <span class="text-red-500 text-[10px] font-bold uppercase ml-1 block mt-2">{{ $message }}</span> @enderror
                        </div>

                        @if(count($selected_items) > 0)
                            <div class="bg-red-50/50 border border-red-100/50 rounded-2xl p-5 w-full lg:w-auto min-w-[320px] space-y-2.5">
                                <div class="flex justify-between items-center text-xs font-bold text-slate-600 gap-4">
                                    <span>Total Biaya Bahan Baku Tambahan:</span>
                                    <span class="text-sm font-black text-slate-800">Rp {{ number_format($total_materials_cost, 0, ',', '.') }}</span>
                                </div>
                                <div class="flex justify-between items-center text-xs font-bold text-slate-600 gap-4">
                                    <span>Biaya per Pcs (+{{ intval($stock) - intval($original_stock) }} Pcs):</span>
                                    <span class="text-sm font-black text-slate-800">Rp {{ number_format($cost_per_unit, 0, ',', '.') }}</span>
                                </div>
                                <div class="border-t border-red-200/50 pt-2.5 space-y-1">
                                    <span class="text-[9px] font-black text-red-500 uppercase tracking-wider block">Rekomendasi Harga Jual Batch Ini:</span>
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
            @endif
        @endif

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