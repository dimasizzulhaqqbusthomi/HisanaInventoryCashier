<?php

use App\Models\CategoryItem;
use Livewire\Component;
use Illuminate\Support\Str;

new class extends Component {
    // Properti Form
    public $name = '';
    public $description = '';
    public $search = '';
    
    // Properti State
    public $editingCategoryId = null;
    public $confirmingID = null;

    public function with()
    {
        return [
            'categories' => CategoryItem::query()
                ->withCount('items') // Sesuai model CategoryItem Anda
                ->when(trim($this->search), function($query) {
                    $query->where('name', 'like', '%' . $this->search . '%');
                })
                ->latest()
                ->get(),
        ];
    }

    public function save()
    {
        $validated = $this->validate([
            'name' => 'required|min:3|unique:category_items,name,' . $this->editingCategoryId,
            'description' => 'nullable|string',
        ]);

        if ($this->editingCategoryId) {
            $category = CategoryItem::find($this->editingCategoryId);
            $category->update([
                'name' => $this->name,
                'slug' => Str::slug($this->name),
                'description' => $this->description,
            ]);
            session()->flash('success', 'Kategori barang diperbarui.');
        } else {
            CategoryItem::create([
                'name' => $this->name,
                'slug' => Str::slug($this->name),
                'description' => $this->description,
            ]);
            session()->flash('success', 'Kategori barang baru ditambahkan.');
        }

        $this->resetForm();
    }

    public function edit($id)
    {
        $category = CategoryItem::findOrFail($id);
        $this->editingCategoryId = $id;
        $this->name = $category->name;
        $this->description = $category->description;
    }

    public function triggerDelete($id)
    {
        $this->confirmingID = $id;
    }

    public function deleteCategory()
    {
        $category = CategoryItem::withCount('items')->findOrFail($this->confirmingID);
        
        if ($category->items_count > 0) {
            session()->flash('error', 'Kategori tidak bisa dihapus karena masih berisi data barang.');
        } else {
            $category->delete();
            session()->flash('success', 'Kategori berhasil dihapus.');
        }

        $this->confirmingID = null;
    }

    public function resetForm()
    {
        $this->reset(['name', 'description', 'editingCategoryId']);
    }

    public function render()
    {
        return $this->view()
            ->layout('layouts.app')
            ->title('Kategori Barang | Hisana Telang');
    }
};

?>

