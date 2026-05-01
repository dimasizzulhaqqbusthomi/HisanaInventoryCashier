<?php

use App\Models\Item;
use App\Models\CategoryItem;
use App\Models\Supplier;
use App\Models\StockEntry; // Tambahkan ini
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\DB;

new class extends Component {
    use WithFileUploads;

    public $category_item_id = '';
    public $supplier_id = '';
    public $name = '';
    public $description = '';
    public $stock = 0; // Ini akan menjadi stok awal
    public $total_cost = 0; // Total uang yang dikeluarkan
    public $unit = ''; 
    public $image;

    public function save()
    {
        $validated = $this->validate([
            'category_item_id' => 'required|exists:category_items,id',
            'supplier_id'      => 'required|exists:suppliers,id',
            'name'             => 'required|min:3',
            'stock'            => 'required|integer|min:0',
            'total_cost'       => 'required|numeric|min:0',
            'unit'             => 'required|string',
            'description'      => 'nullable|string',
            'image'            => 'nullable|image|max:1024', 
        ]);

        try {
            DB::beginTransaction();

            if ($this->image) {
                $validated['image'] = $this->image->store('items', 'public');
            }

            $validated['user_id'] = auth()->id();
            
            // 1. Simpan ke tabel items (stok awal)
            $item = Item::create($validated + ['sku' => 'TEMP']);

            // 2. Update SKU berdasarkan ID
            $item->update([
                'sku' => 'BRG-' . str_pad($item->id, 4, '0', STR_PAD_LEFT)
            ]);

            // 3. Catat ke Histori Stok Masuk (StockEntry)
            StockEntry::create([
                'reference_code' => 'TRX-IN-' . strtoupper(bin2hex(random_bytes(3))), // Kode unik otomatis
                'item_id'        => $item->id,
                'supplier_id'    => $this->supplier_id,
                'user_id'        => auth()->id(),
                'quantity'       => $this->stock,
                'total_cost'     => $this->total_cost,
                'entry_date'     => now(),
                'note'           => 'Stok awal saat pendaftaran barang.',
            ]);

            DB::commit();

            session()->flash('success', 'Barang dan stok awal berhasil disimpan!');
            return $this->redirectRoute('items', navigate: true);

        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function render()
    {
        return $this->view()
            ->layout('layouts.app')
            ->title('Stok Masuk | Hisana Telang');
    }
};
?>

<div class="max-w-6xl mx-auto py-4 md:py-4 px-4 font-sans">
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-4 md:mb-4">
        <div class="flex items-center gap-4 md:gap-5">
            <a href="{{ route('items') }}" wire:navigate class="group p-2.5 md:p-3 bg-white border border-slate-100 rounded-xl md:rounded-2xl hover:bg-slate-50 transition-all duration-300 shadow-sm">
                <svg class="w-5 h-5 text-slate-400 group-hover:text-red-600 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path d="M15 19l-7-7 7-7" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </a>
            <div>
                <h1 class="text-2xl md:text-3xl font-black text-slate-900 tracking-tight">Barang Inventaris</h1>
                <p class="text-slate-400 text-xs md:text-sm font-medium">Daftarkan barang sekaligus stok awal.</p>
            </div>
        </div>
        
        <div class="w-full sm:w-auto bg-slate-50 sm:bg-transparent p-3 sm:p-0 rounded-2xl sm:text-right border border-slate-100 sm:border-none">
            <span class="text-[9px] md:text-[10px] font-black text-slate-400 sm:text-slate-300 uppercase tracking-[0.2em] block">Estimasi SKU</span>
            <p class="text-base md:text-lg font-mono font-bold text-red-600/40 tracking-wider">
                BRG-{{ str_pad((Item::max('id') ?? 0) + 1, 4, '0', STR_PAD_LEFT) }}
            </p>
        </div>
    </div>

    <form wire:submit="save" class="space-y-4 md:space-y-4">
        {{-- Foto Section --}}
        <div class="bg-white/60 backdrop-blur-xl border border-white rounded-xl p-1.5 md:p-2 shadow-sm">
            <div class="bg-slate-50/50 rounded-xl p-6 md:p-8 border border-slate-100/50">
                <div class="flex flex-col items-center">
                    <div class="relative group cursor-pointer">
                        <div class="w-32 h-32 md:w-40 md:h-40 rounded-[1.8rem] bg-white shadow-inner border-2 border-dashed border-slate-200 flex items-center justify-center overflow-hidden transition-all duration-500 group-hover:border-red-400">
                            @if ($image)
                                <img src="{{ $image->temporaryUrl() }}" class="w-full h-full object-cover">
                            @else
                                <div class="text-center p-4">
                                    <svg class="w-8 h-8 md:w-10 md:h-10 text-slate-200 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" stroke-width="2"/>
                                    </svg>
                                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Upload Foto</p>
                                </div>
                            @endif
                        </div>
                        <input type="file" wire:model="image" id="file_up" class="hidden" accept="image/*">
                        <label for="file_up" class="absolute inset-0 cursor-pointer"></label>
                        @if($image)
                            <button type="button" wire:click="$set('image', null)" class="absolute -top-1 -right-1 bg-white text-red-500 p-2 rounded-full shadow-lg border border-slate-100">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M6 18L18 6M6 6l12 12" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </button>
                        @endif
                    </div>
                    @error('image') <span class="text-red-500 text-[10px] font-bold mt-4 uppercase tracking-wider text-center">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        {{-- Form Fields --}}
        <div class="bg-white rounded-[2rem] md:rounded-xl p-6 md:p-6 border border-slate-100 shadow-xl shadow-slate-200/20 space-y-6 md:space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-6 md:gap-y-8">
                
                {{-- Nama Barang --}}
                <div class="space-y-2.5 md:col-span-2">
                    <label class="text-[10px] md:text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">Nama Barang</label>
                    <input type="text" wire:model="name" placeholder="Contoh: Tepung Terigu..." class="w-full bg-slate-50 border-none rounded-xl md:rounded-2xl focus:ring-2 focus:ring-red-500/20 py-3.5 md:py-4 px-5 md:px-6 font-semibold text-slate-900 transition-all text-sm md:text-base">
                    @error('name') <span class="text-red-500 text-[10px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                </div>

                {{-- Kategori --}}
                <div class="space-y-2.5">
                    <label class="text-[10px] md:text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">Kelompok Barang</label>
                    <select wire:model="category_item_id" class="w-full bg-slate-50 border-none rounded-xl md:rounded-2xl focus:ring-2 focus:ring-red-500/20 py-3.5 md:py-4 px-5 md:px-6 font-semibold text-slate-600 transition-all cursor-pointer text-sm">
                        <option value="">Pilih Kategori</option>
                        @foreach(CategoryItem::orderBy('name')->get() as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    @error('category_item_id') <span class="text-red-500 text-[10px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                </div>

                {{-- Supplier --}}
                <div class="space-y-2.5">
                    <label class="text-[10px] md:text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">Pemasok / Supplier</label>
                    <select wire:model="supplier_id" class="w-full bg-slate-50 border-none rounded-xl md:rounded-2xl focus:ring-2 focus:ring-red-500/20 py-3.5 md:py-4 px-5 md:px-6 font-semibold text-slate-600 transition-all cursor-pointer text-sm">
                        <option value="">Pilih Supplier</option>
                        @foreach(Supplier::orderBy('name')->get() as $sup)
                            <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                        @endforeach
                    </select>
                    @error('supplier_id') <span class="text-red-500 text-[10px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                </div>

                {{-- Stok Awal & Unit --}}
                <div class="space-y-2.5">
                    <label class="text-[10px] md:text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">Stok Awal (Quantity)</label>
                    <div class="flex gap-2">
                        <input type="number" wire:model="stock" class="flex-1 bg-slate-50 border-none rounded-xl md:rounded-2xl focus:ring-2 focus:ring-red-500/20 py-3.5 px-5 font-black text-slate-900 transition-all text-sm">
                        <select wire:model="unit" class="w-1/3 bg-slate-50 border-none rounded-xl md:rounded-2xl focus:ring-2 focus:ring-red-500/20 py-3.5 px-4 font-semibold text-slate-600 transition-all text-sm cursor-pointer">
                            <option value="">Unit</option>
                            <option value="Kg">Kg</option>
                            <option value="Liter">Ltr</option>
                            <option value="Pcs">Pcs</option>
                            <option value="Box">Box</option>
                            <option value="Tabung">Tabung</option>
                            <option value="Pack">Pack</option>
                        </select>
                    </div>
                    @error('stock') <span class="text-red-500 text-[10px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                    @error('unit') <span class="text-red-500 text-[10px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                </div>

                {{-- Total Pengeluaran --}}
                <div class="space-y-2.5">
                    <label class="text-[10px] md:text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">Total Pengeluaran (Rp)</label>
                    <div class="relative">
                        <span class="absolute left-5 top-1/2 -translate-y-1/2 text-xs font-black text-slate-300">Rp</span>
                        <input type="number" wire:model="total_cost" class="w-full bg-slate-50 border-none rounded-xl md:rounded-2xl focus:ring-2 focus:ring-red-500/20 py-3.5 pl-12 pr-6 font-black text-red-600 transition-all text-sm">
                    </div>
                    @error('total_cost') <span class="text-red-500 text-[10px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                </div>
            </div>

            {{-- Keterangan --}}
            <div class="space-y-2.5">
                <label class="text-[10px] md:text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">Keterangan Barang</label>
                <textarea wire:model="description" rows="3" placeholder="Tambahkan catatan jika perlu..." class="w-full bg-slate-50 border-none rounded-xl md:rounded-2xl focus:ring-2 focus:ring-red-500/20 py-3.5 md:py-4 px-5 md:px-6 font-semibold text-slate-900 transition-all resize-none text-sm"></textarea>
            </div>
        </div>

        {{-- Footer --}}
        <div class="flex flex-col-reverse sm:flex-row items-center justify-between gap-6 px-2 md:px-6 pb-10">
            <a href="{{ route('items') }}" wire:navigate class="text-[10px] font-black text-slate-300 hover:text-slate-600 transition uppercase tracking-[0.3em]">Batal</a>
            <button type="submit" class="w-full sm:w-auto group relative inline-flex items-center justify-center px-10 md:px-12 py-4 md:py-5 bg-red-600 hover:bg-red-700 rounded-2xl transition-all duration-300 shadow-xl shadow-red-200 active:scale-95 overflow-hidden">
                <div wire:loading.remove wire:target="save" class="flex items-center gap-3">
                    <span class="text-[10px] font-black text-white uppercase tracking-[0.2em]">Simpan Barang & Stok</span>
                </div>
                <div wire:loading wire:target="save">
                    <svg class="animate-spin h-5 w-5 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                </div>
            </button>
        </div>
    </form>
</div>