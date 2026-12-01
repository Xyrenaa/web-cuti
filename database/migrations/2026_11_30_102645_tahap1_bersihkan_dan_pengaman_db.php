<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A. Kolom mati (tidak dipakai di kode)
        Schema::table('users', function (Blueprint $t) {
            $t->dropForeign(['atasan_id']);
        });
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['atasan_id', 'sisa_cuti_tahunan']);
        });
        Schema::table('pengajuan_cutis', function (Blueprint $t) {
            $t->dropIndex(['status_pengajuan']);
            $t->dropColumn('status_pengajuan');   // sumber status = approval_step
        });

        // B. Penanda data hasil migrasi Excel + index komposit
        Schema::table('pengajuan_cutis', function (Blueprint $t) {
            $t->enum('sumber', ['aplikasi', 'migrasi'])->default('aplikasi')->after('kode_pengajuan');
            $t->dropIndex(['approval_step']);     // sudah tercakup index komposit di bawah
            $t->index(['user_id', 'approval_step', 'tanggal_mulai'], 'pengajuan_user_step_mulai_idx');
            $t->index(['approval_step', 'tanggal_mulai'], 'pengajuan_step_mulai_idx');
        });
        DB::table('pengajuan_cutis')
            ->where(fn ($q) => $q->where('alasan', 'Migrasi rekap manual historis')
                                 ->orWhere('kode_pengajuan', 'like', 'CANCEL-%'))
            ->update(['sumber' => 'migrasi']);

        // C. Riwayat cuti tidak ikut terhapus bila pegawai / jenis cuti dihapus
        Schema::table('pengajuan_cutis', function (Blueprint $t) {
            $t->dropForeign(['user_id']);
            $t->dropForeign(['jenis_cuti_id']);
        });
        Schema::table('pengajuan_cutis', function (Blueprint $t) {
            $t->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
            $t->foreign('jenis_cuti_id')->references('id')->on('jenis_cutis')->restrictOnDelete();
        });

        // D. Kolom audit jangan ikut berubah saat baris di-UPDATE
        DB::statement('ALTER TABLE riwayat_pengaturan_cuti MODIFY pernyataan_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP');

        // E. Satu tahun hanya boleh ditutup sekali (sebelumnya hanya dijaga di PHP)
        Schema::table('tutup_tahun_logs', fn (Blueprint $t) => $t->unique('tahun_ditutup'));

        // F. CHECK constraint
        DB::statement("ALTER TABLE penugasan_pejabat ADD CONSTRAINT chk_penugasan_jenis CHECK (jenis IN ('PLH','PLT'))");
        DB::statement("ALTER TABLE penugasan_pejabat ADD CONSTRAINT chk_penugasan_status CHECK (status IN ('aktif','selesai','dicabut','dialihkan'))");
        DB::statement('ALTER TABLE pengajuan_cutis ADD CONSTRAINT chk_pengajuan_tanggal CHECK (tanggal_selesai >= tanggal_mulai)');
        DB::statement('ALTER TABLE pengajuan_cutis ADD CONSTRAINT chk_pengajuan_step CHECK (approval_step BETWEEN 0 AND 10)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE pengajuan_cutis DROP CONSTRAINT chk_pengajuan_step');
        DB::statement('ALTER TABLE pengajuan_cutis DROP CONSTRAINT chk_pengajuan_tanggal');
        DB::statement('ALTER TABLE penugasan_pejabat DROP CONSTRAINT chk_penugasan_status');
        DB::statement('ALTER TABLE penugasan_pejabat DROP CONSTRAINT chk_penugasan_jenis');
        Schema::table('tutup_tahun_logs', fn (Blueprint $t) => $t->dropUnique(['tahun_ditutup']));
        Schema::table('pengajuan_cutis', function (Blueprint $t) {
            $t->dropIndex('pengajuan_user_step_mulai_idx');
            $t->dropIndex('pengajuan_step_mulai_idx');
            $t->index('approval_step');
            $t->dropColumn('sumber');
            $t->string('status_pengajuan')->default('Menunggu Kepala Seksi')->index();
        });
        Schema::table('users', function (Blueprint $t) {
            $t->string('sisa_cuti_tahunan')->default('12');
            $t->foreignId('atasan_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }
};