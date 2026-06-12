<?php

use App\Models\Item;
use App\Models\CategoryItem;
use App\Models\StockEntry;
use App\Models\Supplier;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Storage;

new class extends Component {
use WithFileUploads;

    public Item $item;

    // Form Properties
    public $category_item_id;
    public $supplier_id;
    public $name;
    public $description;
    public $stock;
    public $originalStock = 0; // Stok asli saat halaman dimuat
    public $total_cost = 0; // Tambahkan untuk mencatat pengeluaran jika stok bertambah
    public $unit;
    public $image;
    public $old_image;

    public function mount(Item $item)
    {
        $this->item = $item;
        $this->category_item_id = $item->category_item_id;
        $this->supplier_id = $item->supplier_id;
        $this->name = $item->name;
        $this->description = $item->description;
        $this->stock = $item->stock;
        $this->originalStock = $item->stock; // Simpan stok asli untuk perbandingan
        $this->unit = $item->unit;
        $this->old_image = $item->image;
    }

    public function update()
    {
        $stokLama = (int) $this->originalStock; // Gunakan nilai yang disimpan saat mount
        $stokBaru = (int) $this->stock;
        $adaPenambahan = $stokBaru > $stokLama;

        $validated = $this->validate([
            'category_item_id' => 'required|exists:category_items,id',
            'supplier_id'      => 'required|exists:suppliers,id',
            'name'             => 'required|min:3',
            // Stok tidak boleh dikurangi lewat form edit — hanya via proses produksi
            'stock'            => 'required|integer|min:' . $stokLama,
            // Wajib diisi & harus > 0 HANYA jika ada penambahan stok
            'total_cost'       => $adaPenambahan ? 'required|numeric|min:1' : 'nullable|numeric|min:0',
            'unit'             => 'required|string',
            'description'      => 'nullable|string',
            'image'            => 'nullable|image|max:1024',
        ], [
            'stock.min'           => 'Stok tidak dapat dikurangi di sini. Pengurangan stok terjadi otomatis saat proses produksi bahan baku.',
            'total_cost.required' => 'Total biaya wajib diisi ketika ada penambahan stok.',
            'total_cost.min'      => 'Total biaya harus lebih dari 0 ketika ada penambahan stok.',
        ]);

        try {
            DB::beginTransaction();

            // 1. Logika Deteksi Penambahan Stok
            if ($adaPenambahan) {
                $selisih = $stokBaru - $stokLama;

                // Catat transaksi ke stock_entries
                StockEntry::create([
                    'reference_code' => 'TRX-ADJ-' . strtoupper(Str::random(5)),
                    'item_id'        => $this->item->id,
                    'supplier_id'    => $this->supplier_id,
                    'user_id'        => auth()->id(),
                    'quantity'       => $selisih,
                    'total_cost'     => $this->total_cost,
                    'entry_date'     => now(),
                    'note'           => "Adjustment stok (Edit). Stok: $stokLama -> $stokBaru",
                ]);
            }

            // 2. Handle Image
            if ($this->image) {
                if ($this->old_image) {
                    Storage::disk('public')->delete($this->old_image);
                }
                $validated['image'] = $this->image->store('items', 'public');
            } else {
                $validated['image'] = $this->old_image; 
            }
            
            $validated['user_id'] = auth()->id();

            // 3. Update Item Utama
            $this->item->update($validated);

            DB::commit();

            session()->flash('success', 'Data inventaris berhasil diperbarui!');
            return $this->redirectRoute('items', navigate: true);

        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', 'Gagal memperbarui: ' . $e->getMessage());
        }
    }

    public function render()
    {
        return $this->view()
            ->layout('layouts.app')
            ->title('Edit Barang | Hisana Telang');
    }
};
?>

