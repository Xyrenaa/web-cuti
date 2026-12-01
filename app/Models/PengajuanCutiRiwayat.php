<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanCutiRiwayat extends Model
{
    protected $table = 'pengajuan_cuti_riwayat';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['terjadi_pada' => 'datetime'];

    public function pelaku() { return $this->belongsTo(User::class, 'oleh_user_id'); }
}