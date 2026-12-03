<?php

namespace App\Http\Controllers;

use App\Models\BagianBidang;
use App\Models\SubBagianSeksi;
use App\Models\User;
use App\Models\PenugasanPejabat;
use Spatie\Permission\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Superadmin: koreksi data akun pegawai (nama, NIP, email, password, unit kerja).
 * Role hanya diubah lewat ubahJabatan().
 */
class SuperadminPegawaiController extends Controller
{
    private const ATURAN_JABATAN = [
    'Pegawai'           => ['unik' => null,     'butuh' => []],
    'Kepala Seksi'      => ['unik' => 'sub',    'butuh' => ['bagian_bidang_id', 'sub_bagian_seksi_id']],
    'Kepala Sub-Bagian' => ['unik' => 'sub',    'butuh' => ['bagian_bidang_id', 'sub_bagian_seksi_id']],
    'Kepala Bidang'     => ['unik' => 'bagian', 'butuh' => ['bagian_bidang_id']],
    'Kepala TU'         => ['unik' => 'semua',  'butuh' => ['bagian_bidang_id']],
    'Kepala Kantor'     => ['unik' => null,     'butuh' => []],
    'Admin Kepegawaian' => ['unik' => null,     'butuh' => ['bagian_bidang_id', 'sub_bagian_seksi_id']],
];

public function ubahJabatan(Request $request, $id)
{
    $pegawai = User::bukanSuperadmin()->findOrFail($id);

    $data = $request->validate([
        'jabatan'  => ['required', Rule::in(array_keys(self::ATURAN_JABATAN))],
        'gantikan' => ['nullable', 'boolean'],
        'alasan'   => ['required', 'string', 'min:5', 'max:255'],
    ]);

    $jabatan = $data['jabatan'];
    $aturan  = self::ATURAN_JABATAN[$jabatan];

    foreach ($aturan['butuh'] as $kolom) {
        if (blank($pegawai->{$kolom})) {
            return back()->withErrors(['jabatan' => 'Unit kerja pegawai belum lengkap untuk jabatan ini. Lengkapi dulu di data pegawai.']);
        }
    }
    $jabatanLama = collect(['Kepala Kantor', 'Kepala TU', 'Admin Kepegawaian'])->first(fn ($r) => $pegawai->hasRole($r));
    if ($jabatanLama && $jabatanLama !== $jabatan && User::role($jabatanLama)->count() <= 1) {
        return back()->withErrors(['jabatan' => "{$pegawai->name} adalah satu-satunya {$jabatanLama}. Tunjuk penggantinya dulu sebelum mengubah jabatan ini."]);
    }

    $lama = collect();
    if ($aturan['unik']) {
        $lama = User::role($jabatan)->whereKeyNot($pegawai->id)
            ->when($aturan['unik'] === 'sub',    fn ($q) => $q->where('sub_bagian_seksi_id', $pegawai->sub_bagian_seksi_id))
            ->when($aturan['unik'] === 'bagian', fn ($q) => $q->where('bagian_bidang_id', $pegawai->bagian_bidang_id))
            ->get();

        if ($lama->isNotEmpty() && ! $request->boolean('gantikan')) {
            return back()->withErrors(['jabatan' =>
                'Jabatan ini masih dipegang ' . $lama->pluck('name')->join(', ') .
                '. Centang "Gantikan pejabat sebelumnya" untuk serah terima.']);
        }
        $tu = (bool) $pegawai->bagianBidang?->is_tu;
        $salahUnit = match ($jabatan) {
            'Kepala Seksi', 'Kepala Bidang'   => $tu ? 'hanya untuk unit non-Tata Usaha' : null,
            'Kepala Sub-Bagian', 'Kepala TU'  => ! $tu ? 'hanya untuk unit Tata Usaha' : null,
            default                           => null,
        };
        if ($salahUnit) {
            return back()->withErrors(['jabatan' => "{$jabatan} {$salahUnit}. Unit pegawai ini: " . ($pegawai->bagianBidang->nama ?? '-') . '.']);
        }       
    }

    DB::transaction(function () use ($pegawai, $jabatan, $lama) {
        foreach ($lama as $pejabatLama) {
            $pejabatLama->syncRoles(['Pegawai']);   // pejabat lama kembali jadi pegawai biasa
        }
        $pegawai->syncRoles([$jabatan]);
    });

    Log::warning('Superadmin mengubah jabatan', [
        'superadmin_id' => $request->user()->id,
        'pegawai_id'    => $pegawai->id,
        'jabatan_baru'  => $jabatan,
        'digantikan'    => $lama->pluck('id')->all(),
        'alasan'        => $data['alasan'],
    ]);

    return redirect()->route('superadmin.pegawai.edit', $pegawai->id)
        ->with('success', "Jabatan {$pegawai->name} diubah menjadi {$jabatan}.");
}
        public function index(Request $request)
    {
        $roles = Role::where('name', '!=', 'Superadmin')->orderBy('name')->pluck('name');

        $pegawais = User::bukanSuperadmin()
            ->with(['roles', 'bagianBidang', 'subBagianSeksi'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $cari = $request->search;
                $q->where(function ($w) use ($cari) {
                    $w->where('name', 'like', "%{$cari}%")
                      ->orWhere('nip', 'like', "%{$cari}%")
                      ->orWhere('email', 'like', "%{$cari}%");
                });
            })
            ->when($request->filled('role') && $roles->contains($request->role), fn ($q) => $q->role($request->role))
            ->when($request->filled('bagian'), fn ($q) => $q->where('bagian_bidang_id', $request->bagian))
            ->when($request->filled('seksi'), fn ($q) => $q->where('sub_bagian_seksi_id', $request->seksi))
            ->orderBy('name')
            ->paginate(10)
            ->onEachSide(1)
            ->withQueryString();

        $bagians  = BagianBidang::with('subBagianSeksis')->orderBy('nama')->get();
        $menjabat = PenugasanPejabat::berlaku()->get()->keyBy('pengganti_id'); // siapa yang sedang Plh/Plt

        return view('superadmin.pegawai.index', compact('pegawais', 'bagians', 'roles', 'menjabat'));
    }


