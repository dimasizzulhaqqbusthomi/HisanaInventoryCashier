<x-guest-layout>
    <div class="flex min-h-screen">
        <div class="hidden lg:flex lg:w-1/2 relative bg-red-700 items-center justify-center p-12 overflow-hidden">
            <div class="absolute inset-0 z-0">
                <img src="https://images.unsplash.com/photo-1559329007-40df8a9345d8?w=500&auto=format&fit=crop&q=60&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxzZWFyY2h8NHx8cmVzdGF1cmFudCUyMGtpdGNoZW58ZW58MHx8MHx8fDA%3D" 
                     class="w-full h-full object-cover opacity-30 mix-blend-overlay" alt="Hisana Background">
                <div class="absolute inset-0 bg-gradient-to-t from-red-900 via-transparent to-transparent"></div>
            </div>

            <div class="relative z-10 text-white max-w-lg">
                <div class="flex items-center space-x-4 mb-10">
                    <div class="bg-white p-2 rounded-xl shadow-lg flex-shrink-0">
                        <img src="{{ asset('storage/logo/hisana.png') }}" 
                            alt="Logo Hisana" 
                            class="h-12 w-auto object-contain">
                    </div>

                    <div class="border-l-2 border-white/30 pl-4">
                        <span class="block font-black text-2xl tracking-tighter leading-none text-white">HISANA TELANG</span>
                        <span class="text-[10px] font-bold opacity-80 uppercase tracking-[0.2em] text-white/90">Sistem Manajemen Inventori & Kasir</span>
                    </div>
                </div>

                <h1 class="text-5xl font-extrabold mb-6 leading-tight">
                    Kelola Inventori <br><span class="text-yellow-400">Lebih Efisien.</span>
                </h1>
                <p class="text-red-50 text-lg mb-10 leading-relaxed">
                    Sistem Manajemen Inventori terintegrasi untuk memantau performa penjualan dan optimasi layanan di wilayah Telang.
                </p>

                <div class="grid grid-cols-1 gap-4 text-sm font-medium">
                    <div class="flex items-center bg-white/10 backdrop-blur-md rounded-lg p-4 border border-white/20">
                        <div class="bg-yellow-400 text-red-900 rounded-full p-1 mr-4 text-lg leading-none"></div>
                        Real-time Sales Analytics
                    </div>
                    <div class="flex items-center bg-white/10 backdrop-blur-md rounded-lg p-4 border border-white/20">
                        <div class="bg-yellow-400 text-red-900 rounded-full p-1 mr-4 text-lg leading-none"></div>
                        Manajemen Stok & Inventori
                    </div>
                    <div class="flex items-center bg-white/10 backdrop-blur-md rounded-lg p-4 border border-white/20">
                        <div class="bg-yellow-400 text-red-900 rounded-full p-1 mr-4 text-lg leading-none"></div>
                        Sistem Kasir Terintegrasi
                    </div>
                </div>
            </div>
        </div>

        <div class="w-full lg:w-1/2 flex items-center justify-center bg-white p-8 sm:p-12">
            <div class="w-full max-w-md">
                <div class="mb-8 text-center lg:text-left">
                    <h2 class="text-3xl font-bold text-gray-900">Lupa Password?</h2>
                    <p class="text-gray-500 mt-2">Masukkan email terdaftar untuk reset password</p>
                </div>

                @session('status')
                    <div class="mb-6 p-4 rounded-xl bg-green-50 border border-green-200 text-sm font-medium text-green-600 shadow-sm">
                        {{ $value }}
                    </div>
                @endsession

                <x-validation-errors class="mb-6" />

                <form method="POST" action="{{ route('password.email') }}" class="space-y-6">
                    @csrf

                    <div>
                        <x-label for="email" value="{{ __('Email Kantor') }}" class="text-gray-700 font-semibold" />
                        <x-input id="email" class="block w-full px-4 py-3 border-gray-200 focus:border-red-600 focus:ring-red-600 rounded-xl shadow-sm transition mt-1" 
                                 type="email" name="email" :value="old('email')" required autofocus placeholder="admin@hisana.com" />
                    </div>

                    <div>
                        <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-white font-bold py-3 rounded-xl shadow-lg shadow-red-100 transform transition active:scale-95 flex justify-center items-center">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                            {{ __('Kirim Link Reset') }}
                        </button>
                    </div>
                </form>

                <div class="mt-8 text-center">
                    <a href="{{ route('login') }}" class="text-sm font-bold text-red-600 hover:text-red-800 transition flex items-center justify-center">

                        Kembali ke Login
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-guest-layout>