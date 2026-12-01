<?php

use App\Models\SaldoCutiTahunan;
use App\Models\User;

test('tahun yang sudah ditutup memakai snapshot, tahun berjalan memakai kolom users', function () {
    $u = User::factory()->create(['jatah_cuti' => 18, 'saldo_tahun_lalu' => 6, 'koreksi_terpakai' => 0]);

    SaldoCutiTahunan::create([
        'user_id' => $u->id, 'tahun' => 2025,
        'jatah_total' => 14, 'saldo_dibawa' => 2, 'koreksi_terpakai' => 0,
        'terpakai' => 0, 'sisa_dibawa_ke_depan' => 6,
    ]);
    User::lupakanSnapshot();

    expect(User::saldoDari($u, 0, false, 2025)['kuota'])->toBe(14)
        ->and(User::saldoDari($u, 0, false)['kuota'])->toBe(18)
        ->and(User::saldoDari($u, 0, false, 2030)['kuota'])->toBe(18); // tahun tanpa snapshot = fallback
});