    public function create()
    {
        $bagians = BagianBidang::with('subBagianSeksis')->orderBy('nama')->get();

        return view('superadmin.pegawai.create', compact('bagians'));
    }

    public function store(Request $request)
    {
        // Digit polos, sama dengan konvensi import Excel & form login.
        $request->merge(['nip' => User::bersihkanNip($request->input('nip'))]);

        $data = $request->validate([
            'name'                => ['required', 'string', 'max:255'],
            // 18 digit: syarat agar email sementara dikenali sistem (User::emailSementara)
            'nip'                 => ['required', 'regex:/^\d{18}$/', 'unique:users,nip'],
            'bagian_bidang_id'    => ['required', 'exists:bagian_bidangs,id'],
            'sub_bagian_seksi_id' => ['required', Rule::exists('sub_bagian_seksis', 'id')->where('bagian_bidang_id', $request->input('bagian_bidang_id')),],
            'jenis_kelamin'      => ['required', Rule::in(['L', 'P'])],
            'status_kepegawaian' => ['nullable', Rule::in(['PNS', 'PPPK'])],   // kosong = otomatis dari NIP
        ], [
            'name.required'                => 'Nama wajib diisi.',
            'nip.regex'                    => 'NIP harus terdiri dari tepat 18 digit angka.',
            'nip.unique'                   => 'NIP ini sudah terdaftar.',
            'bagian_bidang_id.required'    => 'Pilih Bagian/Bidang.',
            'sub_bagian_seksi_id.required' => 'Pilih Sub-Bagian/Seksi.',
            'sub_bagian_seksi_id.exists'   => 'Sub-Bagian/Seksi tidak sesuai dengan Bagian/Bidang yang dipilih.',
        ]);

        $emailSementara = $data['nip'] . '@otban3.com';

        if (User::where('email', $emailSementara)->exists()) {
            return back()->withInput()->withErrors([
                'nip' => 'Email sementara untuk NIP ini sudah dipakai akun lain.',
            ]);
        }

        $pegawai = DB::transaction(function () use ($data, $emailSementara) {
            $user = User::create([
                'name'                   => $data['name'],
                'nip'                    => $data['nip'],
                'email'                  => $emailSementara,
                'password'               => User::PASSWORD_AWAL, // di-hash otomatis oleh cast 'hashed'
                'bagian_bidang_id'       => $data['bagian_bidang_id'],
                'sub_bagian_seksi_id'    => $data['sub_bagian_seksi_id'],
                'jatah_cuti'             => \App\Services\AturanCuti::jatahDasar(),
                'jenis_kelamin'          => $data['jenis_kelamin'],
                'status_kepegawaian' => $data['status_kepegawaian'] ?? User::statusKepegawaianDariNip($data['nip']),
                'wajib_ganti_kredensial' => true,
            ]);
            $user->assignRole('Pegawai');

            return $user;
        });

        Log::info('Superadmin menambah pegawai baru', [
            'superadmin_id' => $request->user()->id,
            'pegawai_id'    => $pegawai->id,
        ]);

        return redirect()->route('superadmin.pegawai.index')->with(
            'success',
            "Pegawai {$pegawai->name} berhasil ditambahkan. Login dengan NIP {$pegawai->nip} dan kata sandi " . User::PASSWORD_AWAL
            . '. Saat login pertama, pegawai diminta mengisi email aktif dan mengganti kata sandi.'
        );
    }