<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Kategori Barang</h1>
        <p class="text-sm text-gray-500">Pengelompokan barang operasional.</p>
    </div>

    @if (session()->has('success'))
        <div class="p-4 text-sm text-green-700 bg-green-50 rounded-xl border border-green-100">
            {{ session('success') }}
        </div>
    @endif

    @if (session()->has('error'))
        <div class="p-4 text-sm text-red-700 bg-red-50 rounded-xl border border-red-100">
            {{ session('error') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-1">
            <div class="bg-white p-6 rounded-2xl border border-gray-200 shadow-sm sticky top-24">
                <h2 class="text-sm font-bold text-gray-900 mb-4 uppercase tracking-wider">
                    {{ $editingCategoryId ? 'Edit Kategori' : 'Tambah Kategori' }}
                </h2>
                
                <form wire:submit.prevent="save" class="space-y-4">
                    <div>
                        <label class="block mb-1 text-xs font-bold text-gray-700 uppercase">Nama Kategori</label>
                        <input wire:model="name" type="text" class="block w-full border-gray-200 focus:ring-red-500 focus:border-red-500 rounded-xl text-sm" placeholder="Contoh: Pengemasan">
                        @error('name') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
                    </div>
                    
                    <div>
                        <label class="block mb-1 text-xs font-bold text-gray-700 uppercase">Deskripsi (Opsional)</label>
                        <textarea wire:model="description" rows="3" class="block w-full border-gray-200 focus:ring-red-500 focus:border-red-500 rounded-xl text-sm" placeholder="Keterangan kategori barang..."></textarea>
                    </div>

                    <div class="flex flex-col gap-2">
                        <button type="submit" class="w-full py-2.5 bg-red-600 hover:bg-red-700 text-white text-sm font-bold rounded-xl transition-all shadow-md shadow-red-100">
                            <span wire:loading.remove wire:target="save">
                                {{ $editingCategoryId ? 'Simpan Perubahan' : 'Simpan Kategori' }}
                            </span>
                            <span wire:loading wire:target="save">Memproses...</span>
                        </button>

                        @if($editingCategoryId)
                            <button type="button" wire:click="resetForm" class="w-full py-2 text-gray-500 text-xs font-medium underline">
                                Batalkan Edit
                            </button>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <div class="lg:col-span-2">
            <div class="bg-white border border-gray-200 rounded-2xl overflow-hidden shadow-sm">
                <div class="p-4 border-b border-gray-100 bg-gray-50/30">
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center">
                            <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                        </span>
                        <input wire:model.live.debounce.300ms="search" type="text" class="block w-full pl-9 pr-4 py-2 bg-white border border-gray-200 text-xs rounded-lg focus:ring-red-500 focus:border-red-500" placeholder="Cari kategori barang...">
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-gray-50/50 border-b border-gray-200">
                                <th class="px-6 py-4 text-xs font-bold text-gray-400 uppercase tracking-wider">Nama Kategori</th>
                                <th class="px-6 py-4 text-xs font-bold text-gray-400 uppercase tracking-wider">Total Barang</th>
                                <th class="px-6 py-4 text-xs font-bold text-gray-400 uppercase tracking-wider text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($categories as $cat)
                            <tr wire:key="cat-item-{{ $cat->id }}" class="hover:bg-gray-50/50 transition-colors group {{ $editingCategoryId == $cat->id ? 'bg-red-50/30' : '' }}">
                                <td class="px-6 py-4">
                                    <div class="flex items-center">
                                        <div class="w-2 h-2 rounded-full bg-red-500 mr-3"></div>
                                        <span class="text-sm font-bold text-gray-800">{{ $cat->name }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500 font-medium">
                                    {{ $cat->items_count }} Item
                                </td>
                                <td class="px-6 py-4 text-right text-xs">
                                    <div class="flex justify-end gap-1 opacity-100">
                                        <button wire:click="edit({{ $cat->id }})" class="p-2 text-gray-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Edit">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                                        </button>
                                        
                                        <button wire:click="triggerDelete({{ $cat->id }})" class="p-2 text-gray-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Hapus">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" class="px-6 py-10 text-center text-gray-400 text-xs italic">Tidak ada kategori ditemukan.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL DELETE --}}
    @if($confirmingID)
        @teleport('body')
        <div class="fixed inset-0 z-[999] flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" wire:click="$set('confirmingID', null)"></div>
            <div class="relative bg-white rounded-3xl p-8 max-w-md w-full shadow-2xl border border-gray-100 animate-in zoom-in duration-200">
                <div class="text-center">
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-red-50 mb-6">
                        <svg class="h-8 w-8 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 mb-2">Hapus Kategori?</h3>
                    <p class="text-gray-500 text-sm leading-relaxed px-4">
                        Data kategori ini akan dihapus permanen. Pastikan tidak ada barang yang masih terikat dengan kategori ini.
                    </p>
                </div>
                <div class="mt-8 flex flex-col sm:flex-row gap-3">
                    <button wire:click="deleteCategory" class="flex-1 py-3 bg-red-600 hover:bg-red-700 text-white text-sm font-bold rounded-2xl shadow-lg shadow-red-100 transition-all active:scale-95">
                        <span wire:loading.remove wire:target="deleteCategory">Ya, Hapus</span>
                        <span wire:loading wire:target="deleteCategory">Menghapus...</span>
                    </button>
                    <button wire:click="$set('confirmingID', null)" class="flex-1 py-3 bg-gray-100 hover:bg-gray-200 text-gray-600 text-sm font-bold rounded-2xl transition-all">
                        Batalkan
                    </button>
                </div>
            </div>
        </div>
        @endteleport
    @endif
</div>