<?php
namespace App\Exports;

use Maatwebsite\Excel\Concerns\{FromArray, WithHeadings, WithColumnFormatting, WithCustomValueBinder};
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class TemplatePegawaiExport extends StringValueBinder implements FromArray, WithHeadings, WithColumnFormatting, WithCustomValueBinder
{
    public function headings(): array
    {
        return ['nama', 'nip', 'jenis_kelamin', 'status_kepegawaian', 'bagian_bidang', 'sub_bagian_seksi'];
    }
    public function array(): array
    {
        return [['Contoh Nama, S.T.', '199001012015011001', 'L', 'PNS', 'Bagian Tata Usaha', 'Sub Bagian Umum dan Kepegawaian']];
    }
    public function columnFormats(): array { return ['B' => NumberFormat::FORMAT_TEXT]; }   // NIP wajib Teks
}