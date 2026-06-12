<?php

use App\Models\Product;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

new class extends Component {
    public $search = '';
    public $showCartModal = false;
    public $selectedProduct = null;
    public $quantity = 1;
    public $cart = [];

    public function addToCart($productId)
    {
        $product = Product::find($productId);
        if (!$product || $product->stock <= 0) return;

        $id = $product->id;

        // Jika produk belum ada di keranjang, tambahkan default 1
        if (!isset($this->cart[$id])) {
            $this->cart[$id] = [
                'id' => $id,
                'name' => $product->name,
                'price' => $product->price,
                'qty' => 1,
                'stock' => $product->stock
            ];
            $this->quantity = 1; // Preview kiri jadi 1
        } else {
            // Jika sudah ada di keranjang, preview kiri tampilkan qty yang sudah ada
            $this->quantity = $this->cart[$id]['qty'];
        }
        
        $this->selectedProduct = $product;
        $this->dispatch('preview-qty-synced', qty: $this->quantity);
    }

    public function updateQty($productId, $increment = true)
    {
        if (isset($this->cart[$productId])) {
            if ($increment) {
                if ($this->cart[$productId]['qty'] < $this->cart[$productId]['stock']) {
                    $this->cart[$productId]['qty']++;
                } else {
                    // Sudah mentok stok, kirim notif
                    $this->dispatch('stock-limit-reached',
                        productId: $productId,
                        stock: $this->cart[$productId]['stock']
                    );
                }
            } else {
                if ($this->cart[$productId]['qty'] > 1) {
                    $this->cart[$productId]['qty']--;
                } else {
                    $this->removeFromCart($productId);
                    return;
                }
            }
            // Sync input value via event (karena @teleport di luar morph scope)
            $this->dispatch('qty-synced', productId: $productId, qty: $this->cart[$productId]['qty']);
        }
    }

    public function setQtyDirect($productId, $qty)
    {
        if (!isset($this->cart[$productId])) return;

        $qty = (int) $qty; 
        $stock = $this->cart[$productId]['stock'];

        if ($qty < 1) {
            // Qty 0 atau negatif = hapus dari keranjang
            $this->removeFromCart($productId);
            return;
        }

        if ($qty > $stock) {
            return; // Validasi stok ditangani client-side
        }

        $this->cart[$productId]['qty'] = $qty;
        $this->dispatch('qty-synced', productId: $productId, qty: $qty);
    }

    public function incrementQty()
    {
        if ($this->selectedProduct && $this->quantity < $this->selectedProduct->stock) {
            $this->quantity++;
            $this->dispatch('preview-qty-synced', qty: $this->quantity);
        } elseif ($this->selectedProduct) {
            $this->dispatch('preview-stock-limit', stock: $this->selectedProduct->stock);
        }
    }

    public function decrementQty()
    {
        if ($this->quantity > 1) {
            $this->quantity--;
            $this->dispatch('preview-qty-synced', qty: $this->quantity);
        }
    }

    public function setPreviewQty($qty)
    {
        if (!$this->selectedProduct) return;

        $qty = (int) $qty;

        if ($qty < 1) {
            $this->quantity = 1;
            $this->dispatch('preview-qty-synced', qty: 1);
            return;
        }

        if ($qty > $this->selectedProduct->stock) {
            // Qty tidak berubah, kirim notif
            $this->dispatch('preview-stock-limit', stock: $this->selectedProduct->stock);
            $this->dispatch('preview-qty-synced', qty: $this->quantity);
            return;
        }

        $this->quantity = $qty;
        $this->dispatch('preview-qty-synced', qty: $qty);
    }

    public function confirmToCart()
    {
        if (!$this->selectedProduct) return;

        // Validasi stok
        if ($this->selectedProduct->stock < $this->quantity) {
            session()->flash('error', 'Stok tidak mencukupi!');
            return;
        }

        $id = $this->selectedProduct->id;

        // LOGIC FIX: Langsung set (replace) qty di keranjang sesuai preview, jangan dijumlahkan
        $this->cart[$id] = [
            'id' => $id,
            'name' => $this->selectedProduct->name,
            'price' => $this->selectedProduct->price,
            'qty' => $this->quantity, // Mengikuti angka di preview sisi kiri
            'stock' => $this->selectedProduct->stock 
        ];

        // Feedback & Reset preview
        $this->selectedProduct = null;
        $this->quantity = 1;
    }

    public function removeFromCart($productId)
    {
        unset($this->cart[$productId]);
    }

    public function checkout()
    {
        if (empty($this->cart)) return;

        try {
            DB::beginTransaction();

            $totalPrice = collect($this->cart)->sum(fn($item) => $item['price'] * $item['qty']);
            $invoice = 'INV-' . date('Ymd') . '-' . strtoupper(Str::random(4));

            $transaction = Transaction::create([
                'invoice_number' => $invoice,
                'user_id' => auth()->id(),
                'total_price' => $totalPrice,
                'pay_amount' => $totalPrice,
                'change_amount' => 0,
            ]);

            foreach ($this->cart as $item) {
                TransactionDetail::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $item['id'],
                    'quantity' => $item['qty'],
                    'price' => $item['price'],
                    'subtotal' => $item['price'] * $item['qty'],
                ]);
                Product::where('id', $item['id'])->decrement('stock', $item['qty']);
            }

            DB::commit();

            // Kirim data lengkap ke frontend untuk digambar
            $this->dispatch('print-receipt', 
                transactionId: $transaction->id,
                invoice: $invoice,
                total: $totalPrice,
                items: array_values($this->cart) // Kirim data item keranjang
            );

            $this->cart = [];
            $this->showCartModal = false;

        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', 'Gagal: ' . $e->getMessage());
        }
    }

    public function with()
    {
        return [
            'categories' => Category::with(['products' => function($q) {
                // Filter: Hanya produk yang berstatus AKTIF (termasuk stok habis)
                $q->where('is_active', true)
                  ->orderByDesc('stock'); // Stok tersedia tampil duluan
            }])->get(),
            'total' => collect($this->cart)->sum(fn($item) => $item['price'] * $item['qty'])
        ];
    }

    public function render()
    {
        return $this->view()
            ->layout('layouts.cashier')
            ->title('Mesin Kasir | Hisana Telang');
    }
}; ?>

