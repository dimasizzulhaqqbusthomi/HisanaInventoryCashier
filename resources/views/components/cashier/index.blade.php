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
    }

    public function updateQty($productId, $increment = true)
    {
        if (isset($this->cart[$productId])) {
            if ($increment) {
                if ($this->cart[$productId]['qty'] < $this->cart[$productId]['stock']) {
                    $this->cart[$productId]['qty']++;
                }
            } else {
                if ($this->cart[$productId]['qty'] > 1) {
                    $this->cart[$productId]['qty']--;
                } else {
                    $this->removeFromCart($productId);
                }
            }
        }
    }

    public function incrementQty()
    {
        if ($this->selectedProduct && $this->quantity < $this->selectedProduct->stock) {
            $this->quantity++;
        }
    }

    public function decrementQty()
    {
        if ($this->quantity > 1) {
            $this->quantity--;
        }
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
                // Filter: Hanya produk yang memiliki stok DAN berstatus AKTIF
                $q->where('stock', '>', 0)
                ->where('is_active', true); 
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
                                <p class="text-2xl font-black text-slate-900">Rp {{ number_format($selectedProduct->price, 0, ',', '.') }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs text-slate-400 font-bold uppercase">Sisa Stok</p>
                                <p class="text-lg font-bold {{ $selectedProduct->stock <= 5 ? 'text-red-600' : 'text-slate-700' }}">{{ $selectedProduct->stock }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-4 pt-4 border-t border-dashed">
                            <div class="flex items-center bg-slate-100 rounded-xl p-1">
                                <button wire:click="decrementQty" class="w-10 h-10 flex items-center justify-center font-bold text-slate-600">-</button>
                                <span class="w-8 text-center font-black text-sm">{{ $quantity }}</span>
                                <button wire:click="incrementQty" class="w-10 h-10 flex items-center justify-center font-bold text-slate-600">+</button>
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
                            <button wire:click="addToCart({{ $product->id }})" class="group bg-white p-3 rounded-[1.8rem] border-2 {{ $selectedProduct && $selectedProduct->id == $product->id ? 'border-red-500' : 'border-transparent' }} shadow-sm text-left active:scale-95 transition-all">
                                <div class="aspect-square bg-slate-50 rounded-2xl mb-3 overflow-hidden flex items-center justify-center">
                                    @if($product->image)
                                        <img src="{{ asset('storage/'.$product->image) }}" class="w-full h-full object-cover group-hover:scale-110 transition-transform">
                                    @else
                                        <svg class="w-8 h-8 text-slate-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" stroke-width="1.5"/></svg>
                                    @endif
                                </div>
                                <h4 class="text-xs font-black truncate text-slate-900">{{ $product->name }}</h4>
                                <div class="flex justify-between items-center mt-1">
                                    <p class="text-[10px] font-bold text-red-600">Rp {{ number_format($product->price) }}</p>
                                    <span class="text-[8px] font-black uppercase text-slate-400 bg-slate-50 px-1.5 py-0.5 rounded">S: {{ $product->stock }}</span>
                                </div>
                            </button>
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
                <h3 class="text-xl font-black uppercase mb-6">Keranjang Belanja</h3>
                <div class="space-y-3 mb-8 max-h-80 overflow-y-auto px-2 custom-scrollbar">
                    @foreach($cart as $id => $item)
                        <div class="flex items-center bg-slate-50 p-4 rounded-3xl border border-slate-100">
                            <div class="flex-1">
                                <p class="text-sm font-black text-slate-800">{{ $item['name'] }}</p>
                                <p class="text-[10px] text-red-600 font-black">Rp {{ number_format($item['price']) }}</p>
                            </div>
                            <div class="flex items-center gap-3 bg-white px-2 py-1.5 rounded-2xl border border-slate-200">
                                <button wire:click="updateQty({{ $id }}, false)" class="w-7 h-7 flex items-center justify-center bg-slate-50 rounded-xl">-</button>
                                <span class="text-xs font-black w-4 text-center">{{ $item['qty'] }}</span>
                                <button wire:click="updateQty({{ $id }}, true)" class="w-7 h-7 flex items-center justify-center bg-slate-50 rounded-xl">+</button>
                            </div>
                            <button wire:click="removeFromCart({{ $id }})" class="ml-4 text-slate-300 hover:text-red-500"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" stroke-width="2"/></svg></button>
                        </div>
                    @endforeach
                </div>
                <div class="flex justify-between items-center mb-6 px-2">
                    <span class="text-[10px] font-black text-slate-400 uppercase">Total</span>
                    <span class="text-3xl font-black text-red-600">Rp {{ number_format($total) }}</span>
                </div>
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