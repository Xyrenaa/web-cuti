<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    /** Admin & Superadmin adalah akun instansi: tidak punya halaman profil. */
    private function tanpaProfil(Request $request)
    {
        $u = $request->user();
        if ($u->hasRole('Superadmin'))        return redirect()->route('superadmin.dashboard');
        if ($u->hasRole('Admin Kepegawaian')) return redirect()->route('admin.dashboard');
        return null;
    }

    public function show(Request $request)
    {
        if ($r = $this->tanpaProfil($request)) return $r;
        return view('profile.show', ['user' => $request->user()]);
    }

    public function edit(Request $request)
    {
        if ($r = $this->tanpaProfil($request)) return $r;
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(ProfileUpdateRequest $request)
    {
        if ($r = $this->tanpaProfil($request)) return $r;

        $user = $request->user();
        $user->fill($request->validated());   // hanya name & telepon

        if ($request->filled('cropped_avatar')) {
            $mentah = (string) $request->cropped_avatar;
            $input  = $request->except('cropped_avatar');   // jangan flash base64 besar ke session

            if (! preg_match('#^data:image/(png|jpeg|webp);base64,#', $mentah, $m)) {
                return back()->withInput($input)->withErrors(['cropped_avatar' => 'Format foto tidak valid.']);
            }
            $biner = base64_decode(substr($mentah, strlen($m[0])), true);
            if ($biner === false || strlen($biner) > 2 * 1024 * 1024) {
                return back()->withInput($input)->withErrors(['cropped_avatar' => 'Foto tidak valid atau lebih dari 2 MB.']);
            }
            $info = @getimagesizefromstring($biner);
            $ext = match ($info[2] ?? null) {
                IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_WEBP => 'webp', default => null,
            };
            if (! $ext) {
                return back()->withInput($input)->withErrors(['cropped_avatar' => 'File bukan gambar yang valid.']);
            }

            $disk = Storage::disk('public');
            $nama = $user->id . '_avatar_' . Str::random(20) . '.' . $ext;
            $disk->put('avatars/' . $nama, $biner);
            if ($user->avatar) $disk->delete('avatars/' . $user->avatar);
            $user->avatar = $nama;
        }

        $user->save();

        return redirect()->route('profile.show')->with('status', 'profile-updated');
    }
}