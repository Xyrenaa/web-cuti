<x-superadmin-layout>
    <x-slot name="header">
        <div class="print:hidden">
            <div class="text-blue-100 text-sm mb-1 opacity-80">
                <a href="{{ route('superadmin.pegawai.index') }}" class="hover:underline">Data Pegawai</a> /
                <a href="{{ route('superadmin.pegawai.import.form') }}" class="hover:underline">Import Massal</a> / Hasil
            </div>
            <h2 class="font-bold text-3xl text-white leading-tight">Hasil Import Pegawai</h2>
        </div>
    </x-slot>

    @php
        $daftarAkun = $akun ?? $hasil ?? [];
    @endphp

    <div class="pt-10 pb-12 print:py-0">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6 print:max-w-full print:px-0">

            {{-- Ringkasan Jumlah Akun --}}
            <div class="bg-blue-50 border border-blue-200 text-blue-900 rounded-xl px-5 py-4 leading-relaxed print:bg-white print:border-0 print:px-0">
                <p class="text-lg font-bold text-blue-950 print:text-gray-900">
                    {{ count($daftarAkun) }} akun dibuat
                </p>
                <p class="text-sm text-blue-800 mt-0.5 print:text-gray-600">
                    Daftar kredensial awal pegawai hasil import tanggal {{ now()->format('d/m/Y H:i') }}.
                </p>
            </div>

            {{-- Peringatan Merah --}}
            <div class="bg-red-50 border border-red-300 text-red-900 text-sm rounded-xl px-5 py-4 leading-relaxed print:hidden">
                <p class="font-bold text-red-800">
                    Halaman ini hanya tampil sekali, catat atau unduh sekarang.
                </p>
                <p class="text-red-700 mt-1">
                    Kata sandi awal dibuat acak dan sengaja tidak disimpan di session maupun database. Jika halaman ini ditutup atau dimuat ulang, daftar kata sandi tidak dapat ditampilkan kembali.
                </p>
            </div>

            {{-- Tombol Aksi --}}
            <div class="flex flex-wrap items-center gap-3 print:hidden">
                <button type="button" onclick="window.print()"
                        class="bg-blue-600 text-white px-5 py-2.5 rounded-lg text-sm font-semibold hover:bg-blue-700">
                    Cetak Halaman
                </button>
                <button type="button" id="btn-unduh-csv"
                        class="bg-emerald-600 text-white px-5 py-2.5 rounded-lg text-sm font-semibold hover:bg-emerald-700">
                    Unduh CSV
                </button>
                <a href="{{ route('superadmin.pegawai.index') }}"
                   class="text-sm text-gray-500 hover:text-gray-800 ml-auto">
                    Kembali ke Data Pegawai
                </a>
            </div>

            {{-- Tabel Kredensial --}}
            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm print:p-0 print:border-0 print:shadow-none">
                <div class="overflow-x-auto rounded-lg border border-gray-200">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-gray-700">No</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-700">NIP</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-700">Nama</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-700">Password</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse($daftarAkun as $i => $item)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-2.5 text-gray-500">{{ $i + 1 }}</td>
                                    <td class="px-4 py-2.5 font-mono text-gray-900">{{ $item['nip'] }}</td>
                                    <td class="px-4 py-2.5 text-gray-800">{{ $item['nama'] }}</td>
                                    <td class="px-4 py-2.5 font-mono font-semibold text-gray-900">{{ $item['password'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-6 text-center text-gray-500">
                                        Tidak ada akun yang dibuat.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    <script>
        (function () {
            const dataAkun = @js($daftarAkun);
            const btnCsv   = document.getElementById('btn-unduh-csv');

            if (!btnCsv) return;

            function escapeCsv(val) {
                let s = String(val ?? '');
                if (/^[=+\-@\t\r]/.test(s)) {
                    s = "'" + s;
                }
                return '"' + s.replace(/"/g, '""') + '"';
            }

            btnCsv.addEventListener('click', function () {
                const baris = [
                    ['NIP', 'Nama', 'Password'].map(escapeCsv).join(',')
                ];

                dataAkun.forEach(function (item) {
                    baris.push([
                        escapeCsv(item.nip),
                        escapeCsv(item.nama),
                        escapeCsv(item.password)
                    ].join(','));
                });

                const blob = new Blob(['\uFEFF' + baris.join('\r\n')], {
                    type: 'text/csv;charset=utf-8;'
                });

                const url = URL.createObjectURL(blob);
                const a   = document.createElement('a');
                const tgl = new Date().toISOString().slice(0, 10);

                a.href = url;
                a.download = 'kredensial-pegawai-' + tgl + '.csv';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                URL.revokeObjectURL(url);
            });
        })();
    </script>
</x-superadmin-layout>