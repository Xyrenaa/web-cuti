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
    Schema::table('hari_liburs', function (Blueprint $t) {
        $t->enum('jenis', ['nasional', 'cuti_bersama'])->default('nasional')->after('keterangan');
        $t->enum('sumber', ['seeder', 'api', 'manual'])->default('manual')->after('jenis');
    });
}
public function down(): void
{
    Schema::table('hari_liburs', fn (Blueprint $t) => $t->dropColumn(['jenis', 'sumber']));
}
};
