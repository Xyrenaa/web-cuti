<?php
namespace App\Http\Controllers;

use App\Models\HariLibur;
use App\Services\HariLiburService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class SuperadminHariLiburController extends Controller
{
    public function index(Request $request)
    {
        $tahun = min(2100, max(2020, (int) $request->input('tahun', now()->year)));
        $libur = HariLibur::whereBetween('tanggal', ["$tahun-01-01", "$tahun-12-31"])->orderBy('tanggal')->get();

        return view('superadmin.hari-libur.index', [
            'tahun' => $tahun,
            'libur' => $libur,
            'jumlahNasional' => $libur->where('jenis', 'nasional')->count(),
            'jumlahCutiBersama' => $libur->where('jenis', 'cuti_bersama')->count(),
            'cutiBersamaDihitung' => (bool) config('hari_libur.cuti_bersama_libur'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tanggal'    => ['required', 'date', 'after_or_equal:2020-01-01', 'before_or_equal:2100-12-31'],
            'keterangan' => ['required', 'string', 'max:255'],
            'jenis'      => ['required', Rule::in(['nasional', 'cuti_bersama'])],
        ]);

        HariLibur::updateOrCreate(['tanggal' => $data['tanggal']],
            ['keterangan' => $data['keterangan'], 'jenis' => $data['jenis'], 'sumber' => 'manual']);

        Log::info('Superadmin menyimpan hari libur', ['superadmin_id' => $request->user()->id] + $data);

        return redirect()->route('superadmin.hari-libur.index', ['tahun' => substr($data['tanggal'], 0, 4)])
            ->with('success', 'Hari libur disimpan.');
    }

    public function destroy(Request $request, $id)
    {
        $libur = HariLibur::findOrFail($id);
        $tahun = $libur->tanggal->year;
        Log::info('Superadmin menghapus hari libur', ['superadmin_id' => $request->user()->id, 'tanggal' => $libur->tanggal->toDateString()]);
        $libur->delete();

        return redirect()->route('superadmin.hari-libur.index', ['tahun' => $tahun])
            ->with('success', 'Hari libur dihapus. Pengajuan yang sudah dibuat tidak dihitung ulang.');
    }

    public function sinkron(Request $request, HariLiburService $service)
    {
        $tahun = (int) $request->validate(['tahun' => ['required', 'integer', 'between:2020,2100']])['tahun'];

        try {
            $h = $service->sinkron($tahun);
        } catch (\Throwable $e) {
            Log::warning('Sinkron hari libur gagal', ['tahun' => $tahun, 'pesan' => $e->getMessage()]);
            $pesan = $e instanceof \RuntimeException ? $e->getMessage() : 'Server API tidak dapat dihubungi.';
            return redirect()->route('superadmin.hari-libur.index', ['tahun' => $tahun])
                ->with('error', "Sinkronisasi gagal: {$pesan} Data yang sudah ada tidak berubah.");
        }

        return redirect()->route('superadmin.hari-libur.index', ['tahun' => $tahun])
            ->with('success', "Sinkron {$tahun}: {$h['ditambah']} ditambah, {$h['diperbarui']} diperbarui, {$h['dilewati']} dilewati.");
    }
}