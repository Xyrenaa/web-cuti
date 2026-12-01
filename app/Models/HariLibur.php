<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HariLibur extends Model
{
   protected $fillable = ['tanggal', 'keterangan', 'jenis', 'sumber'];
   protected $casts = ['tanggal' => 'date'];

   public function scopeHitungSebagaiLibur($q)
   {
       return config('hari_libur.cuti_bersama_libur') ? $q : $q->where('jenis', 'nasional');
   }
}