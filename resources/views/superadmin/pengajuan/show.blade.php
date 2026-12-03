<x-superadmin-layout>
    <x-slot name="header">
        <div class="text-blue-100 text-sm mb-1 opacity-80">
            <a href="{{ route('superadmin.pengajuan.index') }}" class="hover:underline">← Monitor Pengajuan</a>
        </div>
        <h2 class="font-bold text-3xl text-white leading-tight">{{ $pengajuan->kode_pengajuan }}</h2>
    </x-slot>

    @php
        $kelas = 'rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500';
        $step  = (int) $pengajuan->approval_step;
        $tgl   = fn ($d) => \Carbon\Carbon::parse($d)->format('d/m/Y');
        $jenisBerkas = [
            'surat'      => 'Surat Pengajuan',
            'bukti'      => 'Bukti Pendukung',
            'ttd'        => 'Dokumen Tanda Tangan',
            'surat-cuti' => 'Surat Cuti Final',
        ];
        $baris = fn ($label, $nilai) => '<div class="py-2 flex flex-col md:flex-row md:gap-4"><dt class="md:w-48 text-gray-500 text-sm">' . e($label) . '</dt><dd class="font-medium text-gray-800 text-sm">' . ($nilai ?: '-') . '</dd></div>';
    @endphp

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

            {{-- DATA --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                    <h3 class="font-bold text-gray-800 mb-2">Pemohon</h3>
                    <dl class="divide-y divide-gray-100">
                        {!! $baris('Nama', e($pengajuan->user->name ?? '')) !!}
                        {!! $baris('NIP', e($pengajuan->user->nip ?? '')) !!}
                        {!! $baris('Unit kerja', e($pengajuan->user->subBagianSeksi->nama ?? $pengajuan->user->bagianBidang->nama ?? '')) !!}
                    </dl>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                    <h3 class="font-bold text-gray-800 mb-2">Pengajuan</h3>
                    <dl class="divide-y divide-gray-100">
                        {!! $baris('Jenis cuti', e($pengajuan->jenisCuti->nama_cuti ?? '')) !!}
                        {!! $baris('Tanggal', e($tgl($pengajuan->tanggal_mulai) . ' – ' . $tgl($pengajuan->tanggal_selesai) . ' (' . $pengajuan->durasi_hari . ' hari kerja)')) !!}
                        {!! $baris('Alasan', e($pengajuan->alasan)) !!}
                        {!! $baris('Lokasi', e($pengajuan->lokasi)) !!}
                        {!! $baris('Telepon', e($pengajuan->telepon ?? '-')) !!}
                        {!! $baris('PLH', e($pengajuan->plh->name ?? '')) !!}
                        {!! $baris('Status', e($labelStep[$step] ?? $pengajuan->status_label)) !!}
                        @if($pengajuan->catatan_penolakan)
                            {!! $baris('Catatan', e($pengajuan->catatan_penolakan)) !!}
                        @endif
                    </dl>
                </div>
            </div>

            {{-- BERKAS --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                <h3 class="font-bold text-gray-800 mb-3">Berkas</h3>
                @php $adaBerkas = false; @endphp
                <div class="space-y-3">
                    @foreach($jenisBerkas as $kode => $label)
                        @php $daftar = $pengajuan->daftarBerkas($kode); @endphp
                        @if(count($daftar))
                            @php $adaBerkas = true; @endphp

                            @if($kode === 'ttd')
                                {{-- Dokumen bertanda tangan: dropdown agar hemat tempat --}}
                                <details class="rounded-lg border border-gray-200 p-3">
                                    <summary class="text-xs uppercase tracking-wider text-gray-500 cursor-pointer select-none">
                                        {{ $label }} ({{ count($daftar) }} versi)
                                    </summary>
                                    <ul class="space-y-1 mt-2">
                                        @foreach($daftar as $i => $b)
                                            <li>
                                                <a href="{{ $pengajuan->urlBerkas($kode, $i) }}" target="_blank" rel="noopener"
                                                class="text-blue-600 text-sm font-semibold hover:underline">
                                                    {{ \App\Models\PengajuanCuti::namaBerkas($b['path'] ?? null, $b['nama'] ?? null) }}
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </details>
                            @else
                                {{-- Surat, bukti, dan surat cuti final: tampilan lama --}}
                                <div>
                                    <div class="text-xs uppercase tracking-wider text-gray-400 mb-1">{{ $label }}</div>
                                    <ul class="space-y-1">
                                        @foreach($daftar as $i => $b)
                                            <li>
                                                <a href="{{ $pengajuan->urlBerkas($kode, $i) }}" target="_blank" rel="noopener"
                                                class="text-blue-600 text-sm font-semibold hover:underline">
                                                    {{ \App\Models\PengajuanCuti::namaBerkas($b['path'] ?? null, $b['nama'] ?? null) }}
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        @endif
                    @endforeach

                    @unless($adaBerkas)
                        <p class="text-sm text-gray-400">Tidak ada berkas.</p>
                    @endunless
                </div>
            </div>

            {{-- RIWAYAT --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-5">
                <h3 class="font-bold text-gray-800 mb-3">Riwayat Persetujuan</h3>
                @if($riwayat->isEmpty())
                    <p class="text-sm text-gray-400">
                        Belum ada riwayat. Riwayat baru tercatat sejak fitur ini aktif, dan data migrasi tidak memilikinya.
                    </p>
                @else
                    <ol class="relative border-l border-gray-200 ml-2 space-y-4">
                        @foreach($riwayat as $r)
                            <li class="ml-4">
                                <div class="absolute -left-1.5 mt-1.5 w-3 h-3 rounded-full {{ str_contains((string) $r->peran, 'override') ? 'bg-red-500' : 'bg-blue-500' }}"></div>
                                <div class="text-xs text-gray-400">{{ $r->terjadi_pada->format('d/m/Y H:i') }}</div>
                                <div class="text-sm text-gray-800">
                                    <span class="font-semibold">{{ $r->pelaku->name ?? 'Sistem' }}</span>
                                    <span class="text-gray-500">({{ $r->peran ?? '-' }})</span>
                                </div>
                                <div class="text-sm text-gray-600">
                                    {{ isset($r->step_dari) ? ($labelStep[$r->step_dari] ?? $r->step_dari) : '–' }}
                                    →
                                    {{ $labelStep[$r->step_ke] ?? $r->step_ke }}
                                </div>
                                @if($r->catatan)
                                    <div class="text-sm text-gray-500 italic mt-0.5">“{{ $r->catatan }}”</div>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>

            {{-- OVERRIDE --}}
            <div class="bg-white rounded-xl border border-red-200 shadow-sm p-5">
                <h3 class="font-bold text-red-700 mb-1">Ubah Posisi Alur (Override)</h3>
                @if($bisaOverride)
                    <p class="text-sm text-gray-500 mb-4">
                        Memindahkan pengajuan ke meja lain, misalnya saat pejabat berhalangan. Superadmin tidak dapat
                        memberi persetujuan final. Setiap tindakan tercatat permanen di riwayat beserta alasannya.
                    </p>
                    <form method="POST" action="{{ route('superadmin.pengajuan.override', $pengajuan->id) }}"
                          class="grid grid-cols-1 md:grid-cols-3 gap-3 items-start"
                          onsubmit="return confirm('Ubah alur pengajuan ini? Tindakan tercatat permanen.')">
                        @csrf
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Pindahkan ke</label>
                            <select name="step_tujuan" required class="{{ $kelas }} w-full">
                                <option value="">— pilih —</option>
                                @foreach($labelStep as $no => $nama)
                                    @continue(in_array($no, [8, $step], true))
                                    <option value="{{ $no }}" @selected((string) old('step_tujuan') === (string) $no)>{{ $no }} · {{ $nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs text-gray-500 mb-1">Alasan (minimal 10 karakter)</label>
                            <textarea name="alasan" rows="2" required minlength="10" maxlength="500"
                                      class="{{ $kelas }} w-full">{{ old('alasan') }}</textarea>
                        </div>
                        <div class="md:col-span-3 flex justify-end">
                            <button class="bg-red-600 text-white px-5 py-2 rounded-lg text-sm font-semibold hover:bg-red-700">Terapkan Override</button>
                        </div>
                    </form>
                @else
                    <p class="text-sm text-gray-500">Pengajuan yang sudah disetujui final atau dibatalkan tidak dapat diubah alurnya.</p>
                @endif
            </div>
        </div>
    </div>
</x-superadmin-layout>