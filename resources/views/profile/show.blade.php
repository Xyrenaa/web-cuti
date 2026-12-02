<x-app-layout>
    <!-- Header Biru -->
    <div class="bg-[#2A65F3] w-full py-8 px-4 sm:px-6 lg:px-24 shadow-md">
        <div class="text-blue-100 text-sm mb-2 font-medium tracking-wide">Beranda / Profil</div>
        <h1 class="text-white text-3xl font-bold">Profil</h1>
    </div>

    <!-- Wrapper Konten Utama -->
    <div class="relative min-h-screen bg-[#F8FAFC] py-10 px-4 sm:px-6 lg:px-24 overflow-hidden">
        
        <!-- Watermark Logo -->
        <div class="absolute inset-0 flex justify-center items-center pointer-events-none opacity-[0.03] z-0">
            <img src="{{ asset('img/Logo Otban.png') }}" class="w-full max-w-3xl object-contain" alt="Watermark" />
        </div>

        <div class="max-w-5xl mx-auto relative z-10">
            <h2 class="text-3xl font-bold text-center text-gray-800 mb-8">Profil Pengguna</h2>
            @if (session('status') === 'profile-updated')
        <div class="mb-6 rounded-lg bg-green-50 border border-green-200 text-green-700 text-sm font-medium px-4 py-3">Profil berhasil diperbarui.</div>
    @endif

            <!-- Card Profil -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-8">
                
                <!-- Top Section: Avatar & Nama -->
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6 mb-8 border-b border-gray-100 pb-8">
                    <div class="flex items-center gap-5">
                        <!-- Avatar Inisial Dinamis -->
                        @php
                            $nameParts = explode(' ', $user->name);
                            $initials = collect($nameParts)->map(fn($n) => substr($n, 0, 1))->take(2)->join('');
                        @endphp
                        <div class="w-20 h-20 rounded-full bg-blue-50 flex items-center justify-center text-[#2A65F3] text-2xl font-bold uppercase shrink-0 overflow-hidden relative shadow-sm border border-blue-100">
                            @if($user->avatar)
                                <!-- Jika ada foto di database -->
                                <img src="{{ asset('storage/avatars/' . $user->avatar) }}" alt="Foto Profil" class="w-full h-full object-cover">
                            @else
                                <!-- Jika belum ada foto, tampilkan inisial -->
                                {{ $initials }}
                            @endif
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-gray-900">{{ $user->name }}</h3>
                            <p class="text-sm text-gray-500 mt-1">
                                @if($user->subBagianSeksi && $user->bagianBidang)
                                    {{-- Pegawai biasa: tetap tampilkan unit kerjanya seperti sebelumnya --}}
                                    {{ $user->subBagianSeksi->nama }} — {{ $user->bagianBidang->nama }}
                                @elseif($user->bagianBidang)
                                    {{-- Kepala Bidang/Bagian/TU: tidak punya sub-unit sendiri, jadi tampilkan jabatannya --}}
                                    {{ $user->nama_jabatan}} — {{ $user->bagianBidang->nama }}
                                @elseif($user->subBagianSeksi)
                                    {{ $user->nama_jabatan}} — {{ $user->subBagianSeksi->nama }}
                                @else
                                    {{-- Kepala Kantor (atau akun lain tanpa unit spesifik): jangan tampilkan "Pegawai — Instansi" --}}
                                    {{ $user->nama_jabatan}}
                                @endif
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('profile.edit') }}" class="px-5 py-2.5 bg-[#2A65F3] text-white text-sm font-semibold rounded-md hover:bg-blue-700 transition flex items-center gap-2 shadow-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                        Edit Profil
                    </a>
                </div>

                <!-- Bottom Section: Data Diri -->
                <h4 class="text-xs font-bold text-[#2A65F3] tracking-widest uppercase mb-6">Detail Informasi Karyawan</h4>
                
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <!-- Baris 1 -->
    <div>
        <label class="block text-xs font-semibold text-gray-500 mb-2">Nama Lengkap</label>
        <div class="w-full bg-gray-50 border border-gray-200 rounded-md px-4 py-2.5 text-sm text-gray-700">{{ $user->name }}</div>
    </div>
    <div>
        <label class="block text-xs font-semibold text-gray-500 mb-2">NIP (Nomor Induk Pegawai)</label>
        <div class="w-full bg-gray-50 border border-gray-200 rounded-md px-4 py-2.5 text-sm text-gray-700">{{ $user->nip ?? '-' }}</div>
    </div>

    <!-- Baris 2 -->
    <div>
        <label class="block text-xs font-semibold text-gray-500 mb-2">Alamat Email</label>
        <div class="w-full bg-gray-50 border border-gray-200 rounded-md px-4 py-2.5 text-sm text-gray-700">{{ $user->email }}</div>
    </div>
    <div>
        <label class="block text-xs font-semibold text-gray-500 mb-2">Nomor Telepon</label>
        <div class="w-full bg-gray-50 border border-gray-200 rounded-md px-4 py-2.5 text-sm text-gray-700">{{ $user->telepon ?: '-' }}</div>
    </div>

    <!-- Baris 3 -->
      <div>
        <label class="block text-xs font-semibold text-gray-500 mb-2">Tanggal Bergabung</label>
        <div class="w-full bg-gray-50 border border-gray-200 rounded-md px-4 py-2.5 text-sm text-gray-700">{{ $user->created_at ? $user->created_at->format('d/m/Y') : '-' }}</div>
    </div>
    <div>
        <label class="block text-xs font-semibold text-gray-500 mb-2">Sub-Bagian / Seksi</label>
        <div class="w-full bg-gray-50 border border-gray-200 rounded-md px-4 py-2.5 text-sm text-gray-700">{{ $user->subBagianSeksi->nama ?? '-' }}</div>
    </div>
   
</div>


            </div>
        </div>
    </div>
</x-app-layout>