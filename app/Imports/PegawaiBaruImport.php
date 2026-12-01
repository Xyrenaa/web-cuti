<?php
namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\{ToCollection, WithHeadingRow};

class PegawaiBaruImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $rows): void {}   // dibaca lewat Excel::toCollection()
}