<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        return view('profile.show', [
            'user' => $request->user(),
        ]);
    }
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
   */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        // 1. Definisikan variabel $user di awal agar rapi
        $user = $request->user(); 

        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        if ($request->filled('cropped_avatar')) {
    $mentah = (string) $request->cropped_avatar;

    if (! preg_match('#^data:image/(png|jpeg|webp);base64,#', $mentah, $m)) {
        return back()->withErrors(['cropped_avatar' => 'Format foto tidak valid.']);
    }

    $biner = base64_decode(substr($mentah, strlen($m[0])), true);
    if ($biner === false || strlen($biner) > 2 * 1024 * 1024) {
        return back()->withErrors(['cropped_avatar' => 'Foto tidak valid atau lebih dari 2 MB.']);
    }

    // Tipe ditentukan dari ISI file, bukan dari teks kiriman klien
    $info = @getimagesizefromstring($biner);
    $ekstensi = match ($info[2] ?? null) {
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_WEBP => 'webp',
        default        => null,
    };
    if (! $ekstensi) {
        return back()->withErrors(['cropped_avatar' => 'File bukan gambar yang valid.']);
    }

    $disk = \Illuminate\Support\Facades\Storage::disk('public');
    $namaFile = $user->id . '_avatar_' . \Illuminate\Support\Str::random(20) . '.' . $ekstensi;
    $disk->put('avatars/' . $namaFile, $biner);

    if ($user->avatar) {
        $disk->delete('avatars/' . $user->avatar);   // jangan numpuk file lama
    }
    $user->avatar = $namaFile;
}
        // Simpan semua perubahan ke database (sekarang $user sudah dikenali!)
        $user->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    
    
    // =========================================================
    // FUNGSI KHUSUS ADMIN
    // =========================================================

    /**
     * Menampilkan halaman profil admin.
     */
    public function showAdmin(Request $request)
    {
        return view('admin.profile.show', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Menampilkan form edit profil admin.
     */
    public function editAdmin(Request $request)
    {
        return view('admin.profile.edit', [
            'user' => $request->user(),
        ]);
    }
}
