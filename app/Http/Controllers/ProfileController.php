<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Form profil pengguna.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();

        // Ambil data master untuk dropdown (jika diperlukan di view)
        $departemen = \App\Models\Departemen::orderBy('nama')->get(['id','nama']);
        $jabatan    = \App\Models\Jabatan::orderBy('nama')->get(['id','nama']);

        return view('profile.edit', [
            'user'       => $user,
            'departemen' => $departemen,
            'jabatan'    => $jabatan,
        ]);
    }

    /**
     * Update profil (nama, email, nomor_badge, departemen, jabatan, avatar).
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();

        // Isi field dasar sesuai validasi
        $user->fill($request->safe()->only([
            'nama', 'email', 'nomor_badge', 'departemen_id', 'jabatan_id',
        ]));

        // Reset verifikasi email jika email berubah
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        // Tangani unggah avatar (opsional)
        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');

            // Simpan ke storage public/avatars
            $path = $file->store('avatars', 'public');

            // Hapus avatar lama jika ada
            if (!empty($user->avatar_path) && Storage::disk('public')->exists($user->avatar_path)) {
                Storage::disk('public')->delete($user->avatar_path);
            }

            $user->avatar_path = $path;
        }

        $user->save();

        return Redirect::route('profile.edit')->with('success', 'Profil berhasil diperbarui.');
    }

    /**
     * (Opsional) Update password pada endpoint khusus.
     * Validasi disarankan di FormRequest terpisah, tapi untuk ringkas kita lakukan inline.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password'      => ['required', 'current_password'],
            'password'              => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();
        $user->password = bcrypt($request->input('password'));
        $user->save();

        return Redirect::route('profile.edit')->with('success', 'Password berhasil diperbarui.');
    }

    /**
     * Nonaktifkan penghapusan akun mandiri (demi integritas data).
     * Jika ingin, ini bisa diganti menjadi "deaktivasi" oleh Admin di modul terpisah.
     */
    public function destroy(Request $request): RedirectResponse
    {
        abort(403, 'Fitur hapus akun dinonaktifkan untuk menjaga integritas data.');
    }
}
