<?php

namespace App\Http\Controllers;

use App\Imports\RekapCutiImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Exceptions\SheetNotFoundException;
use Maatwebsite\Excel\Facades\Excel;

class MigrasiDataController extends Controller
{
    public function index()
    {
        return view('admin.migrasi.index');
    }

    public function importRekap(Request $request)
    {
        set_time_limit(300);

        $request->validate([
            'file_rekap' => ['required', 'file', 'mimes:xlsx', 'max:5120'],
        ], [
            'file_rekap.mimes' => 'File harus berformat .xlsx.',
            'file_rekap.max'   => 'Ukuran file maksimal 5 MB.',
        ]);

        $file   = $request->file('file_rekap');
        $simpan = $request->boolean('simpan');
        $hash   = hash_file('sha256', $file->getRealPath());

        $import = new RekapCutiImport($simpan);

        try {
            Excel::import($import, $file);
        } catch (SheetNotFoundException $e) {
            return back()->withErrors(['file_rekap' => 'Sheet bernama "DATA CUTI" tidak ditemukan di file ini.']);
        }

        $laporan = $import->dataCuti->laporan;

        if ($laporan['total'] === 0) {
            return back()->withErrors(['file_rekap' =>
                'Tidak ada baris data. Pastikan baris pertama berisi judul kolom NAMA, JENIS, KODE, TANGGAL, MULAI, SELESAI, LAMA.']);
        }

        Log::info('Admin migrasi riwayat cuti', [
            'admin_id'   => $request->user()->id,
            'file'       => $file->getClientOriginalName(),
            'sha256'     => $hash,
            'disimpan'   => $simpan,
            'total'      => $laporan['total'],
            'baru'       => $laporan['baru'],
            'sudah_ada'  => $laporan['sudah_ada'],
            'bermasalah' => $laporan['bermasalah'],
        ]);

        return back()->with('laporan', $laporan + ['disimpan' => $simpan]);
    }
}