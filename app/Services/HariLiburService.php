<?php
namespace App\Services;

use App\Models\HariLibur;
use Illuminate\Support\Facades\{DB, Http};
use Illuminate\Support\Str;

class HariLiburService
{
    /** @return array{ditambah:int, diperbarui:int, dilewati:int} */
    public function sinkron(int $tahun): array
    {
        $respons = Http::timeout((int) config('hari_libur.timeout'))
            ->retry(2, 500, throw: false)
            ->acceptJson()
            ->get(config('hari_libur.api_url'), ['year' => $tahun]);

        if (! $respons->successful()) {
            throw new \RuntimeException("API hari libur membalas status {$respons->status()}.");
        }
        $data = $respons->json();
        if (! is_array($data)) {
            throw new \RuntimeException('Format balasan API tidak dikenali.');
        }

        $diterima = [];
        $dilewati = 0;
        foreach ($data as $r) {
            if (! is_array($r)) { $dilewati++; continue; }

            $tgl      = $r['date'] ?? $r['holiday_date'] ?? null;      // dukung dua format API
            $nama     = trim((string) ($r['name'] ?? $r['holiday_name'] ?? ''));
            $nasional = filter_var($r['is_national_holiday'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $cb       = str_contains(mb_strtolower($nama), 'cuti bersama');

            $valid = is_string($tgl) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tgl, $m)
                && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) && (int) $m[1] === $tahun
                && $nama !== '' && ($nasional || $cb);   // buang Harbolnas dkk.

            if (! $valid) { $dilewati++; continue; }
            $diterima[$tgl] = ['nama' => Str::limit($nama, 250, ''), 'jenis' => $cb ? 'cuti_bersama' : 'nasional'];
        }

        // Pagar pengaman: data terlalu sedikit berarti API belum lengkap, jangan disimpan
        if (count($diterima) < 5) {
            throw new \RuntimeException("API hanya memuat " . count($diterima) . " hari libur untuk {$tahun}; data dianggap belum lengkap dan tidak disimpan.");
        }

        $ditambah = $diperbarui = 0;
        DB::transaction(function () use ($diterima, &$ditambah, &$diperbarui, &$dilewati) {
            foreach ($diterima as $tgl => $v) {
                $ada = HariLibur::whereDate('tanggal', $tgl)->first();
                if ($ada && $ada->sumber !== 'api') { $dilewati++; continue; }   // seeder/manual tidak ditimpa

                HariLibur::updateOrCreate(
                    ['tanggal' => $tgl],
                    ['keterangan' => $v['nama'], 'jenis' => $v['jenis'], 'sumber' => 'api']
                );
                $ada ? $diperbarui++ : $ditambah++;
            }
        });

        return compact('ditambah', 'diperbarui', 'dilewati');
    }
}