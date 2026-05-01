<?php

use App\Models\Supplier;
use Livewire\Component;

new class extends Component {
    // Form Properties
    public $name = '';
    public $contact_person = '';
    public $phone = '';
    public $email = '';
    public $address = '';

    public function save()
    {
        $validated = $this->validate([
            'name'           => 'required|min:3',
            'contact_person' => 'required|min:3',
            'phone'          => 'required|numeric|min_digits:10',
            'email'          => 'nullable|email',
            'address'        => 'required|min:10',
        ]);

        Supplier::create($validated);

        session()->flash('success', 'Mitra supplier baru berhasil didaftarkan!');

        return $this->redirectRoute('suppliers', navigate: true);
    }

    public function render()
    {
        return $this->view()
            ->layout('layouts.app')
            ->title('Tambah Supplier | Hisana Telang');
    }
};
?>

<div class="max-w-6xl mx-auto py-6 md:py-10 px-4 font-sans">
    {{-- Header Section --}}
    <div class="flex items-center gap-4 md:gap-5 mb-8 md:mb-10">
        <a href="{{ route('suppliers') }}" wire:navigate class="group p-2.5 md:p-3 bg-white border border-slate-100 rounded-xl md:rounded-2xl hover:bg-slate-50 transition-all duration-300 shadow-sm">
            <svg class="w-5 h-5 text-slate-400 group-hover:text-red-600 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path d="M15 19l-7-7 7-7" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </a>
        <div>
            <h1 class="text-2xl md:text-3xl font-black text-slate-900 tracking-tight">Tambah Supplier</h1>
            <p class="text-slate-400 text-xs md:text-sm font-medium">Daftarkan mitra pemasok baru ke dalam sistem.</p>
        </div>
    </div>

    {{-- Form Section --}}
    <form wire:submit="save" class="space-y-6 md:space-y-8">
        <div class="bg-white rounded-[2rem] md:rounded-md p-6 md:p-10 border border-slate-100 shadow-xl shadow-slate-200/20">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-6 md:gap-y-8">
                
                {{-- Nama Perusahaan --}}
                <div class="space-y-2.5 md:col-span-2">
                    <label class="text-[10px] md:text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">Nama Perusahaan / Toko</label>
                    <input type="text" wire:model="name" placeholder="Contoh: PT. Sumber Makmur..." class="w-full bg-slate-50 border-none rounded-xl md:rounded-2xl focus:ring-2 focus:ring-red-500/20 py-3.5 md:py-4 px-5 md:px-6 font-semibold text-slate-900 transition-all text-sm md:text-base">
                    @error('name') <span class="text-red-500 text-[10px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                </div>

                {{-- Contact Person --}}
                <div class="space-y-2.5">
                    <label class="text-[10px] md:text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">Contact Person (CP)</label>
                    <input type="text" wire:model="contact_person" placeholder="Nama penanggung jawab..." class="w-full bg-slate-50 border-none rounded-xl md:rounded-2xl focus:ring-2 focus:ring-red-500/20 py-3.5 md:py-4 px-5 md:px-6 font-semibold text-slate-900 transition-all text-sm md:text-base">
                    @error('contact_person') <span class="text-red-500 text-[10px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                </div>

                {{-- Nomor WhatsApp --}}
                <div class="space-y-2.5">
                    <label class="text-[10px] md:text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">No. WhatsApp / HP</label>
                    <input type="text" wire:model="phone" placeholder="0812xxxx..." class="w-full bg-slate-50 border-none rounded-xl md:rounded-2xl focus:ring-2 focus:ring-red-500/20 py-3.5 md:py-4 px-5 md:px-6 font-semibold text-slate-900 transition-all text-sm md:text-base">
                    @error('phone') <span class="text-red-500 text-[10px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                </div>

                {{-- Email --}}
                <div class="space-y-2.5 md:col-span-2">
                    <label class="text-[10px] md:text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">Alamat Email (Opsional)</label>
                    <input type="email" wire:model="email" placeholder="kontak@perusahaan.com" class="w-full bg-slate-50 border-none rounded-xl md:rounded-2xl focus:ring-2 focus:ring-red-500/20 py-3.5 md:py-4 px-5 md:px-6 font-semibold text-slate-900 transition-all text-sm md:text-base">
                    @error('email') <span class="text-red-500 text-[10px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                </div>

                {{-- Alamat --}}
                <div class="space-y-2.5 md:col-span-2">
                    <label class="text-[10px] md:text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] ml-1">Alamat Kantor / Gudang</label>
                    <textarea wire:model="address" rows="3" placeholder="Jl. Raya Kamal No. 12..." class="w-full bg-slate-50 border-none rounded-xl md:rounded-2xl focus:ring-2 focus:ring-red-500/20 py-3.5 md:py-4 px-5 md:px-6 font-semibold text-slate-900 transition-all resize-none text-sm md:text-base"></textarea>
                    @error('address') <span class="text-red-500 text-[10px] font-bold uppercase ml-1">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        {{-- Action Buttons --}}
        <div class="flex flex-col-reverse sm:flex-row items-center justify-between gap-6 px-2 md:px-6 pb-10">
            <a href="{{ route('suppliers') }}" wire:navigate class="text-[10px] md:text-[11px] font-black text-slate-300 hover:text-slate-600 transition uppercase tracking-[0.3em]">Batal</a>
            
            <button type="submit" class="w-full sm:w-auto group relative inline-flex items-center justify-center px-10 md:px-12 py-4 md:py-5 bg-red-600 hover:bg-red-700 rounded-2xl md:rounded-3xl transition-all duration-300 shadow-xl shadow-red-200 active:scale-95 overflow-hidden">
                <div wire:loading.remove wire:target="save" class="flex items-center gap-3">
                    <span class="text-[10px] md:text-[11px] font-black text-white uppercase tracking-[0.2em]">Simpan Data Mitra</span>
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