<div class="flex flex-col lg:flex-row gap-6 font-sans h-[calc(100vh-120px)] text-slate-900" 
     x-data="{
        downloadReceipt(data) {
            // 1. Isi data ke template tersembunyi
            document.getElementById('receipt-inv').innerText = data.invoice;
            document.getElementById('receipt-date').innerText = new Date().toLocaleString('id-ID');
            document.getElementById('receipt-total').innerText = 'Rp ' + new Intl.NumberFormat('id-ID').format(data.total);
            
            const itemsContainer = document.getElementById('receipt-items');
            itemsContainer.innerHTML = '';
            data.items.forEach(item => {
                itemsContainer.innerHTML += `
                    <div class='flex justify-between'>
                        <span>${item.name} x${item.qty}</span>
                        <span>${new Intl.NumberFormat('id-ID').format(item.price * item.qty)}</span>
                    </div>
                `;
            });

            // 2. Gunakan html2canvas untuk ambil 'foto' dari elemen
            setTimeout(() => {
                html2canvas(document.querySelector('#receipt-canvas'), {
                    scale: 2, // Biar gambar tajam (HD)
                    logging: false,
                    useCORS: true
                }).then(canvas => {
                    // 3. Download sebagai gambar PNG
                    const link = document.createElement('a');
                    link.download = `${data.invoice}.png`;
                    link.href = canvas.toDataURL('image/png');
                    link.click();
                });
            }, 100);
        }
     }" 
     @print-receipt.window="downloadReceipt($event.detail)">
    
    <style>
        /* Chrome, Safari, Edge, Opera: Sembunyikan arrow up & down */
        input[type="number"]::-webkit-outer-spin-button,
        input[type="number"]::-webkit-inner-spin-button {
            -webkit-appearance: none !important;
            margin: 0 !important;
        }

        /* Firefox & standard */
        input[type="number"] {
            -moz-appearance: textfield !important;
            appearance: textfield !important;
        }
    </style>
    
    {{-- SISI KIRI: DISPLAY DETAIL PRODUK --}}
    <div class="hidden lg:flex lg:w-1/3 bg-white rounded-2xl border border-slate-200 flex-col overflow-hidden shadow-sm">
        <div class="px-5 py-4 border-b text-[10px] font-black uppercase tracking-widest text-slate-400">Preview Produk</div>
        <div class="flex-1 flex flex-col">
            @if($selectedProduct)
                <div class="flex flex-col h-full animate-in fade-in slide-in-from-left-4 duration-300">
                    <div class="w-full bg-slate-50 border-b border-slate-100 flex items-center justify-center h-56 lg:h-72 overflow-hidden">
                        @if($selectedProduct->image)
                            <img src="{{ asset('storage/'.$selectedProduct->image) }}" class="w-full h-full object-contain p-4">
                        @else
                            <div class="flex flex-col items-center text-slate-300">
                                <svg class="w-12 h-12 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                <span class="text-xs font-bold uppercase tracking-tighter">No Image Available</span>
                            </div>
                        @endif
                    </div>
                    <div class="p-6 space-y-4">
                        <div>
                            <span class="px-2 py-1 bg-red-50 text-red-600 text-[10px] font-black rounded-md uppercase">{{ $selectedProduct->category->name }}</span>
                            <h2 class="text-2xl font-black text-slate-800 mt-3 leading-tight tracking-tight">{{ $selectedProduct->name }}</h2>
                        </div>
                        <div class="flex items-end justify-between">
                            <div>
                                <p class="text-xs text-slate-400 font-bold uppercase">Harga Satuan</p>
                                @if($selectedProduct->discount > 0)
                                    <div class="flex items-center gap-2">
                                        <p class="text-2xl font-black text-slate-900">Rp {{ number_format($selectedProduct->price, 0, ',', '.') }}</p>
                                        <span class="px-2 py-0.5 bg-red-50 text-red-600 text-[10px] font-black rounded border border-red-100">{{ $selectedProduct->discount }}% OFF</span>
                                    </div>
                                    <p class="text-xs text-slate-400 line-through">Rp {{ number_format($selectedProduct->original_price ?? $selectedProduct->price, 0, ',', '.') }}</p>
                                @else
                                    <p class="text-2xl font-black text-slate-900">Rp {{ number_format($selectedProduct->price, 0, ',', '.') }}</p>
                                @endif
                            </div>
                            <div class="text-right">
                                <p class="text-xs text-slate-400 font-bold uppercase">Sisa Stok</p>
                                <p class="text-lg font-bold {{ $selectedProduct->stock <= 5 ? 'text-red-600' : 'text-slate-700' }}">{{ $selectedProduct->stock }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-4 pt-4 border-t border-dashed"
                             x-data="{ showAlert: false, alertMsg: '', alertTimer: null }"
                             @preview-stock-limit.window="
                                 alertMsg = 'Stok {{ $selectedProduct->name }} sudah mencapai batas maksimal (' + $event.detail.stock + ' pcs)';
                                 showAlert = true;
                                 clearTimeout(alertTimer);
                                 alertTimer = setTimeout(() => showAlert = false, 3500);
                             "
                        >
                            <div class="flex flex-col gap-2 w-full">
                                <div class="flex items-center gap-4">
                                    <div class="flex items-center bg-slate-100 rounded-xl p-1">
                                        <button wire:click="decrementQty" class="w-10 h-10 flex items-center justify-center font-bold text-slate-600 hover:bg-white hover:rounded-lg transition-all">-</button>
                                        <input 
                                            type="number"
                                            min="1"
                                            max="{{ $selectedProduct->stock }}"
                                            value="{{ $quantity }}"
                                            class="w-10 text-center font-black text-sm text-slate-800 bg-transparent border-none outline-none"
                                            @change="
                                                const max = parseInt($el.max);
                                                const val = parseInt($el.value);
                                                if (isNaN(val) || val < 1) {
                                                    $el.value = {{ $quantity }};
                                                    return;
                                                }
                                                if (val > max) {
                                                    $el.value = {{ $quantity }};
                                                    $wire.setPreviewQty(val);
                                                    return;
                                                }
                                                $wire.setPreviewQty(val);
                                            "
                                            @keydown.enter="$event.target.blur()"
                                            @preview-qty-synced.window="$el.value = $event.detail.qty"
                                        />
                                        <button wire:click="incrementQty" class="w-10 h-10 flex items-center justify-center font-bold text-slate-600 hover:bg-white hover:rounded-lg transition-all">+</button>
                                    </div>
                                    <button wire:click="confirmToCart" 
                                            wire:loading.attr="disabled"
                                            wire:target="confirmToCart"
                                            class="relative flex-1 py-3 bg-red-600 text-white rounded-xl font-black text-xs uppercase tracking-widest hover:bg-red-700 transition-all disabled:opacity-70 disabled:cursor-not-allowed overflow-hidden group">
                                        
                                        {{-- Label Normal: Muncul hanya saat tidak loading --}}
                                        <span wire:loading.remove wire:target="confirmToCart">
                                            {{ isset($cart[$selectedProduct->id]) ? 'Update Keranjang' : 'Tambah Ke Keranjang' }}
                                        </span>

                                        {{-- State Loading: Muncul saat tombol diklik --}}
                                        <div wire:loading wire:target="confirmToCart" class="flex items-center justify-center gap-2">
                                            <span>Memproses...</span>
                                        </div>
                                    </button>
                                </div>
                                {{-- Per-item stock alert untuk preview --}}
                                <div 
                                    x-show="showAlert"
                                    x-transition:enter="transition ease-out duration-200"
                                    x-transition:enter-start="opacity-0 -translate-y-1"
                                    x-transition:enter-end="opacity-100 translate-y-0"
                                    x-transition:leave="transition ease-in duration-150"
                                    x-transition:leave-start="opacity-100"
                                    x-transition:leave-end="opacity-0"
                                    class="flex items-center gap-2 bg-red-50 border border-red-200 text-red-600 rounded-xl px-3 py-2 text-[11px] font-bold"
                                    style="display: none;"
                                >
                                    <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    <span x-text="alertMsg" class="flex-1"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div class="flex-1 flex flex-col items-center justify-center p-12 text-center opacity-40">
                    <p class="text-slate-500 text-xs font-bold uppercase tracking-widest">Pilih item dari katalog</p>
                </div>
            @endif
        </div>
    </div>

    {{-- SISI KANAN: KATALOG --}}
    <div class="flex-1 flex flex-col space-y-4 overflow-hidden">
        <div class="bg-white p-2 rounded-xl border border-slate-100 shadow-sm">
            <div class="relative group">
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari menu..." class="w-full pl-12 pr-4 py-4 bg-slate-50 border-none rounded-xl focus:ring-2 focus:ring-red-500 font-bold text-sm">
                <svg class="absolute left-4 top-4 w-6 h-6 text-slate-300 group-focus-within:text-red-500 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" stroke-width="2.5"/></svg>
            </div>
        </div>

        <div class="flex-1 overflow-y-auto space-y-8 pr-2 pb-20 custom-scrollbar">
            @foreach($categories as $category)
                @php
                    $productsInCat = $category->products->filter(fn($p) => str_contains(strtolower($p->name), strtolower($this->search)));
                @endphp
                @if($productsInCat->count() > 0)
                <div class="space-y-4">
                    <h2 class="text-[10px] font-black text-red-600 uppercase tracking-[0.4em] ml-2">{{ $category->name }}</h2>
                    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-4">
                        @foreach($productsInCat as $product)
                            @if($product->stock > 0)
                            {{-- Produk tersedia --}}
                            <button wire:click="addToCart({{ $product->id }})" class="group bg-white p-3 rounded-[1.8rem] border-2 {{ $selectedProduct && $selectedProduct->id == $product->id ? 'border-red-500' : 'border-transparent' }} shadow-sm text-left active:scale-95 transition-all">
                                <div class="aspect-square bg-slate-50 rounded-2xl mb-3 overflow-hidden flex items-center justify-center">
                                    @if($product->image)
                                        <img src="{{ asset('storage/'.$product->image) }}" class="w-full h-full object-cover group-hover:scale-110 transition-transform">
                                    @else
                                        <svg class="w-8 h-8 text-slate-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" stroke-width="1.5"/></svg>
                                    @endif
                                </div>
                                <h4 class="text-sm font-black truncate text-slate-900">{{ $product->name }}</h4>
                                <div class="flex justify-between items-center mt-1.5">
                                    @if($product->discount > 0)
                                        <div>
                                            <div class="flex items-center gap-1">
                                                <p class="text-sm font-bold text-red-600">Rp {{ number_format($product->price) }}</p>
                                                <span class="text-[9px] font-black text-red-600 bg-red-50 px-1 rounded">{{ $product->discount }}%</span>
                                            </div>
                                            <p class="text-[10px] text-slate-400 line-through">Rp {{ number_format($product->original_price ?? $product->price) }}</p>
                                        </div>
                                    @else
                                        <p class="text-sm font-bold text-red-600">Rp {{ number_format($product->price) }}</p>
                                    @endif
                                    <span class="text-[10px] font-black uppercase px-2 py-0.5 rounded-lg {{ $product->stock <= 5 ? 'bg-red-50 text-red-500' : 'bg-emerald-50 text-emerald-600' }}">Stok: {{ $product->stock }}</span>
                                </div>
                            </button>
                            @else
                            {{-- Produk habis --}}
                            <div class="relative bg-white p-3 rounded-[1.8rem] border-2 border-transparent shadow-sm text-left opacity-60 cursor-not-allowed">
                                <div class="aspect-square bg-slate-50 rounded-2xl mb-3 overflow-hidden flex items-center justify-center relative">
                                    @if($product->image)
                                        <img src="{{ asset('storage/'.$product->image) }}" class="w-full h-full object-cover grayscale">
                                    @else
                                        <svg class="w-8 h-8 text-slate-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" stroke-width="1.5"/></svg>
                                    @endif
                                    <div class="absolute inset-0 bg-white/50 flex items-center justify-center">
                                        <span class="bg-slate-800 text-white text-[10px] font-black uppercase px-3 py-1 rounded-full tracking-wider">HABIS</span>
                                    </div>
                                </div>
                                <h4 class="text-sm font-black truncate text-slate-400">{{ $product->name }}</h4>
                                <div class="flex justify-between items-center mt-1.5">
                                    <p class="text-sm font-bold text-slate-300">Rp {{ number_format($product->price) }}</p>
                                    <span class="text-[10px] font-black uppercase px-2 py-0.5 rounded-lg bg-slate-100 text-slate-400">Stok: 0</span>
                                </div>
                            </div>
                            @endif
                        @endforeach
                    </div>
                </div>
                @endif
            @endforeach
        </div>
    </div>

    {{-- FLOATING CART & MODAL (Kode modal Anda di sini tetap sama, panggil checkout()) --}}
    <div class="fixed bottom-6 right-6 z-50">
        <button @click="$wire.set('showCartModal', true)" class="relative p-5 bg-slate-900 text-white rounded-full shadow-2xl hover:scale-110 transition-all border-4 border-white">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" stroke-width="2.5"/></svg>
            @if(count($cart) > 0)
                <span class="absolute -top-2 -right-2 h-7 w-7 bg-red-600 border-2 border-white rounded-full flex items-center justify-center text-[10px] font-black animate-bounce">{{ count($cart) }}</span>
            @endif
        </button>
    </div>

    @if($showCartModal)
        @teleport('body')
        <div class="fixed inset-0 z-[100] flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" @click="$wire.set('showCartModal', false)"></div>
            <div class="relative bg-white rounded-[2.5rem] p-8 max-w-lg w-full shadow-2xl">
                {{-- Header Modal --}}
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-black uppercase">Keranjang Belanja</h3>
                    <button @click="$wire.set('showCartModal', false)" class="w-9 h-9 flex items-center justify-center rounded-full bg-slate-100 hover:bg-red-50 hover:text-red-500 text-slate-400 transition-all">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path d="M6 18L18 6M6 6l12 12" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                </div>
                <div class="space-y-3 mb-8 max-h-80 overflow-y-auto px-2 custom-scrollbar">
                    @forelse($cart as $id => $item)
                        <div 
                            x-data="{ showAlert: false, alertMsg: '', alertTimer: null }"
                            @stock-limit-reached.window="
                                if ($event.detail.productId == {{ $id }}) {
                                    alertMsg = 'Stok {{ $item['name'] }} sudah mencapai batas maksimal (' + $event.detail.stock + ' pcs)';
                                    showAlert = true;
                                    clearTimeout(alertTimer);
                                    alertTimer = setTimeout(() => showAlert = false, 3500);
                                }
                            "
                        >
                            <div class="flex items-center bg-slate-50 p-4 rounded-3xl border border-slate-100">
                                <div class="flex-1">
                                    <p class="text-sm font-black text-slate-800">{{ $item['name'] }}</p>
                                    <p class="text-[10px] text-red-600 font-black">Rp {{ number_format($item['price']) }}</p>
                                    <p class="text-[9px] text-slate-400 font-bold mt-0.5">Stok tersedia: {{ $item['stock'] }}</p>
                                </div>
                                <div class="flex items-center gap-2 bg-white px-2 py-1.5 rounded-2xl border border-slate-200">
                                    <button wire:click="updateQty({{ $id }}, false)" class="w-7 h-7 flex items-center justify-center bg-slate-50 rounded-xl font-bold text-slate-600 hover:bg-red-50 hover:text-red-500 transition-colors">-</button>
                                    <input 
                                        type="number"
                                        min="1"
                                        max="{{ $item['stock'] }}"
                                        value="{{ $item['qty'] }}"
                                        data-product-id="{{ $id }}"
                                        data-original-qty="{{ $item['qty'] }}"
                                        class="w-10 text-center text-xs font-black text-slate-800 border-none outline-none bg-transparent"
                                        @change="
                                            const max = parseInt($el.max);
                                            const val = parseInt($el.value);
                                            const original = parseInt($el.dataset.originalQty);
                                            if (isNaN(val) || val < 1 || val > max) {
                                                $el.value = original;
                                                if (val > max) {
                                                    window.dispatchEvent(new CustomEvent('stock-limit-reached', {
                                                        detail: { productId: {{ $id }}, stock: max }
                                                    }));
                                                }
                                                return;
                                            }
                                            $el.dataset.originalQty = val;
                                            $wire.setQtyDirect({{ $id }}, val);
                                        "
                                        @keydown.enter="$event.target.blur()"
                                        @qty-synced.window="
                                            if ($event.detail.productId == {{ $id }}) {
                                                $el.value = $event.detail.qty;
                                                $el.dataset.originalQty = $event.detail.qty;
                                            }
                                        "
                                    />
                                    <button wire:click="updateQty({{ $id }}, true)" class="w-7 h-7 flex items-center justify-center bg-slate-50 rounded-xl font-bold text-slate-600 hover:bg-green-50 hover:text-green-500 transition-colors">+</button>
                                </div>
                                <button wire:click="removeFromCart({{ $id }})" class="ml-4 text-slate-300 hover:text-red-500"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" stroke-width="2"/></svg></button>
                            </div>
                            {{-- Per-item stock alert --}}
                            <div 
                                x-show="showAlert"
                                x-transition:enter="transition ease-out duration-200"
                                x-transition:enter-start="opacity-0 -translate-y-1"
                                x-transition:enter-end="opacity-100 translate-y-0"
                                x-transition:leave="transition ease-in duration-150"
                                x-transition:leave-start="opacity-100"
                                x-transition:leave-end="opacity-0"
                                class="flex items-center gap-2 bg-red-50 border border-red-200 text-red-600 rounded-2xl px-3 py-2 mt-2 text-[11px] font-bold"
                                style="display: none;"
                            >
                                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <span x-text="alertMsg" class="flex-1"></span>
                            </div>
                        </div>
                    @empty
                        {{-- State Kosong --}}
                        <div class="flex flex-col items-center justify-center py-10 text-center">
                            <div class="w-20 h-20 bg-slate-100 rounded-full flex items-center justify-center mb-4">
                                <svg class="w-10 h-10 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </div>
                            <p class="text-sm font-black text-slate-400 uppercase tracking-widest">Keranjang Masih Kosong</p>
                            <p class="text-xs text-slate-300 mt-1">Pilih produk dari katalog terlebih dahulu</p>
                        </div>
                    @endforelse
                </div>

                @if(count($cart) > 0)
                <div class="flex justify-between items-center mb-6 px-2">
                    <span class="text-[10px] font-black text-slate-400 uppercase">Total</span>
                    <span class="text-3xl font-black text-red-600">Rp {{ number_format($total) }}</span>
                </div>
                @endif
                @if(count($cart) > 0)
                <button wire:click="checkout" 
                        wire:loading.attr="disabled"
                        wire:target="checkout"
                        class="relative w-full py-5 bg-red-600 text-white rounded-[1.5rem] font-black uppercase text-xs tracking-widest shadow-xl shadow-red-200 hover:bg-red-700 active:scale-95 transition-all disabled:opacity-70 disabled:cursor-not-allowed">
                    
                    {{-- Tampilan Normal --}}
                    <span wire:loading.remove wire:target="checkout">
                        Selesaikan & Cetak
                    </span>

                    {{-- Tampilan Saat Loading (Checkout & Generate Gambar) --}}
                    <div wire:loading wire:target="checkout" class="flex items-center justify-center gap-3">
                        <span>Memproses Transaksi...</span>
                    </div>
                </button>
                @endif
            </div>
        </div>
        @endteleport
    @endif
    {{-- Hidden Template untuk Gambar Struk --}}
    <div id="receipt-canvas" class="fixed -left-[9999px] top-0 bg-white p-8 w-[400px] font-mono text-slate-800">
        <div class="text-center mb-4">
            <h1 class="text-3xl font-black text-red-600">HISANA</h1>
            <p class="text-xs mt-1">Fried Chicken - Cabang Telang</p>
            <p class="text-[10px] mt-1" id="receipt-date"></p>
        </div>
        <div class="border-t border-dashed border-slate-300 my-4"></div>
        <div class="text-[10px] mb-4">
            <p>No: <span id="receipt-inv"></span></p>
            <p>Kasir: {{ auth()->user()->name }}</p>
        </div>
        <div id="receipt-items" class="space-y-2 text-xs">
            {{-- Item akan diisi via JS --}}
        </div>
        <div class="border-t border-dashed border-slate-300 my-4"></div>
        <div class="flex justify-between font-black text-lg">
            <span>TOTAL</span>
            <span id="receipt-total"></span>
        </div>
        <div class="text-center mt-8 text-[10px] text-slate-500">
            *** TERIMA KASIH ***<br>
            Nikmati Kelezatan Hisana Setiap Hari
        </div>
    </div>
</div>