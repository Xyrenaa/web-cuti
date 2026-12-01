<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory; 
use Illuminate\Database\Eloquent\Model;

class JenisCuti extends Model
{
    use HasFactory;

    protected $fillable = ['nama_cuti', 'mengurangi_kuota', 'wajib_lampiran', 'untuk_pppk', 'khusus_perempuan', 'kode', 'maks_bulan', 'hanguskan_jatah_berjalan'];
}