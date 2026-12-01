<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   public function up(): void
{
    Schema::table('jenis_cutis', function (Blueprint $t) {
        $t->string('kode', 30)->nullable()->unique()->after('id');
        $t->unsignedTinyInteger('maks_bulan')->nullable()->after('nama_cuti');
        $t->boolean('hanguskan_jatah_berjalan')->default(false)->after('khusus_perempuan');
    });
    Schema::table('sub_bagian_seksis', function (Blueprint $t) {
        $t->string('kode', 40)->nullable()->unique()->after('bagian_bidang_id');
    });

    foreach ([
        'Cuti Tahunan'                => ['TAHUNAN', null, false],
        'Cuti Sakit'                  => ['SAKIT', null, false],
        'Cuti Alasan Penting'         => ['ALASAN_PENTING', 1, false],
        'Cuti Besar'                  => ['BESAR', 3, true],
        'Cuti Melahirkan'             => ['MELAHIRKAN', 3, false],
        'Cuti Pengganti Cuti Bersama' => ['PENGGANTI_CB', null, false],
    ] as $nama => [$kode, $maks, $hangus]) {
        DB::table('jenis_cutis')->where('nama_cuti', $nama)
            ->update(['kode' => $kode, 'maks_bulan' => $maks, 'hanguskan_jatah_berjalan' => $hangus]);
    }

    DB::table('sub_bagian_seksis')->where('nama', 'like', '%Kepegawaian%')
        ->update(['kode' => 'UMUM_KEPEGAWAIAN']);
}

public function down(): void
{
    Schema::table('sub_bagian_seksis', fn (Blueprint $t) => $t->dropColumn('kode'));
    Schema::table('jenis_cutis', fn (Blueprint $t) => $t->dropColumn(['kode', 'maks_bulan', 'hanguskan_jatah_berjalan']));
}
};
