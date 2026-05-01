<x-guest-layout>
    <div class="flex min-h-screen">
        {{--  --}}
        <div class="hidden lg:flex lg:w-1/2 relative bg-red-700 items-center justify-center p-12 overflow-hidden">
            <div class="absolute inset-0 z-0">
                <img src="https://images.unsplash.com/photo-1559329007-40df8a9345d8?w=500&auto=format&fit=crop&q=60" 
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
                    Keamanan Akun <br><span class="text-yellow-400">Prioritas Kami.</span>
                </h1>
                <p class="text-red-50 text-lg mb-10 leading-relaxed">
                    Perbarui kata sandi Anda secara berkala untuk menjaga integritas data operasional dan keamanan transaksi di outlet Hisana Telang.
                </p>

                <div class="grid grid-cols-1 gap-4 text-sm font-medium">
                    <div class="flex items-center bg-white/10 backdrop-blur-md rounded-lg p-4 border border-white/20">
                        <div class="w-2 h-2 bg-yellow-400 rounded-full mr-4 shadow-[0_0_10px_#facc15]"></div>
                        Proteksi Data Terenkripsi
                    </div>
                    <div class="flex items-center bg-white/10 backdrop-blur-md rounded-lg p-4 border border-white/20">
                        <div class="w-2 h-2 bg-yellow-400 rounded-full mr-4 shadow-[0_0_10px_#facc15]"></div>
                        Akses Admin Terverifikasi
                    </div>
                </div>
            </div>
        </div>

        {{-- KOLOM KANAN: FORM RESET PASSWORD --}}
        <div class="w-full lg:w-1/2 flex items-center justify-center bg-white p-8">
            <div class="w-full max-w-md">
                <div class="mb-10 text-center lg:text-left">
                    <h2 class="text-3xl font-bold text-gray-900">Atur Ulang Password</h2>
                    <p class="text-gray-500 mt-2">Silakan masukkan kata sandi baru untuk akun Anda.</p>
                </div>

                <x-validation-errors class="mb-6" />

                <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
                    @csrf

                    <input type="hidden" name="token" value="{{ $request->route('token') }}">

                    {{-- EMAIL (Read Only/Auto-filled) --}}
                    <div>
                        <x-label for="email" value="{{ __('Konfirmasi Email') }}" class="text-gray-700 mb-1 font-semibold" />
                        <x-input id="email" class="block w-full px-4 py-3 bg-gray-50 border-gray-200 text-gray-500 rounded-xl cursor-not-allowed" 
                                 type="email" name="email" :value="old('email', $request->email)" required readonly />
                    </div>

                    {{-- NEW PASSWORD --}}
                    <div x-data="{ show: false }">
                        <x-label for="password" value="{{ __('Kata Sandi Baru') }}" class="text-gray-700 mb-1 font-semibold" />
                        <div class="relative">
                            <x-input id="password" 
                                     class="block w-full px-4 py-3 pr-12 border-gray-200 focus:border-red-600 focus:ring-red-600 rounded-xl transition duration-200 shadow-sm" 
                                     x-bind:type="show ? 'text' : 'password'" 
                                     name="password" required autocomplete="new-password" placeholder="••••••••" />
                            <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 px-4 flex items-center text-gray-400 hover:text-red-600">
                                <svg x-show="show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                <svg x-show="!show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.976 9.976 0 012.146-3.559M11 11l5 5m4-9.274a9.956 9.956 0 011.084 1.274C19.268 16.057 15.478 19 12 19a9.965 9.965 0 01-1.125-.065M9.172 9.172L5.121 5.121m10.585 10.585l4.061 4.061M12 7c.88 0 1.705.253 2.403.684M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            </button>
                        </div>
                    </div>

                    {{-- CONFIRM PASSWORD --}}
                    <div>
                        <x-label for="password_confirmation" value="{{ __('Konfirmasi Kata Sandi') }}" class="text-gray-700 mb-1 font-semibold" />
                        <x-input id="password_confirmation" 
                                 class="block w-full px-4 py-3 border-gray-200 focus:border-red-600 focus:ring-red-600 rounded-xl transition duration-200 shadow-sm" 
                                 type="password" name="password_confirmation" required autocomplete="new-password" placeholder="••••••••" />
                    </div>

                    <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-white font-bold py-3 px-4 rounded-xl shadow-lg shadow-red-200 transform transition active:scale-95 flex justify-center items-center">
                        {{ __('Simpan Kata Sandi Baru') }}
                    </button>
                </form>

                <div class="mt-10 pt-6 border-t border-gray-100 text-center">
                    <a href="{{ route('login') }}" class="text-sm text-red-600 font-bold hover:text-red-700 transition">
                        <i class="fas fa-arrow-left mr-2"></i> Kembali ke Login
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-guest-layout>