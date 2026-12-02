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
    // Dijaga hasColumn: di database lokal kolomnya sudah ada, di hosting belum.
    if (! Schema::hasColumn('users', 'telepon')) {
        Schema::table('users', fn (Blueprint $t) => $t->string('telepon', 20)->nullable()->after('email'));
    }
}

public function down(): void
{
    if (Schema::hasColumn('users', 'telepon')) {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('telepon'));
    }
}
};
