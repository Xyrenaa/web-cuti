<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Hash, Log};

class DataPribadiController extends Controller
{
    public function telepon(Request $request, $id)
    {
        $request->validate(['password' => ['required', 'string']]);
        $pengakses = $request->user();

        if (! Hash::check($request->password, $pengakses->password)) {
            Log::warning('Password salah saat membuka data pribadi', [
                'pengakses_id' => $pengakses->id, 'pegawai_id' => (int) $id, 'ip' => $request->ip(),
            ]);
            return response()->json(['message' => 'Password salah.'], 422);
        }

        $pegawai = User::bukanSuperadmin()->findOrFail($id);

        DB::table('log_akses_data_pribadi')->insert([
            'pengakses_id' => $pengakses->id, 'pegawai_id' => $pegawai->id,
            'data' => 'telepon', 'ip' => $request->ip(), 'diakses_pada' => now(),
        ]);

        return response()->json(['telepon' => $pegawai->telepon])
            ->header('Cache-Control', 'no-store');
    }
}