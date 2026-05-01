<?php

use App\Models\Transaction;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public $search = '';
    public $date = '';
    public $showDetailModal = false;
    public $selectedTransaction = null;

    public function updatedSearch() { $this->resetPage(); }
    public function updatedDate() { $this->resetPage(); }

    // State Modal Laporan
    public $showReportModal = false;
    public $startDate = '';
    public $endDate = '';

    public function openReportModal()
    {
        $this->startDate = date('Y-m-01'); // Default: Awal bulan ini
        $this->endDate = date('Y-m-d');    // Default: Hari ini
        $this->showReportModal = true;
    }

    public function generateReport()
    {
        $this->validate([
            'startDate' => 'required|date',
            'endDate' => 'required|date|after_or_equal:startDate',
        ]);

        // Kirim event ke browser untuk membuka route PDF di tab baru
        $this->dispatch('print-report-pdf', [
            'url' => route('transactions.report', [
                'start' => $this->startDate,
                'end' => $this->endDate
            ])
        ]);

        $this->showReportModal = false;
    }

    public function showDetail($id)
    {
        // Memuat detail dan produk untuk modal
        $this->selectedTransaction = Transaction::with(['user', 'details.product'])->find($id);
        $this->showDetailModal = true;
    }

    public function with()
    {
        // Eager loading 'details' untuk menghitung total produk
        $query = Transaction::with(['user', 'details'])->latest();

        if ($this->search) {
            $query->where('invoice_number', 'like', '%' . $this->search . '%');
        }

        if ($this->date) {
            $query->whereDate('created_at', $this->date);
        }
        
        return [
            'transactions' => $query->paginate(10)
        ];
    }

    // Di dalam class component riwayat transaksi
    public function reprint($id)
    {
        $transaction = Transaction::with(['user', 'details.product'])->find($id);
        
        if (!$transaction) return;

        // Sinyal ke frontend untuk proses download gambar
        $this->dispatch('print-receipt', 
            invoice: $transaction->invoice_number,
            total: $transaction->total_price,
            date: $transaction->created_at->format('d/m/Y H:i:s'),
            cashier: $transaction->user->name ?? 'Kasir',
            items: $transaction->details->map(fn($item) => [
                'name' => $item->product->name,
                'qty' => $item->quantity,
                'price' => $item->price
            ])->toArray()
        );
    }

    public function render()
    {
        return $this->view()
            ->layout('layouts.app')
            ->title('Riwayat Transaksi | Hisana Telang');
    }
};
?>


