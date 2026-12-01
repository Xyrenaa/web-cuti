<x-superadmin-layout>
    <x-slot name="header">
        <div class="text-blue-100 text-sm mb-1 opacity-80">
            <a href="{{ route('superadmin.pegawai.index') }}" class="hover:underline">Data Pegawai</a> / Import Massal
        </div>
        <h2 class="font-bold text-3xl text-white leading-tight">Import Pegawai Massal</h2>
    </x-slot>

    @php
        $label = 'block text-sm font-semibold text-gray-700';
    @endphp

    <div class="pt-10 pb-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- Blok Galat Validasi Baris Excel --}}
            @if(session('import_galat'))
                <div class="bg-red-50 border border-red-200 text-red-900 text-sm rounded-xl px-5 py-4 leading-relaxed">
                    <p class="font-semibold text-red-800 mb-2">
                        {{ session('import_galat_total') }} baris bermasalah. Tidak ada data yang disimpan.
                    </p>
                    <ul class="list-disc pl-5 space-y-1 max-h-60 overflow-y-auto text-red-700">
                        @foreach(session('import_galat') as $galat)
                            <li>{{ $galat }}</li>
                        @endforeach
                    </ul>
                    @if(session('import_galat_total') > count(session('import_galat')))
                        <p class="text-xs text-red-600 mt-2">
                            Menampilkan {{ count(session('import_galat')) }} galat pertama dari {{ session('import_galat_total') }} baris bermasalah.
                        </p>
                    @endif
                </div>
            @endif

            {{-- Galat Umum --}}
            @if(session('error'))
                <div class="bg-red-50 border border-red-200 text-red-900 text-sm rounded-xl px-5 py-4 leading-relaxed">
                    {{ session('error') }}
                </div>
            @endif

            {{-- Langkah Singkat & Tombol Unduh Template --}}
            <div class="bg-blue-50 border border-blue-200 text-blue-900 text-sm rounded-xl px-5 py-4 leading-relaxed space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <p class="font-semibold text-blue-950 mb-1">Langkah Singkat</p>
                        <ol class="list-decimal pl-5 space-y-0.5">
                            <li>Unduh template Excel resmi.</li>
                            <li>Isi data pegawai sesuai aturan kolom dan daftar unit valid di bawah.</li>
                            <li>Unggah kembali file <strong>.xlsx</strong> melalui formulir di bawah.</li>
                        </ol>
                    </div>
                    <a href="{{ route('superadmin.pegawai.import.template') }}"
                       class="shrink-0 inline-flex items-center justify-center bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-blue-700">
                        Unduh Template (.xlsx)
                    </a>
                </div>
            </div>

            {{-- Aturan Pengisian Kolom --}}
            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-3">
                <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide">Aturan Pengisian Kolom</h3>
                <ul class="list-disc pl-5 space-y-1.5 text-sm text-gray-600 leading-relaxed">
                    <li>
                        <code class="px-1.5 py-0.5 rounded bg-gray-100 text-gray-800 text-xs font-semibold">nip</code>
                        wajib <strong>18 digit</strong> dan berformat <strong>Teks</strong> di Excel (agar tidak berubah ke format angka/ilmiah).
                    </li>
                    <li>
                        <code class="px-1.5 py-0.5 rounded bg-gray-100 text-gray-800 text-xs font-semibold">jenis_kelamin</code>
                        diisi <strong>L</strong> atau <strong>P</strong>.
                    </li>
                    <li>
                        <code class="px-1.5 py-0.5 rounded bg-gray-100 text-gray-800 text-xs font-semibold">status_kepegawaian</code>
                        boleh dikosongkan (otomatis terdeteksi dari NIP), atau isi <strong>PNS</strong> / <strong>PPPK</strong>.
                    </li>
                    <li>
                        <code class="px-1.5 py-0.5 rounded bg-gray-100 text-gray-800 text-xs font-semibold">bagian_bidang</code> dan
                        <code class="px-1.5 py-0.5 rounded bg-gray-100 text-gray-800 text-xs font-semibold">sub_bagian_seksi</code>
                        harus ditulis persis seperti daftar nama unit valid di bawah.
                    </li>
                    <li>
                        Batas file: maksimal <strong>500 baris</strong> data, ukuran maksimal <strong>2 MB</strong>, format <strong>.xlsx</strong>.
                    </li>
                </ul>
            </div>

            {{-- Form Unggah File --}}
            <form id="form-import" method="POST" action="{{ route('superadmin.pegawai.import.proses') }}"
                  enctype="multipart/form-data"
                  class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-5">
                @csrf

                <div>
                    <label for="file_pegawai" class="{{ $label }}">
                        File Excel Pegawai (.xlsx) <span class="text-red-500">*</span>
                    </label>
                    <input type="file" id="file_pegawai" name="file_pegawai" accept=".xlsx" required
                           class="mt-1 block w-full rounded-lg border border-gray-300 text-sm text-gray-700 focus:border-blue-500 focus:ring-blue-500 file:mr-4 file:py-2.5 file:px-4 file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                    <p class="text-xs text-gray-400 mt-1">Hanya menerima file .xlsx (maks. 2 MB, maksimal 500 baris pegawai).</p>
                    @error('file_pegawai')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div class="pt-2 flex items-center gap-3">
                    <button type="submit"
                            class="bg-blue-600 text-white px-6 py-2.5 rounded-lg text-sm font-semibold hover:bg-blue-700">
                        Proses Import
                    </button>
                    <a href="{{ route('superadmin.pegawai.index') }}" class="text-sm text-gray-500 hover:text-gray-800">Batal</a>
                </div>
            </form>

            {{-- Tabel Nama Unit Valid --}}
            <div class="bg-white p-6 rounded-xl border border-gray-200 shadow-sm space-y-4">
                <div>
                    <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wide">Daftar Nama Unit Valid</h3>
                    <p class="text-xs text-gray-500 mt-1">
                        Salin nama di bawah ini persis apa adanya ke kolom <strong>bagian_bidang</strong> dan <strong>sub_bagian_seksi</strong>.
                    </p>
                </div>

                <div class="overflow-x-auto rounded-lg border border-gray-200">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-gray-700">Bagian / Bidang</th>
                                <th class="px-4 py-3 text-left font-semibold text-gray-700">Sub Bagian / Seksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @foreach($bagians as $b)
                                @forelse($b->subBagianSeksis as $s)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-2.5 font-medium text-gray-800">{{ $b->nama }}</td>
                                        <td class="px-4 py-2.5 text-gray-600">{{ $s->nama }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td class="px-4 py-2.5 font-medium text-gray-800">{{ $b->nama }}</td>
                                        <td class="px-4 py-2.5 text-gray-400">-</td>
                                    </tr>
                                @endforelse
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    <script>
        document.getElementById('form-import').addEventListener('submit', function (e) {
            if (typeof konfirmasiSubmit !== 'function' || typeof Swal === 'undefined') {
                return;
            }

            e.preventDefault();

            const fileInput = this.elements['file_pegawai'];
            const namaFile  = fileInput.files[0] ? fileInput.files[0].name : '';

            konfirmasiSubmit(this, {
                icon: 'question',
                title: 'Proses Import Pegawai?',
                html: 'File <b>' + escHtml(namaFile) + '</b> akan divalidasi dan seluruh akun pegawai di dalamnya akan dibuat sekaligus.',
                confirmButtonText: 'Ya, Import',
            });
        });
    </script>
</x-superadmin-layout>