<div class="max-w-6xl mx-auto py-6 md:py-6 px-4 font-sans text-slate-900">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-10">
        <div class="flex items-center gap-5">
            <a href="{{ route('items') }}" wire:navigate class="group p-3 bg-white border border-slate-100 rounded-2xl hover:bg-slate-50 transition-all shadow-sm">
                <svg class="w-5 h-5 text-slate-400 group-hover:text-red-600 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path d="M15 19l-7-7 7-7" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </a>
            <div>
                <h1 class="text-2xl md:text-3xl font-bold tracking-tight">Edit Barang</h1>
                <p class="text-slate-400 text-xs md:text-sm font-medium">Perbarui rincian stok inventaris.</p>
            </div>
        </div>
        <div class="bg-red-50 px-4 py-2 rounded-2xl border border-red-100 flex flex-col items-end">
            <span class="text-[10px] font-bold text-red-400 uppercase tracking-widest block">SKU Barang</span>
            <p class="text-sm font-mono font-bold text-red-600">{{ $item->sku }}</p>
        </div>
    </div>

    <form wire:submit="update" class="space-y-4">
        {{-- Foto Section --}}
        <div class="bg-white/60 backdrop-blur-xl border border-white rounded-xl p-2 shadow-sm">
            <div class="bg-slate-50/50 rounded-[1.8rem] md:rounded-xl p-8 border border-slate-100/50">
                <div class="flex flex-col items-center">
                    <div class="relative group">
                        <div class="w-36 h-36 md:w-44 md:h-44 rounded-[2.5rem] bg-white shadow-md border-4 border-white flex items-center justify-center overflow-hidden transition-transform duration-500 group-hover:scale-[1.02]">
                            @if ($image)
                                <img src="{{ $image->temporaryUrl() }}" class="w-full h-full object-cover">
                            @elseif ($old_image)
                                <img src="{{ asset('storage/' . $old_image) }}" class="w-full h-full object-cover">
                            @else
                                <div class="text-center">
                                    <svg class="w-10 h-10 text-slate-200 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" stroke-width="2"/>
                                    </svg>
                                </div>
                            @endif
                        </div>
                        <input type="file" wire:model="image" id="file_edit" class="hidden" accept="image/*">
                        <label for="file_edit" class="absolute -bottom-2 -right-2 bg-red-600 text-white p-3 rounded-2xl shadow-xl cursor-pointer hover:bg-red-700 hover:scale-110 transition-all">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" stroke-width="2"/><path d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" stroke-width="2"/></svg>
                        </label>
                    </div>
                    @error('image') <span class="text-red-500 text-[10px] font-bold mt-5 uppercase tracking-wider text-center">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        {{-- Form Fields --}}
        <div class="bg-white rounded-xl md:rounded-xl p-6 md:p-10 border border-slate-100 shadow-xl shadow-slate-200/20 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-6">
                
                {{-- Nama Barang --}}
                <div class="space-y-3 md:col-span-2">
                    <label class="text-[11px] font-bold text-slate-400 uppercase tracking-[0.2em] ml-1">Nama Barang</label>
                    <input type="text" wire:model="name" class="w-full bg-slate-50 border-none rounded-2xl focus:ring-2 focus:ring-red-500/20 py-4 px-6 font-semibold text-slate-900 transition-all">
                    @error('name') <span class="text-red-500 text-[10px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                </div>

                {{-- Kelompok --}}
                <div class="space-y-3">
                    <label class="text-[11px] font-bold text-slate-400 uppercase tracking-[0.2em] ml-1">Kelompok Barang</label>
                    <select wire:model="category_item_id" class="w-full bg-slate-50 border-none rounded-2xl focus:ring-2 focus:ring-red-500/20 py-4 px-6 font-semibold text-slate-600 transition-all cursor-pointer">
                        @foreach(CategoryItem::orderBy('name')->get() as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Supplier --}}
                <div class="space-y-3">
                    <label class="text-[11px] font-bold text-slate-400 uppercase tracking-[0.2em] ml-1">Pemasok / Supplier</label>
                    <select wire:model="supplier_id" class="w-full bg-slate-50 border-none rounded-2xl focus:ring-2 focus:ring-red-500/20 py-4 px-6 font-semibold text-slate-600 transition-all cursor-pointer">
                        <option value="">Pilih Supplier</option>
                        @foreach(Supplier::orderBy('name')->get() as $sup)
                            <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Stok & Unit --}}
                <div class="space-y-3">
                    <label class="text-[11px] font-bold text-slate-400 uppercase tracking-[0.2em] ml-1">Update Stok</label>
                    <div class="flex gap-2">
                        <input type="number" wire:model.live="stock" min="{{ $originalStock }}" class="flex-1 bg-slate-50 border-none rounded-2xl focus:ring-2 focus:ring-red-500/20 py-4 px-6 font-bold text-slate-900 transition-all">
                        <select wire:model="unit" class="w-1/3 bg-slate-50 border-none rounded-2xl py-4 px-4 font-semibold text-slate-600 cursor-pointer">
                            <option value="Kg">Kg</option>
                            <option value="Liter">Ltr</option>
                            <option value="Pcs">Pcs</option>
                            <option value="Box">Box</option>
                            <option value="Tabung">Tabung</option>
                        </select>
                    </div>
                    {{-- Info stok tidak bisa dikurangi --}}
                    <p class="text-[10px] font-semibold text-slate-400 ml-1 flex items-center gap-1">
                        <svg class="w-3 h-3 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
                        Stok saat ini: <span class="font-bold text-slate-600">{{ $originalStock }} {{ $unit }}</span>. Pengurangan stok hanya terjadi otomatis saat proses produksi.
                    </p>
                    @error('stock') <span class="text-red-500 text-[10px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                </div>

                {{-- Biaya Tambahan (Kondisional) --}}
                @php $adaPenambahan = (int)$stock > (int)$originalStock; @endphp
                <div class="space-y-3">
                    <label class="text-[11px] font-bold uppercase tracking-[0.2em] ml-1 {{ $adaPenambahan ? 'text-red-500' : 'text-slate-400' }}">
                        Total Biaya Tambahan (Rp)
                    </label>

                    <div class="relative">
                        <span class="absolute left-6 top-1/2 -translate-y-1/2 text-xs font-bold {{ $adaPenambahan ? 'text-red-400' : 'text-slate-300' }}">Rp</span>
                        <input type="number" wire:model="total_cost" min="0"
                            class="w-full bg-slate-50 border-2 rounded-2xl py-4 pl-12 pr-6 font-bold transition-all
                                {{ $adaPenambahan
                                    ? 'border-red-300 focus:ring-2 focus:ring-red-400/30 text-red-600 bg-red-50/30'
                                    : 'border-transparent focus:ring-2 focus:ring-red-500/20 text-slate-400 opacity-50 grayscale cursor-not-allowed' }}"
                            {{ $adaPenambahan ? '' : 'disabled' }}
                            placeholder="{{ $adaPenambahan ? 'Masukkan total biaya...' : '0' }}">
                    </div>
                    @error('total_cost')
                        <p class="text-red-500 text-[10px] font-bold uppercase ml-1 flex items-center gap-1">
                            <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- Keterangan --}}
                <div class="space-y-3 md:col-span-2">
                    <label class="text-[11px] font-bold text-slate-400 uppercase tracking-[0.2em] ml-1">Keterangan Barang</label>
                    <textarea wire:model="description" rows="3" class="w-full bg-slate-50 border-none rounded-2xl focus:ring-2 focus:ring-red-500/20 py-4 px-6 font-semibold text-slate-900 transition-all resize-none"></textarea>
                </div>
            </div>
        </div>

        {{-- Footer Buttons --}}
        <div class="flex flex-col-reverse sm:flex-row items-center justify-between gap-6 px-6 pb-10">
            <a href="{{ route('items') }}" wire:navigate class="text-[11px] font-bold text-slate-300 hover:text-slate-600 transition uppercase tracking-[0.3em]">Batal</a>
            
            <button type="submit" class="w-full sm:w-auto group relative inline-flex items-center justify-center px-14 py-5 bg-red-600 hover:bg-red-700 rounded-3xl transition-all duration-300 shadow-xl shadow-red-200 active:scale-95 overflow-hidden font-bold text-white text-[11px] uppercase tracking-[0.2em]">
                <span wire:loading.remove wire:target="update">Update & Simpan Histori</span>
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