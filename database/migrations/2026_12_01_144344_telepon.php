<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   public function up(): void
{
    Schema::table('users', fn (Blueprint $t) => $t->text('telepon')->nullable()->after('email')); // text: hasil enkripsi panjang
    Schema::create('log_akses_data_pribadi', function (Blueprint $t) {
        $t->id();
        $t->foreignId('pengakses_id')->constrained('users')->restrictOnDelete();
        $t->foreignId('pegawai_id')->constrained('users')->restrictOnDelete();
        $t->string('data', 30);
        $t->string('ip', 45)->nullable();
        $t->timestamp('diakses_pada')->useCurrent();
    });
}
public function down(): void
{
    Schema::dropIfExists('log_akses_data_pribadi');
    Schema::table('users', fn (Blueprint $t) => $t->dropColumn('telepon'));
}
};
