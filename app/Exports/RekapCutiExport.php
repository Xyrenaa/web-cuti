<?php

namespace App\Exports;

use App\Models\User;
use Maatwebsite\Excel\Concerns\{FromCollection, WithHeadings, WithMapping, WithCustomStartCell,
    WithStyles, WithColumnWidths, WithTitle, WithEvents, WithCustomValueBinder};
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\{Cell, DataType, DefaultValueBinder};
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RekapCutiExport extends DefaultValueBinder implements FromCollection, WithHeadings, WithMapping,
    WithCustomStartCell, WithStyles, WithColumnWidths, WithTitle, WithEvents, WithCustomValueBinder
{
    protected ?string $search;
    protected ?int $divisiId;
    protected ?int $subBagianId;
    protected ?int $jenisCutiId;
    protected int $tahun;
    protected ?int $bulan;
    protected int $no = 0;
    protected int $jumlahBaris = 0;
    protected const KOLOM_AKHIR = 'M';
    protected const BARIS_HEADER = 6;

    public function __construct(
        $search = null,
        $divisiId = null,
        $subBagianId = null,
        $jenisCutiId = null,
        $tahun = null,
        $bulan = null,
    ) {
        $this->search = $search;
        $this->divisiId = $divisiId;
        $this->subBagianId = $subBagianId;
        $this->jenisCutiId = $jenisCutiId;
        $this->tahun = (int) ($tahun ?: now()->year);
        $this->bulan = $bulan;
    }

    // Definisi yang sama dengan halaman Rekap: disetujui + berdasarkan TANGGAL MULAI
    protected function constraintPengajuan()
    {
        return function ($q) {
            $q->where('approval_step', 8)->whereYear('tanggal_mulai', $this->tahun);
            if ($this->bulan) {
                $q->whereMonth('tanggal_mulai', $this->bulan);
            }
            if ($this->jenisCutiId) {
                $q->where('jenis_cuti_id', $this->jenisCutiId);
            }
        };
    }
    public function bindValue(Cell $cell, $value): bool
    {
        if (in_array($cell->getColumn(), ['B', 'C', 'D'], true) && $cell->getRow() > self::BARIS_HEADER) {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);   // juga menetralkan injeksi rumus (=, +, @)
            return true;
        }
        return parent::bindValue($cell, $value);
    }

    public function startCell(): string { return 'A' . self::BARIS_HEADER; }
    public function title(): string { return 'Rekap Cuti ' . $this->tahun; }

    public function columnWidths(): array
    {
        return ['A'=>6,'B'=>34,'C'=>22,'D'=>38,'E'=>13,'F'=>13,'G'=>13,'H'=>13,'I'=>13,'J'=>13,'K'=>12,'L'=>13,'M'=>12];
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A6:M6')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1E40AF']],   // samakan dengan warna header tabel di web
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrapText' => true],
        ]);
        $sheet->getRowDimension(6)->setRowHeight(40);
        return [];
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $e) {
            $s = $e->sheet->getDelegate();
            $akhir = max(7, 6 + $this->jumlahBaris);

            $periode = 'Tahun ' . $this->tahun . ($this->bulan ? ', bulan ' . $this->bulan : '');
            $s->mergeCells('A1:M1'); $s->setCellValue('A1', 'REKAP CUTI PEGAWAI - PELITA');
            $s->mergeCells('A2:M2'); $s->setCellValue('A2', 'Periode: ' . $periode);
            $s->mergeCells('A3:M3'); $s->setCellValue('A3', 'Tanggal export: ' . now()->translatedFormat('d F Y, H:i') . ' WIB');
            $s->mergeCells('A4:M4'); $s->setCellValue('A4', 'Diekspor oleh: ' . (auth()->user()->name ?? '-'));
            $s->getStyle('A1')->applyFromArray(['font' => ['bold' => true, 'size' => 14]]);

            $s->getStyle("A6:M{$akhir}")->getBorders()->getAllBorders()->setBorderStyle('thin');
            $s->getStyle("E7:M{$akhir}")->getAlignment()->setHorizontal('center');
            $s->getStyle("A7:A{$akhir}")->getAlignment()->setHorizontal('center');
            $s->freezePane('A7');
            $s->setAutoFilter("A6:M{$akhir}");

            $s->getPageSetup()->setOrientation('landscape');
            $s->getPageSetup()->setFitToWidth(1)->setFitToHeight(0);
            $s->getSheetProperties()->getPageSetupProperties()->setFitToPage(true);
        }];
    }

    public function collection()
    {
        $tahun = $this->tahun;
        $query = User::with(['bagianBidang', 'subBagianSeksi']);

        if (!empty($this->search)) {
            $search = $this->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('nip', 'like', "%{$search}%");
            });
        }
        if ($this->divisiId) {
            $query->where('bagian_bidang_id', $this->divisiId);
        }
        if ($this->subBagianId) {
            $query->where('sub_bagian_seksi_id', $this->subBagianId);
        }
        if ($this->jenisCutiId || $this->bulan) {
            $query->whereHas('pengajuanCutis', $this->constraintPengajuan());
        }

        $query->withSum(['pengajuanCutis as terpakai_tahun' => function ($q) use ($tahun) {
            $q->where('approval_step', 8)->whereBetween('tanggal_mulai', ["$tahun-01-01", "$tahun-12-31"])
              ->whereHas('jenisCuti', fn ($j) => $j->where('mengurangi_kuota', true));
        }], 'durasi_hari');

        $query->withCount(['pengajuanCutis as jumlah_ajuan' => $this->constraintPengajuan()]);

        $query->withExists(['pengajuanCutis as punya_cuti_besar' => function ($q) use ($tahun) {
            $q->where('approval_step', 8)->whereBetween('tanggal_mulai', ["$tahun-01-01", "$tahun-12-31"])
              ->whereHas('jenisCuti', fn ($j) => $j->where('hanguskan_jatah_berjalan', true));
        }]);

        $hasil = $query->orderBy('name')->get();
        $this->jumlahBaris = $hasil->count();
        return $hasil;
    }

    public function headings(): array
    {
        return [
            'NO', 'NAMA PEGAWAI', 'NIP', 'UNIT',
            'SISA THN LALU DIBAWA', 'TERPAKAI DARI THN LALU', 'SISA THN LALU (FINAL)',
            'JATAH THN INI', 'TERPAKAI THN INI', 'SISA THN INI (FINAL)',
            'JUMLAH AJUAN', 'TOTAL TERPAKAI', 'TOTAL SISA',
        ];
    }

    public function map($user): array
    {
        $s = User::saldoDari($user, (int) ($user->terpakai_tahun ?? 0), (bool) $user->punya_cuti_besar, $this->tahun);

        return [
            ++$this->no,
            $user->name,
            $user->nip,
            $user->subBagianSeksi->nama ?? $user->bagianBidang->nama ?? '-',
            $s['saldo_lalu'], $s['dipakai_lalu'], $s['sisa_lalu'],
            $s['jatah_berjalan'], $s['dipakai_berjalan'], $s['sisa_berjalan'],
            (int) $user->jumlah_ajuan, $s['terpakai'], $s['total_sisa'],
        ];
    }
}