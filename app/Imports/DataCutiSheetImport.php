<?php

namespace App\Imports;

use App\Models\{JenisCuti, PengajuanCuti, SaldoCutiTahunan, User};
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\{ToCollection, WithHeadingRow};
use PhpOffice\PhpSpreadsheet\Shared\Date;

class DataCutiSheetImport implements ToCollection, WithHeadingRow
{
    private const ALIAS_JENIS = [
        'cuti tahunan'               => 'Cuti Tahunan',
        'cuti sakit'                 => 'Cuti Sakit',
        'cuti karena alasan penting' => 'Cuti Alasan Penting',
        'cuti alasan penting'        => 'Cuti Alasan Penting',
        'cuti besar'                 => 'Cuti Besar',
        'cuti melahirkan'            => 'Cuti Melahirkan',
    ];

    // Nama di Excel yang tidak bisa dicocokkan otomatis => NIP
    private const ALIAS_NAMA_KE_NIP = [
        'MOCHAMMAD MEGA HERDIYANSYA' => '198405222007121003',
    ];

    private const BULAN = [
        'januari' => 1, 'februari' => 2, 'maret' => 3, 'april' => 4, 'mei' => 5, 'juni' => 6,
        'juli' => 7, 'agustus' => 8, 'september' => 9, 'oktober' => 10, 'november' => 11, 'desember' => 12,
    ];

    /** Dibaca controller setelah import selesai. */
    public array $laporan = [
        'total' => 0, 'baru' => 0, 'sudah_ada' => 0, 'bermasalah' => 0,
        'masalah' => [],   // [['baris' => int, 'pesan' => string], ...] maksimal 200
        'dampak'  => [],   // [user_id => ['nama' => string, 'hari' => int]]
    ];

    public function __construct(private bool $simpan = false) {}

    public function collection(Collection $rows): void
    {
        $tahunTutup  = SaldoCutiTahunan::query()->distinct()->pluck('tahun')->flip();
        $semuaJenis  = JenisCuti::all()->keyBy(fn ($j) => mb_strtolower($j->nama_cuti));
        $kodeDipakai = PengajuanCuti::pluck('kode_pengajuan')->flip()->all();

        $kunciAda = [];
        PengajuanCuti::get(['user_id', 'jenis_cuti_id', 'tanggal_mulai', 'tanggal_selesai'])
            ->each(function ($p) use (&$kunciAda) {
                $kunciAda[implode('|', [
                    $p->user_id, $p->jenis_cuti_id,
                    Carbon::parse($p->tanggal_mulai)->toDateString(),
                    Carbon::parse($p->tanggal_selesai)->toDateString(),
                ])] = true;
            });

        $tahunIni = (int) now()->year;
        $baruBaris = [];

        foreach ($rows as $i => $row) {
            $no         = $i + 2;   // nomor baris di Excel (baris 1 = judul)
            $nama       = trim((string) ($row['nama'] ?? ''));
            $jenisExcel = trim((string) ($row['jenis'] ?? ''));
            $kodeExcel  = trim((string) ($row['kode'] ?? ''));

            if ($nama === '' && $jenisExcel === '') continue;   // baris kosong
            $this->laporan['total']++;

            if ($nama === '' || $jenisExcel === '') {
                $this->masalah($no, 'kolom NAMA atau JENIS kosong');
                continue;
            }

            $user = $this->cariUser($nama, $row['nip'] ?? null);
            if (! $user) {
                $this->masalah($no, "pegawai '{$nama}' tidak ditemukan, atau namanya cocok dengan lebih dari satu orang (isi kolom NIP untuk memastikan)");
                continue;
            }

            $namaJenis = self::ALIAS_JENIS[mb_strtolower($jenisExcel)] ?? $jenisExcel;
            $jenis     = $semuaJenis[mb_strtolower($namaJenis)] ?? null;
            if (! $jenis) {
                $this->masalah($no, "jenis cuti '{$jenisExcel}' tidak dikenal");
                continue;
            }

            $mulai   = $this->parseTanggal($row['mulai'] ?? null);
            $selesai = $this->parseTanggal($row['selesai'] ?? null) ?? $mulai;
            if (! $mulai) {
                $this->masalah($no, 'tanggal MULAI kosong atau tidak terbaca');
                continue;
            }
            if ($selesai < $mulai) {
                $this->masalah($no, 'tanggal SELESAI lebih awal dari tanggal MULAI');
                continue;
            }

            $tahun = (int) substr($mulai, 0, 4);
            if (isset($tahunTutup[$tahun])) {
                $this->masalah($no, "tahun {$tahun} sudah ditutup, riwayatnya tidak boleh ditambah lagi");
                continue;
            }

            $kunci = implode('|', [$user->id, $jenis->id, $mulai, $selesai]);
            if (isset($kunciAda[$kunci])) {
                $this->laporan['sudah_ada']++;
                continue;
            }
            $kunciAda[$kunci] = true;

            $isCancel = strtoupper($kodeExcel) === 'CANCEL';
            $kode     = $kodeExcel;
            if ($isCancel || $kode === '' || strtoupper($kode) === 'MIGRASI' || isset($kodeDipakai[$kode])) {
                do {
                    $kode = ($isCancel ? 'CANCEL-' : 'MIG-') . Str::upper(Str::random(6));
                } while (isset($kodeDipakai[$kode]));
            }
            $kodeDipakai[$kode] = true;

            $durasi           = is_numeric($row['lama'] ?? null) ? (int) $row['lama'] : 0;   // "-" => 0
            $tanggalPengajuan = $this->parseWaktu($row['tanggal'] ?? null) ?? ($mulai . ' 00:00:00');

            $baruBaris[] = [
                'atribut' => [
                    'kode_pengajuan'  => $kode,
                    'user_id'         => $user->id,
                    'jenis_cuti_id'   => $jenis->id,
                    'tanggal_mulai'   => $mulai,
                    'tanggal_selesai' => $selesai,
                    'durasi_hari'     => $durasi,
                    'alasan'          => 'Migrasi rekap manual historis',
                    'sumber'          => 'migrasi',
                    'approval_step'   => $isCancel ? 10 : 8,
                ],
                'waktu' => $tanggalPengajuan,
            ];
            $this->laporan['baru']++;

            // Dampak ke saldo tahun berjalan (dipakai untuk catatan koreksi di halaman laporan)
            if (! $isCancel && $jenis->mengurangi_kuota && $tahun === $tahunIni && $durasi > 0) {
                $this->laporan['dampak'][$user->id]['nama'] = $user->name;
                $this->laporan['dampak'][$user->id]['hari'] = ($this->laporan['dampak'][$user->id]['hari'] ?? 0) + $durasi;
            }
        }

        if ($this->simpan && $baruBaris) {
            DB::transaction(function () use ($baruBaris) {
                // withoutEvents: data historis tidak boleh memicu notifikasi atau riwayat persetujuan
                PengajuanCuti::withoutEvents(function () use ($baruBaris) {
                    foreach ($baruBaris as $b) {
                        $p = new PengajuanCuti($b['atribut']);
                        $p->created_at = $b['waktu'];
                        $p->updated_at = $b['waktu'];
                        $p->save();
                    }
                });
            });
        }
    }

