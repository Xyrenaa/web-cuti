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
    Schema::create('pengajuan_cuti_riwayat', function (Blueprint $t) {
        $t->id();
        $t->foreignId('pengajuan_cuti_id')->constrained('pengajuan_cutis')->cascadeOnDelete();
        $t->unsignedTinyInteger('step_dari')->nullable();
        $t->unsignedTinyInteger('step_ke');
        $t->foreignId('oleh_user_id')->nullable()->constrained('users')->nullOnDelete();
        $t->string('peran', 60)->nullable();          // meja yang bertindak, mis. "Kepala Seksi"
        $t->text('catatan')->nullable();
        $t->timestamp('terjadi_pada')->useCurrent();
        $t->index(['pengajuan_cuti_id', 'terjadi_pada']);
    });
}
public function down(): void { Schema::dropIfExists('pengajuan_cuti_riwayat'); }
};