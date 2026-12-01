<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::create('saldo_cuti_tahunan', function (Blueprint $t) {
        $t->id();
        $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
        $t->unsignedSmallInteger('tahun');
        $t->unsignedSmallInteger('jatah_total');          // users.jatah_cuti saat ditutup (sudah termasuk saldo_dibawa)
        $t->unsignedSmallInteger('saldo_dibawa');         // users.saldo_tahun_lalu saat ditutup
        $t->smallInteger('koreksi_terpakai')->default(0); // users.koreksi_terpakai saat ditutup
        $t->unsignedSmallInteger('terpakai');             // hasil akhir yang dibekukan
        $t->unsignedSmallInteger('sisa_dibawa_ke_depan');
        $t->foreignId('tutup_tahun_log_id')->nullable()->constrained('tutup_tahun_logs')->nullOnDelete();
        $t->timestamps();
        $t->unique(['user_id', 'tahun']);
    });

    Schema::create('saldo_cuti_riwayat', function (Blueprint $t) {
        $t->id();
        $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
        $t->unsignedSmallInteger('tahun');
        $t->enum('aksi', ['koreksi_individu', 'jatah_massal', 'migrasi_excel']);
        $t->json('nilai_lama')->nullable();
        $t->json('nilai_baru')->nullable();
        $t->string('alasan')->nullable();
        $t->foreignId('dilakukan_oleh')->nullable()->constrained('users')->nullOnDelete();
        $t->timestamps();
        $t->index(['user_id', 'tahun']);
    });
}

public function down(): void
{
    Schema::dropIfExists('saldo_cuti_riwayat');
    Schema::dropIfExists('saldo_cuti_tahunan');
}
};
