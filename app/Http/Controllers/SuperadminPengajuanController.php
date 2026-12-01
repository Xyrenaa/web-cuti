<?php
namespace App\Http\Controllers;

use App\Models\{JenisCuti, PengajuanCuti};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Log};
use Illuminate\Validation\Rule;

class SuperadminPengajuanController extends Controller
{
    public const LABEL_STEP = [
        0 => 'Ditolak', 1 => 'Meja Kepala Seksi', 2 => 'Meja Kepala Bidang', 3 => 'Verifikasi Admin',
        4 => 'Meja Kasubag', 5 => 'Meja Kepala TU', 6 => 'Meja Kepala Kantor', 7 => 'Finalisasi Admin',
        8 => 'Disetujui', 9 => 'Perlu Revisi', 10 => 'Dibatalkan',
    ];

    public function index(Request $request)
    {
        $pengajuans = PengajuanCuti::with(['user:id,name,nip', 'jenisCuti:id,nama_cuti'])
            ->when($request->filled('cari'), function ($q) use ($request) {
                $c = $request->cari;
                $q->where(fn ($w) => $w->where('kode_pengajuan', 'like', "%{$c}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$c}%")->orWhere('nip', 'like', "%{$c}%")));
            })
            ->when($request->filled('step') && ctype_digit((string) $request->step), fn ($q) => $q->where('approval_step', (int) $request->step))
            ->when($request->filled('jenis_cuti'), fn ($q) => $q->where('jenis_cuti_id', (int) $request->jenis_cuti))
            ->latest('id')->paginate(15)->withQueryString();

        return view('superadmin.pengajuan.index', [
            'pengajuans' => $pengajuans,
            'jenisCutis' => JenisCuti::orderBy('nama_cuti')->get(['id', 'nama_cuti']),
            'labelStep'  => self::LABEL_STEP,
        ]);
    }

    public function show($id)
    {
        $pengajuan = PengajuanCuti::with(['user.bagianBidang', 'user.subBagianSeksi', 'jenisCuti', 'plh'])->findOrFail($id);
        $riwayat   = $pengajuan->riwayat()->with('pelaku')->get();

        return view('superadmin.pengajuan.show', [
            'pengajuan' => $pengajuan, 'riwayat' => $riwayat, 'labelStep' => self::LABEL_STEP,
            'bisaOverride' => ! in_array((int) $pengajuan->approval_step, [8, 10], true),
        ]);
    }

    public function override(Request $request, $id)
    {
        $request->validate([
            'step_tujuan' => ['required', 'integer', Rule::in([0, 1, 2, 3, 4, 5, 6, 7, 9, 10])], // 8 (final) sengaja tidak ada
            'alasan'      => ['required', 'string', 'min:10', 'max:500'],
        ], ['alasan.min' => 'Alasan minimal 10 karakter agar jejak audit bermakna.']);

        $hasil = DB::transaction(function () use ($request, $id) {
            $p    = PengajuanCuti::lockForUpdate()->findOrFail($id);
            $lama = (int) $p->approval_step;
            $baru = (int) $request->step_tujuan;

            if (in_array($lama, [8, 10], true)) return 'Pengajuan yang sudah disetujui final atau dibatalkan tidak dapat diubah alurnya.';
            if ($lama === $baru)               return 'Step tujuan sama dengan step saat ini.';

            // Dibaca observer untuk menandai riwayat sebagai tindakan override
            request()->attributes->set('override_alasan', $request->alasan);

            $p->approval_step     = $baru;
            $p->catatan_penolakan = in_array($baru, [0, 9], true) ? $request->alasan : null;
            $p->save();

            Log::warning('Superadmin override alur pengajuan', [
                'superadmin_id' => $request->user()->id, 'pengajuan_id' => $p->id,
                'dari' => $lama, 'ke' => $baru, 'alasan' => $request->alasan,
            ]);
            return null;
        });

        return redirect()->route('superadmin.pengajuan.show', $id)
            ->with($hasil ? 'error' : 'success', $hasil ?: 'Alur pengajuan diubah dan tercatat di riwayat.');
    }
}