    public function edit($id)
    {
        $pegawai  = User::bukanSuperadmin()->with('roles')->findOrFail($id);
        $bagians  = BagianBidang::with('subBagianSeksis')->orderBy('nama')->get();
        $unitTerkunci = $this->unitTerkunci($pegawai);

        return view('superadmin.pegawai.edit', compact('pegawai', 'bagians', 'unitTerkunci'));
    }

    public function update(Request $request, $id)
    {
        $pegawai = User::bukanSuperadmin()->findOrFail($id);

        // Hapus spasi pada NIP agar konsisten dengan data lain (dan mudah dicocokkan).
        $request->merge(['nip' => User::bersihkanNip($request->input('nip'))]);

        $aturan = [
            'name'               => ['required', 'string', 'max:255'],
            'email'              => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($pegawai->id)],
            'nip'                => ['required', 'regex:/^\d{9,20}$/', Rule::unique('users', 'nip')->ignore($pegawai->id)],
            'jenis_kelamin'      => ['nullable', Rule::in(['L', 'P'])],
            'status_kepegawaian' => ['nullable', Rule::in(['PNS', 'PPPK'])],
        ];

        $unitTerkunci = $this->unitTerkunci($pegawai);

        if (! $unitTerkunci) {
            $aturan['bagian_bidang_id']    = ['nullable', 'exists:bagian_bidangs,id'];
            $aturan['sub_bagian_seksi_id'] = [
                'nullable',
                Rule::exists('sub_bagian_seksis', 'id')->where('bagian_bidang_id', $request->input('bagian_bidang_id')),
            ];
        }

        $data = $request->validate($aturan);

        $pegawai->fill($data);

        $berubah = array_keys($pegawai->getDirty());
        $pegawai->save();

        Log::info('Superadmin mengubah data pegawai', [
            'superadmin_id' => $request->user()->id,
            'pegawai_id'    => $pegawai->id,
            'kolom'         => $berubah,
        ]);

        return redirect()->route('superadmin.pegawai.edit', $pegawai->id)
            ->with('success', 'Data pegawai berhasil diperbarui.');
    }

    public function resetPassword(Request $request, $id)
    {
        $pegawai = User::bukanSuperadmin()->findOrFail($id);

        $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed', \Illuminate\Validation\Rules\Password::defaults()],
        ], [
            'password.min'       => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        // Cast 'hashed' di model User otomatis meng-hash. remember_token diganti
        // agar sesi "ingat saya" lama tidak lagi berlaku.
       $pegawai->forceFill([
            'password'               => $request->password,
            'remember_token'         => Str::random(60),
            'wajib_ganti_kredensial' => true,   // pemilik akun wajib ganti sandi di login berikutnya
        ])->save();

// Tendang sesi lama akun ini (session driver = database)
if (config('session.driver') === 'database') {
    DB::table(config('session.table', 'sessions'))->where('user_id', $pegawai->id)->delete();
}

        Log::info('Superadmin mereset password pegawai', [
            'superadmin_id' => $request->user()->id,
            'pegawai_id'    => $pegawai->id,
        ]);

        return redirect()->route('superadmin.pegawai.edit', $pegawai->id)
            ->with('success', 'Password ' . $pegawai->name . ' berhasil direset. Pemilik akun akan diminta mengisi email aktif dan mengganti kata sandi saat login berikutnya.');
    }

    /** Akun yang memegang role kepala: unit kerjanya menentukan meja approval, jadi dikunci. */
    private function unitTerkunci(User $pegawai): bool
    {
        return $pegawai->hasAnyRole(User::ROLE_KEPALA);
    }
    public function importForm()
{
    $bagians = BagianBidang::with('subBagianSeksis')->orderBy('nama')->get();
    return view('superadmin.pegawai.import', compact('bagians'));
}

public function importTemplate()
{
    return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\TemplatePegawaiExport, 'template_pegawai.xlsx');
}

