<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaldoCutiTahunan extends Model
{
    protected $table = 'saldo_cuti_tahunan';
    protected $guarded = [];

    public function user() { return $this->belongsTo(User::class); }
}