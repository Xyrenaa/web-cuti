<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('pengajuan_cutis', 'telepon')) {
            Schema::table('pengajuan_cutis', fn (Blueprint $t) => $t->string('telepon', 20)->nullable()->after('lokasi'));
        }
    }
    public function down(): void
    {
        if (Schema::hasColumn('pengajuan_cutis', 'telepon')) {
            Schema::table('pengajuan_cutis', fn (Blueprint $t) => $t->dropColumn('telepon'));
        }
    }
};