public function importProses(Request $request)
{
    set_time_limit(300);   // bcrypt per akun ±0,2 dtk
    $request->validate(['file_pegawai' => ['required', 'file', 'mimes:xlsx', 'max:2048']]);

    $baris = \Maatwebsite\Excel\Facades\Excel::toCollection(new \App\Imports\PegawaiBaruImport, $request->file('file_pegawai'))
        ->first() ?? collect();
    $baris = $baris->filter(fn ($r) => $r->filter(fn ($v) => filled($v))->isNotEmpty())->values();

    if ($baris->isEmpty()) return back()->withErrors(['file_pegawai' => 'File kosong.']);
    if ($baris->count() > 500) return back()->withErrors(['file_pegawai' => 'Maksimal 500 baris per file.']);

    $peta = BagianBidang::with('subBagianSeksis')->get()->mapWithKeys(fn ($b) => [
        mb_strtolower(trim($b->nama)) => ['id' => $b->id, 'sub' => $b->subBagianSeksis
            ->mapWithKeys(fn ($s) => [mb_strtolower(trim($s->nama)) => $s->id])->all()],
    ])->all();
    $nipAda   = User::pluck('nip')->filter()->flip();
    $emailAda = User::pluck('email')->map(fn ($e) => mb_strtolower($e))->flip();

    $valid = []; $galat = []; $nipFile = [];

    foreach ($baris as $i => $r) {
        $no = $i + 2;   // baris di Excel (1 = header)
        $e  = [];

        $nama   = trim((string) ($r['nama'] ?? ''));
        $rawNip = $r['nip'] ?? null;
        $nip    = is_string($rawNip) ? User::bersihkanNip($rawNip) : '';

        if ($nama === '' || mb_strlen($nama) > 255) $e[] = 'nama kosong atau lebih dari 255 karakter';

        if (! is_string($rawNip))                   $e[] = 'NIP harus berformat Teks (bukan angka). Pakai template';
        elseif (! preg_match('/^\d{18}$/', $nip))   $e[] = 'NIP harus 18 digit';
        elseif (isset($nipAda[$nip]))               $e[] = 'NIP sudah terdaftar';
        elseif (isset($nipFile[$nip]))              $e[] = "NIP ganda dengan baris {$nipFile[$nip]}";
        elseif (isset($emailAda[$nip . '@otban3.com'])) $e[] = 'email sementara untuk NIP ini sudah dipakai';
        if (preg_match('/^\d{18}$/', $nip)) $nipFile[$nip] = $no;

        $jk = match (mb_strtoupper(trim((string) ($r['jenis_kelamin'] ?? '')))) {
            'L', 'LAKI-LAKI', 'LAKI LAKI' => 'L', 'P', 'PEREMPUAN' => 'P', default => null,
        };
        if (! $jk) $e[] = 'jenis_kelamin harus L atau P';

        $status = mb_strtoupper(trim((string) ($r['status_kepegawaian'] ?? '')));
        if ($status === '') $status = User::statusKepegawaianDariNip($nip);
        if (! in_array($status, ['PNS', 'PPPK'], true)) $e[] = 'status_kepegawaian harus PNS atau PPPK';

        $kb = mb_strtolower(trim((string) ($r['bagian_bidang'] ?? '')));
        $ks = mb_strtolower(trim((string) ($r['sub_bagian_seksi'] ?? '')));
        $bagianId = $peta[$kb]['id'] ?? null;
        $subId    = $peta[$kb]['sub'][$ks] ?? null;
        if (! $bagianId) $e[] = 'bagian_bidang tidak dikenal';
        elseif (! $subId) $e[] = 'sub_bagian_seksi tidak dikenal pada bagian tersebut';

        if ($e) { $galat[] = "Baris {$no}: " . implode('; ', $e); continue; }

        $valid[] = compact('nama', 'nip', 'jk', 'status', 'bagianId', 'subId');
    }

    if ($galat) {
        return back()->with('import_galat', array_slice($galat, 0, 100))
                     ->with('import_galat_total', count($galat));
    }

    $akun = [];
    \Illuminate\Support\Facades\DB::transaction(function () use ($valid, &$akun) {
        foreach ($valid as $v) {
            $password = User::buatPasswordAwal();
            $user = User::create([
                'name' => $v['nama'], 'nip' => $v['nip'], 'email' => $v['nip'] . '@otban3.com',
                'password' => $password, 'jenis_kelamin' => $v['jk'], 'status_kepegawaian' => $v['status'],
                'bagian_bidang_id' => $v['bagianId'], 'sub_bagian_seksi_id' => $v['subId'],
                'jatah_cuti' => \App\Services\AturanCuti::jatahDasar(), 'wajib_ganti_kredensial' => true,
            ]);
            $user->assignRole('Pegawai');
            $akun[] = ['nip' => $v['nip'], 'nama' => $v['nama'], 'password' => $password];
        }
    });

    Log::info('Superadmin import pegawai', ['superadmin_id' => $request->user()->id, 'jumlah' => count($akun)]);

    return response()->view('superadmin.pegawai.import-hasil', compact('akun'))
        ->header('Cache-Control', 'no-store');
}
}