    private function masalah(int $baris, string $pesan): void
    {
        $this->laporan['bermasalah']++;
        if (count($this->laporan['masalah']) < 200) {
            $this->laporan['masalah'][] = ['baris' => $baris, 'pesan' => $pesan];
        }
    }

    private function cariUser(string $nama, $nip = null): ?User
    {
        // NIP (kalau kolomnya diisi sebagai TEKS) paling pasti. Angka murni tidak dipercaya karena bisa terpotong.
        if (is_string($nip) && trim($nip) !== '') {
            return User::where('nip', User::bersihkanNip($nip))->first();
        }

        $kunci = strtoupper($nama);
        if (isset(self::ALIAS_NAMA_KE_NIP[$kunci])) {
            return User::where('nip', self::ALIAS_NAMA_KE_NIP[$kunci])->first();
        }

        // 1) persis sama
        $u = User::whereRaw('LOWER(name) = ?', [mb_strtolower($nama)])->first();
        if ($u) return $u;

        // 2) diawali nama ini lalu koma/spasi (nama tanpa gelar): "LESTARI" -> "LESTARI, ST, M.Sc."
        $k = User::where('name', 'like', $nama . ',%')->orWhere('name', 'like', $nama . ' %')->get();
        if ($k->count() === 1) return $k->first();

        // 3) mengandung nama, hanya kalau tepat 1 orang
        $k = User::where('name', 'like', '%' . $nama . '%')->get();
        return $k->count() === 1 ? $k->first() : null;
    }

    /** Terima: datetime, angka serial Excel, "05 Januari 2026", "24/06/2026", "2026-06-24". */
    private function parseTanggal($v): ?string
    {
        if ($v === null || $v === '') return null;

        if ($v instanceof \DateTimeInterface) return Carbon::instance($v)->format('Y-m-d');
        if (is_numeric($v))                   return Date::excelToDateTimeObject((float) $v)->format('Y-m-d');

        $v = trim((string) $v);

        if (preg_match('/^(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})$/', $v, $m)) {
            $bulan = self::BULAN[strtolower($m[2])] ?? null;
            if ($bulan) return sprintf('%04d-%02d-%02d', $m[3], $bulan, $m[1]);
        }

        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d'] as $fmt) {
            try {
                $d = Carbon::createFromFormat($fmt, $v);
                if ($d && $d->format($fmt) === $v) return $d->format('Y-m-d');
            } catch (\Throwable $e) {}
        }
        return null;
    }

    private function parseWaktu($v): ?string
    {
        if ($v === null || $v === '') return null;

        if ($v instanceof \DateTimeInterface) return Carbon::instance($v)->format('Y-m-d H:i:s');
        if (is_numeric($v))                   return Date::excelToDateTimeObject((float) $v)->format('Y-m-d H:i:s');

        $tgl = $this->parseTanggal($v);
        return $tgl ? $tgl . ' 00:00:00' : null;
    }
}