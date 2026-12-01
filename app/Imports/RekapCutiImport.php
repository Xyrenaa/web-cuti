<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class RekapCutiImport implements WithMultipleSheets
{
    public DataCutiSheetImport $dataCuti;

    public function __construct(bool $simpan = false)
    {
        $this->dataCuti = new DataCutiSheetImport($simpan);
    }

    public function sheets(): array
    {
        // Hanya "DATA CUTI". Sheet lain (mis. JATAH CUTI) sengaja diabaikan.
        return ['DATA CUTI' => $this->dataCuti];
    }
}