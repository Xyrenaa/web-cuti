<x-superadmin-layout>
    <x-slot name="header">
        <div class="text-blue-100 text-sm mb-1 opacity-80">Superadmin</div>
        <h2 class="font-bold text-3xl text-white leading-tight">Hari Libur</h2>
    </x-slot>

    @php $kelas = 'rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500'; @endphp

    <div class="pt-10 pb-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">{{ $errors->first() }}</div>
            @endif

            <div class="bg-amber-50 border border-amber-200 text-amber-800 text-sm rounded-xl px-4 py-3">
                Data dari API bersifat tidak resmi. Setelah sinkronisasi, cocokkan jumlah dan tanggal dengan SKB 3 Menteri.
                Cuti bersama saat ini
                <strong>{{ $cutiBersamaDihitung ? 'DIHITUNG' : 'TIDAK dihitung' }}</strong>
                sebagai hari libur saat menghitung durasi cuti.
            </div>

            <div class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm flex flex-wrap items-end gap-3">
                <form method="GET" class="flex items-end gap-2">
                    <div>
                        <label class="block text-xs text-gray-500 mb-1">Tahun</label>
                        <input type="number" name="tahun" value="{{ $tahun }}" min="2020" max="2100" class="{{ $kelas }} w-28">
                    </div>
                    <button class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg text-sm font-semibold hover:bg-gray-200">Tampilkan</button>
                </form>

                <form method="POST" action="{{ route('superadmin.hari-libur.sinkron') }}" class="ml-auto"
                      onsubmit="return confirm('Ambil data hari libur {{ $tahun }} dari API?')">
                    @csrf
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                    <button class="bg-blue-600 text-white px-5 py-2 rounded-lg text-sm font-semibold hover:bg-blue-700">
                        Sinkronkan {{ $tahun }} dari API
                    </button>
                </form>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div class="bg-white rounded-xl border border-gray-200 p-4">
                    <div class="text-xs text-gray-500">Libur nasional {{ $tahun }}</div>
                    <div class="text-2xl font-bold text-gray-800">{{ $jumlahNasional }}</div>
                </div>
                <div class="bg-white rounded-xl border border-gray-200 p-4">
                    <div class="text-xs text-gray-500">Cuti bersama {{ $tahun }}</div>
                    <div class="text-2xl font-bold text-gray-800">{{ $jumlahCutiBersama }}</div>
                </div>
            </div>

            <form method="POST" action="{{ route('superadmin.hari-libur.store') }}"
                  class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
                @csrf
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Tanggal</label>
                    <input type="date" name="tanggal" required class="{{ $kelas }} w-full">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs text-gray-500 mb-1">Keterangan</label>
                    <input type="text" name="keterangan" maxlength="255" required class="{{ $kelas }} w-full">
                </div>
                <div>
                    <label class="block text-xs text-gray-500 mb-1">Jenis</label>
                    <select name="jenis" class="{{ $kelas }} w-full">
                        <option value="nasional">Libur nasional</option>
                        <option value="cuti_bersama">Cuti bersama</option>
                    </select>
                </div>
                <button class="bg-emerald-600 text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-emerald-700">+ Tambah / Koreksi</button>
            </form>

            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-gray-500 text-xs uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3 text-left">Tanggal</th>
                                <th class="px-4 py-3 text-left">Keterangan</th>
                                <th class="px-4 py-3 text-left">Jenis</th>
                                <th class="px-4 py-3 text-left">Sumber</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($libur as $h)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 font-semibold text-gray-800">{{ $h->tanggal->translatedFormat('l, d F Y') }}</td>
                                    <td class="px-4 py-3 text-gray-700">{{ $h->keterangan }}</td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $h->jenis === 'nasional' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $h->jenis === 'nasional' ? 'Nasional' : 'Cuti bersama' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-gray-500">{{ ucfirst($h->sumber) }}</td>
                                    <td class="px-4 py-3 text-right">
                                        <form method="POST" action="{{ route('superadmin.hari-libur.destroy', $h->id) }}"
                                              onsubmit="return confirm('Hapus hari libur ini?')">
                                            @csrf @method('DELETE')
                                            <button class="text-red-600 font-semibold hover:underline">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-10 text-center text-gray-400">Belum ada data untuk {{ $tahun }}.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-superadmin-layout>