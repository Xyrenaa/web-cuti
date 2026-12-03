<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Notifications\PasswordDiubahNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    public function edit()
    {
        return view('auth.ganti-password');
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', Password::defaults(), 'confirmed', 'different:current_password'],
        ]);

        $user = $request->user();
        $user->update(['password' => Hash::make($validated['password'])]);

        // Sesi baru untuk perangkat ini, dan keluarkan semua sesi lain akun ini.
        $request->session()->regenerate();
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        // Email pemberitahuan: lewati email sementara (belum bisa menerima surat).
        // Gagal kirim tidak boleh membatalkan penggantian sandi yang sudah berhasil.
        if ($user->email && ! str_ends_with(strtolower($user->email), '@otban3.com')) {
            try {
                $user->notify(new PasswordDiubahNotification(
                    $request->ip() ?? '-',
                    now()->translatedFormat('d F Y H:i')
                ));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('status', 'password-updated');
    }
}