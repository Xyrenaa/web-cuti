<x-admin-layout>
    <div class="py-12">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div>
                <h2 class="text-2xl font-bold text-gray-800">Migrasi Riwayat Cuti dari Excel</h2>
                <p class="text-sm text-gray-500 mt-1">Untuk memasukkan rekap cuti lama yang masih dicatat di Excel.</p>
            </div>

            @if($errors->any())
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">{{ $errors->first() }}</div>
            @endif

            @php $l = session('laporan'); @endphp

            @if($l)
                <div class="rounded-xl border px-5 py-4 {{ $l['disimpan'] ? 'bg-green-50 border-green-300 text-green-900' : 'bg-amber-50 border-amber-300 text-amber-900' }}">
                    <p class="font-bold">
                        {{ $l['disimpan'] ? 'Data TERSIMPAN.' : 'SIMULASI: belum ada data yang disimpan.' }}
                    </p>
                    @unless($l['disimpan'])
                        <p class="text-sm mt-1">Kalau hasilnya sudah benar, unggah file yang sama lagi dengan kotak "Simpan ke database" dicentang.</p>
                    @endunless
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div class="bg-white rounded-xl border border-gray-200 p-4"><div class="text-xs text-gray-500">Baris dibaca</div><div class="text-2xl font-bold text-gray-800">{{ $l['total'] }}</div></div>
                    <div class="bg-white rounded-xl border border-gray-200 p-4"><div class="text-xs text-gray-500">{{ $l['disimpan'] ? 'Ditambahkan' : 'Akan ditambahkan' }}</div><div class="text-2xl font-bold text-green-700">{{ $l['baru'] }}</div></div>
                    <div class="bg-white rounded-xl border border-gray-200 p-4"><div class="text-xs text-gray-500">Sudah ada (dilewati)</div><div class="text-2xl font-bold text-gray-600">{{ $l['sudah_ada'] }}</div></div>
                    <div class="bg-white rounded-xl border border-gray-200 p-4"><div class="text-xs text-gray-500">Bermasalah</div><div class="text-2xl font-bold {{ $l['bermasalah'] ? 'text-red-600' : 'text-gray-800' }}">{{ $l['bermasalah'] }}</div></div>
                </div>

                @if(count($l['masalah']))
                    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                        <div class="px-5 py-3 border-b border-gray-100 font-bold text-gray-800">Baris bermasalah (tidak diproses)</div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead class="bg-gray-50 text-gray-500 text-xs uppercase tracking-wider">
                                    <tr><th class="px-4 py-2 text-left w-24">Baris Excel</th><th class="px-4 py-2 text-left">Masalah</th></tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @foreach($l['masalah'] as $m)
                                        <tr><td class="px-4 py-2 font-semibold">{{ $m['baris'] }}</td><td class="px-4 py-2 text-gray-700">{{ $m['pesan'] }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if($l['bermasalah'] > count($l['masalah']))
                            <div class="px-5 py-2 text-xs text-gray-500">Menampilkan {{ count($l['masalah']) }} dari {{ $l['bermasalah'] }} baris bermasalah.</div>
                        @endif
                    </div>
                @endif

                @if(count($l['dampak']))
                    <div class="bg-white rounded-xl border border-amber-300 shadow-sm overflow-hidden">
                        <div class="px-5 py-3 border-b border-amber-200 bg-amber-50 font-bold text-amber-900">Pegawai yang saldo tahun berjalannya terpengaruh</div>
                        <p class="px-5 py-3 text-sm text-gray-600">
                            Riwayat ini menambah pemakaian kuota tahun {{ now()->year }}. Kalau cuti-cuti ini <strong>sudah</strong> terhitung saat kuota awal pegawai
                            disesuaikan dari Excel, saldonya akan terhitung dobel. Bandingkan sisa cuti di Rekap dengan sisa di Excel,
                            lalu koreksi lewat <em>Koreksi individu</em> (kurangi "Koreksi terpakai" sebesar hari di bawah, isi alasan).
                        </p>
                        <table class="min-w-full text-sm">
                            <thead class="bg-gray-50 text-gray-500 text-xs uppercase tracking-wider">
                                <tr><th class="px-4 py-2 text-left">Pegawai</th><th class="px-4 py-2 text-right">Hari ditambahkan</th></tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($l['dampak'] as $d)
                                    <tr><td class="px-4 py-2">{{ $d['nama'] }}</td><td class="px-4 py-2 text-right font-semibold">{{ $d['hari'] }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            @endif

            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-lg font-bold text-orange-600 mb-2">Unggah REKAP CUTI.xlsx</h3>
                <ul class="text-sm text-gray-600 list-disc ml-5 mb-4 space-y-1">
                    <li>Format <strong>.xlsx</strong>, maksimal 5 MB. Data dibaca dari sheet bernama <strong>DATA CUTI</strong>; sheet lain diabaikan.</li>
                    <li>Baris pertama berisi judul kolom: <strong>NAMA, JENIS, KODE, TANGGAL, MULAI, SELESAI, LAMA</strong>. Kolom <strong>NIP</strong> boleh ditambahkan (format Teks) agar pencocokan pegawai pasti.</li>
                    <li>Pegawai harus sudah terdaftar di sistem. Baris dengan status <strong>CANCEL</strong> dicatat sebagai dibatalkan.</li>
                    <li>Aman diunggah berulang: riwayat yang sama tidak akan ganda. Pegawai tidak menerima notifikasi untuk data lama.</li>
                    <li>Tahun yang sudah ditutup lewat <em>Tutup Tahun</em> tidak bisa ditambah riwayatnya lagi.</li>
                    <li>Kuota (jatah/saldo) tidak diubah oleh import ini. Atur lewat <em>Koreksi individu</em> atau <em>Jatah massal</em> di halaman Rekap.</li>
                </ul>

                <form action="{{ route('admin.migrasi.rekap') }}" method="POST" enctype="multipart/form-data"
                      x-data="{ simpan: false }"
                      @submit="if (simpan && !confirm('Simpan riwayat ke database? Pastikan hasil simulasi sudah benar.')) $event.preventDefault()">
                    @csrf
                    <input type="file" name="file_rekap" accept=".xlsx" required
                           class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100 mb-4">

                    <label class="flex items-center gap-2 text-sm text-gray-700 mb-4">
                        <input type="checkbox" name="simpan" value="1" x-model="simpan" class="rounded border-gray-300 text-orange-600">
                        Simpan ke database (kosongkan untuk simulasi saja)
                    </label>

                    <button type="submit" class="px-4 py-2 rounded shadow text-white"
                            :class="simpan ? 'bg-orange-600 hover:bg-orange-700' : 'bg-gray-600 hover:bg-gray-700'"
                            x-text="simpan ? 'Simpan Riwayat Cuti' : 'Periksa (Simulasi)'">Periksa (Simulasi)</button>
                </form>
            </div>
        </div>
    </div>
</x-admin-layout>