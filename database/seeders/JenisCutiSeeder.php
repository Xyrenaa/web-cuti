<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\JenisCuti;

class JenisCutiSeeder extends Seeder
{
    public function run(): void
    {
        $jenis_cuti = [
            ['nama_cuti' => 'Cuti Tahunan', 'mengurangi_kuota' => true, 'wajib_lampiran' => false, 'untuk_pppk' => true, 'khusus_perempuan' => false, 'kode' => 'TAHUNAN', 'maks_bulan' => null, 'hanguskan_jatah_berjalan' => false],
            ['nama_cuti' => 'Cuti Sakit', 'mengurangi_kuota' => false, 'wajib_lampiran' => true, 'untuk_pppk' => true, 'khusus_perempuan' => false, 'kode' => 'SAKIT', 'maks_bulan' => null, 'hanguskan_jatah_berjalan' => false],
            ['nama_cuti' => 'Cuti Alasan Penting', 'mengurangi_kuota' => false, 'wajib_lampiran' => true, 'untuk_pppk' => false, 'khusus_perempuan' => false, 'kode' => 'ALASAN_PENTING', 'maks_bulan' => 1, 'hanguskan_jatah_berjalan' => false],
            ['nama_cuti' => 'Cuti Besar', 'mengurangi_kuota' => false, 'wajib_lampiran' => false, 'untuk_pppk' => false, 'khusus_perempuan' => false, 'kode' => 'BESAR', 'maks_bulan' => 3, 'hanguskan_jatah_berjalan' => true],
            ['nama_cuti' => 'Cuti Melahirkan', 'mengurangi_kuota' => false, 'wajib_lampiran' => true, 'untuk_pppk' => true, 'khusus_perempuan' => true, 'kode' => 'MEHLAHIRKAN', 'maks_bulan' => 3, 'hanguskan_jatah_berjalan' => false],
            ['nama_cuti' => 'Cuti Pengganti Cuti Bersama', 'mengurangi_kuota' => false, 'wajib_lampiran' => false, 'untuk_pppk' => true, 'khusus_perempuan' => false, 'kode' => 'PENGGANTI_CUTI_BERSAMA', 'maks_bulan' => null, 'hanguskan_jatah_berjalan' => false],
        ];

        foreach ($jenis_cuti as $jenis) {
            JenisCuti::updateOrCreate(['nama_cuti' => $jenis['nama_cuti']], $jenis);
        }
    }
}