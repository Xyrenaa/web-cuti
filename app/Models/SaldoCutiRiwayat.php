<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaldoCutiRiwayat extends Model
{
    protected $table = 'saldo_cuti_riwayat';
    protected $guarded = [];
    protected $casts = ['nilai_lama' => 'array', 'nilai_baru' => 'array'];

    public function user()   { return $this->belongsTo(User::class); }
    public function pelaku() { return $this->belongsTo(User::class, 'dilakukan_oleh'); }
}