<div class="space-y-4 font-sans pb-10">
    {{-- Header & Filter tetap sama seperti sebelumnya --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl md:text-3xl font-semibold text-slate-900 ">Riwayat Transaksi</h1>
            <p class="text-sm text-slate-500 font-medium">Data penjualan real-time Hisana Telang.</p>
        </div>
        
        <div class="flex gap-2">
            <button wire:click="openReportModal" 
                class="inline-flex items-center justify-center px-6 py-2.5 bg-white border border-slate-200 text-slate-700 text-xs font-black uppercase tracking-widest rounded-full hover:bg-slate-50 transition-all shadow-sm active:scale-95 group">
                
                <!-- Icon Download Merah -->
                <svg class="w-4 h-4 mr-2 text-red-600 transition-transform group-hover:translate-y-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>

                <!-- Teks Deskriptif -->
                <span class="text-slate-800">Export PDF</span>
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 bg-white p-4 rounded-xl border border-slate-100 shadow-sm">
        <div class="relative group md:col-span-2">
            <span class="absolute inset-y-0 left-0 pl-4 flex items-center">
                <svg class="h-5 w-5 text-slate-300 group-focus-within:text-red-500 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
            </span>
            <input wire:model.live.debounce.300ms="search" type="text" class="block w-full pl-12 pr-4 py-3 bg-slate-50 border-none text-sm font-bold rounded-xl focus:ring-2 focus:ring-red-500 placeholder:text-slate-400" placeholder="Cari No. Invoice...">
        </div>
        <input wire:model.live="date" type="date" class="bg-slate-50 border-none text-slate-600 text-sm font-bold rounded-xl focus:ring-2 focus:ring-red-500 py-3 px-4 w-full">
    </div>

    {{-- Mobile View --}}
    <div class="md:hidden space-y-4">
        @forelse($transactions as $trx)
        <div class="bg-white p-5 rounded-xl border border-slate-100 shadow-sm space-y-3">
            <div class="flex justify-between items-start">
                <button wire:click="showDetail({{ $trx->id }})" class="text-sm font-black text-red-600 tracking-tight underline decoration-dotted">
                    {{ $trx->invoice_number }}
                </button>
                <span class="text-sm font-black text-slate-900">Rp {{ number_format($trx->total_price, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between items-center text-[10px] uppercase font-black tracking-widest">
                <span class="text-slate-400">{{ $trx->created_at->format('d M Y') }}</span>
                <span class="bg-red-50 text-red-600 px-2 py-1 rounded-lg">{{ $trx->details->sum('quantity') }} Produk</span>
            </div>
        </div>
        @empty
            <div class="py-10 text-center text-slate-400 font-black uppercase text-xs">Data Kosong</div>
        @endforelse
    </div>

    {{-- Desktop View --}}
    <div class="hidden md:block bg-white border border-slate-100 rounded-xl overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/50 border-b border-slate-100 text-[10px] font-black text-slate-400 uppercase tracking-[0.2em]">
                        <th class="px-8 py-5">No. Invoice</th>
                        <th class="px-8 py-5">Waktu</th>
                        <th class="px-8 py-5">Kasir</th>
                        <th class="px-8 py-5 text-center">Item</th> {{-- Kolom Baru --}}
                        <th class="px-8 py-5">Total</th>
                        <th class="px-8 py-5 text-right">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @foreach($transactions as $trx)
                    <tr class="hover:bg-slate-50/80 transition-colors group">
                        <td class="px-8 py-5">
                            <button wire:click="showDetail({{ $trx->id }})" class="text-sm font-black text-red-600 tracking-tight hover:underline">
                                {{ $trx->invoice_number }}
                            </button>
                        </td>
                        <td class="px-8 py-5">
                            <div class="text-sm font-bold text-slate-900">{{ $trx->created_at->format('d M Y') }}</div>
                            <div class="text-[10px] font-black text-slate-400 uppercase">{{ $trx->created_at->format('H:i') }} WIB</div>
                        </td>
                        <td class="px-8 py-5 text-sm font-bold text-slate-700 ">
                            {{ $trx->user->name ?? 'Sistem' }}
                        </td>
                        <td class="px-8 py-5 text-center">
                            <span class="inline-flex items-center px-3 py-1 rounded-xl text-xs font-black bg-slate-100 text-slate-600">
                                {{ $trx->details->sum('quantity') }} {{-- Hitung Total Produk --}}
                            </span>
                        </td>
                        <td class="px-8 py-5 text-sm font-black text-slate-900">
                            Rp {{ number_format($trx->total_price, 0, ',', '.') }}
                        </td>
                        <td class="px-8 py-5 text-right">
                            <button wire:click="showDetail({{ $trx->id }})" class="p-2.5 bg-slate-50 text-slate-400 rounded-xl hover:bg-red-50 hover:text-red-600 transition-all active:scale-90">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                            </button>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination & Modal Detail tetap sama --}}
    <div class="mt-4">
        {{ $transactions->links() }}
    </div>

    {{-- MODAL FILTER LAPORAN --}}
    @if($showReportModal)
    <div class="fixed inset-0 z-[1000] flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm animate-in fade-in duration-300" wire:click="$set('showReportModal', false)"></div>
        <div class="relative bg-white rounded-[2.5rem] w-full max-w-md overflow-hidden shadow-2xl animate-in zoom-in duration-200">
            <div class="p-8">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-xl font-black text-slate-900 tracking-tight">Filter Laporan PDF</h3>
                    <button wire:click="$set('showReportModal', false)" class="text-slate-400 hover:text-slate-900 transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <div class="space-y-5">
                    <div>
                        <label class="text-[10px] font-black text-slate-400 tracking-widest mb-2 block ml-1">Dari Tanggal</label>
                        <input type="date" wire:model="startDate" 
                            class="w-full bg-slate-50 border-none text-slate-900 font-bold rounded-2xl py-4 px-5 focus:ring-2 focus:ring-red-500">
                    </div>

                    <div>
                        <label class="text-[10px] font-black text-slate-400 tracking-widest mb-2 block ml-1">Sampai Tanggal</label>
                        <input type="date" wire:model="endDate" 
                            class="w-full bg-slate-50 border-none text-slate-900 font-bold rounded-2xl py-4 px-5 focus:ring-2 focus:ring-red-500">
                    </div>

                    <div class="pt-4">
                        <button wire:click="generateReport" 
                            wire:loading.attr="disabled"
                            class="w-full py-4 bg-red-600 text-white rounded-2xl font-black text-xs tracking-[0.2em] shadow-xl shadow-red-100 hover:bg-red-700 active:scale-95 transition-all flex items-center justify-center gap-2">
                            
                            <span wire:loading.remove wire:target="generateReport">Unduh PDF Sekarang</span>
                            
                            <div wire:loading wire:target="generateReport" class="flex items-center gap-2">
                                <span>Menyiapkan Dokumen...</span>
                            </div>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Script untuk buka PDF di tab baru --}}
    <script>
        document.addEventListener('livewire:initialized', () => {
            @this.on('print-report-pdf', (event) => {
                window.open(event[0].url, '_blank');
            });
        });
    </script>

    {{-- MODAL DETAIL (Sesuai gaya Modal POS sebelumnya) --}}
    @if($showDetailModal && $selectedTransaction)
    <div class="fixed inset-0 z-[999] flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm" wire:click="$set('showDetailModal', false)"></div>
        <div class="relative bg-white rounded-[2.5rem] w-full max-w-lg overflow-hidden shadow-2xl animate-in zoom-in duration-200 font-sans">
            <div class="p-8 space-y-6">
                <div class="flex justify-between items-start">
                    <div>
                        <h3 class="text-xl font-black text-slate-900 uppercase">Detail Penjualan</h3>
                        <p class="text-xs font-black text-red-600 mt-1">{{ $selectedTransaction->invoice_number }}</p>
                    </div>
                    <button wire:click="$set('showDetailModal', false)" class="text-slate-300 hover:text-slate-900 transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <div class="space-y-3">
                    <p class="text-[10px] font-black uppercase text-slate-400 tracking-[0.2em] px-1">Item Terjual</p>
                    <div class="max-h-60 overflow-y-auto space-y-2 pr-2 custom-scrollbar">
                        @foreach($selectedTransaction->details as $detail)
                        <div class="flex justify-between items-center p-4 bg-[#f8fafc] rounded-2xl border border-slate-50">
                            <div>
                                <p class="text-sm font-black text-slate-800">{{ $detail->product->name }}</p>
                                <p class="text-[10px] font-bold text-slate-400 mt-1">{{ $detail->quantity }} Porsi x Rp {{ number_format($detail->price) }}</p>
                            </div>
                            <span class="text-sm font-black text-slate-900">Rp {{ number_format($detail->subtotal) }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>

                <div class="pt-6 border-t border-dashed border-slate-200">
                    <div class="flex justify-between items-center px-1">
                        <span class="text-[11px] font-black text-slate-400 uppercase tracking-widest">Total Bayar</span>
                        <span class="text-3xl font-black text-red-600 tracking-tight">Rp {{ number_format($selectedTransaction->total_price, 0, ',', '.') }}</span>
                    </div>
                </div>

                <button wire:click="reprint({{ $selectedTransaction->id }})" 
                        wire:loading.attr="disabled"
                        wire:target="reprint"
                        class="w-full py-4 bg-slate-900 text-white rounded-2xl font-black text-xs uppercase tracking-[0.2em] shadow-xl hover:bg-slate-800 transition-all active:scale-95 flex items-center justify-center gap-2">
                    
                    <span wire:loading.remove wire:target="reprint">Cetak Ulang Struk</span>
                    
                    <div wire:loading wire:target="reprint" class="flex items-center gap-2">
                        <span>Menyiapkan Struk...</span>
                    </div>
                </button>
            </div>
        </div>
    </div>
    @endif

    <div x-data="{
        downloadReceipt(data) {
            document.getElementById('receipt-inv').innerText = data.invoice;
            document.getElementById('receipt-date').innerText = data.date;
            document.getElementById('receipt-cashier').innerText = data.cashier;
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

            // Generate Gambar
            setTimeout(() => {
                html2canvas(document.querySelector('#receipt-canvas'), {
                    scale: 2,
                    useCORS: true
                }).then(canvas => {
                    const link = document.createElement('a');
                    link.download = `REPRINT-${data.invoice}.png`;
                    link.href = canvas.toDataURL('image/png');
                    link.click();
                });
            }, 200);
        }
    }" @print-receipt.window="downloadReceipt($event.detail)">

        {{-- Template Struk (Hidden) --}}
        <div id="receipt-canvas" class="fixed -left-[9999px] top-0 bg-white p-8 w-[400px] font-mono text-slate-800">
            <div class="text-center mb-4">
                <h1 class="text-3xl font-black text-red-600">HISANA</h1>
                <p class="text-xs">Fried Chicken - Cabang Telang</p>
                <p class="text-[10px] mt-1" id="receipt-date"></p>
            </div>
            <div class="border-t border-dashed border-slate-300 my-4"></div>
            <div class="text-[10px] mb-4">
                <p>No: <span id="receipt-inv"></span></p>
                <p>Kasir: <span id="receipt-cashier"></span></p>
            </div>
            <div id="receipt-items" class="space-y-2 text-xs"></div>
            <div class="border-t border-dashed border-slate-300 my-4"></div>
            <div class="flex justify-between font-black text-lg">
                <span>TOTAL</span>
                <span id="receipt-total"></span>
            </div>
            <div class="text-center mt-8 text-[10px] text-slate-500">
                *** SALINAN STRUK ***<br>
                Nikmati Kelezatan Hisana Setiap Hari
            </div>
        </div>
    </div>
</div>

