<x-superadmin-layout>
    <x-slot name="header">
        <div class="text-blue-100 text-sm mb-1 opacity-80">Superadmin</div>
        <h2 class="font-bold text-3xl text-white leading-tight">Monitor Pengajuan Cuti</h2>
    </x-slot>

    @php
        $kelas = 'rounded-lg border-gray-300 text-sm focus:border-blue-500 focus:ring-blue-500';
        $warna = [
            0  => 'bg-red-100 text-red-700',
            8  => 'bg-green-100 text-green-700',
            9  => 'bg-amber-100 text-amber-800',
            10 => 'bg-gray-100 text-gray-600',
        ];
        $tgl = fn ($d) => \Carbon\Carbon::parse($d)->format('d/m/Y');
    @endphp

    <div class="pt-10 pb-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">{{ session('error') }}</div>
            @endif

            <form method="GET" class="bg-white p-4 rounded-xl border border-gray-200 shadow-sm space-y-3">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    <input type="text" name="cari" value="{{ request('cari') }}"
                           placeholder="Cari kode, nama, atau NIP..." class="{{ $kelas }} md:col-span-2">
                    <select name="step" class="{{ $kelas }}">
                        <option value="">Semua status</option>
                        @foreach($labelStep as $no => $nama)
                            <option value="{{ $no }}" @selected((string) request('step') === (string) $no)>{{ $nama }}</option>
                        @endforeach
                    </select>
                    <select name="jenis_cuti" class="{{ $kelas }}">
                        <option value="">Semua jenis cuti</option>
                        @foreach($jenisCutis as $j)
                            <option value="{{ $j->id }}" @selected((string) request('jenis_cuti') === (string) $j->id)>{{ $j->nama_cuti }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex gap-3">
                    <button class="bg-blue-600 text-white px-6 py-2 rounded-lg text-sm font-semibold hover:bg-blue-700">Terapkan</button>
                    @if(request()->hasAny(['cari', 'step', 'jenis_cuti']))
                        <a href="{{ route('superadmin.pengajuan.index') }}" class="px-4 py-2 text-sm text-gray-500 hover:text-gray-800">Reset</a>
                    @endif
                </div>
            </form>

            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-gray-500 text-xs uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-3 text-left">Kode</th>
                                <th class="px-4 py-3 text-left">Pemohon</th>
                                <th class="px-4 py-3 text-left">Jenis</th>
                                <th class="px-4 py-3 text-left">Tanggal</th>
                                <th class="px-4 py-3 text-left">Status</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($pengajuans as $p)
                                @php $step = (int) $p->approval_step; @endphp
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 font-semibold text-gray-800">
                                        {{ $p->kode_pengajuan }}
                                        @if($p->sumber === 'migrasi')
                                            <span class="ml-1 px-1.5 py-0.5 rounded bg-gray-100 text-gray-500 text-[10px] font-bold">MIGRASI</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-gray-800">{{ $p->user->name ?? '-' }}</div>
                                        <div class="text-xs text-gray-500">{{ $p->user->nip ?? '-' }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">{{ $p->jenisCuti->nama_cuti ?? '-' }}</td>
                                    <td class="px-4 py-3 text-gray-600">
                                        {{ $tgl($p->tanggal_mulai) }} – {{ $tgl($p->tanggal_selesai) }}
                                        <div class="text-xs text-gray-400">{{ $p->durasi_hari }} hari kerja</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $warna[$step] ?? 'bg-blue-100 text-blue-700' }}">
                                            {{ $labelStep[$step] ?? $p->status_label }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('superadmin.pengajuan.show', $p->id) }}" class="text-blue-600 font-semibold hover:underline">Detail</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-4 py-10 text-center text-gray-400">Tidak ada pengajuan ditemukan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <x-paginasi :paginator="$pengajuans" />
            </div>
        </div>
    </div>
</x-superadmin-layout>