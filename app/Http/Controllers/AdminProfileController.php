<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

/**
 * DRAFT: Implementasi awal SCRUM-87 (US-18: Pengelolaan Profil Akun Admin).
 * Masih perlu disesuaikan setelah Acceptance Criteria Jira dikonfirmasi.
 */
class AdminProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('admin.profile', [
            'user' => $this->authenticatedAdmin($request),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $this->authenticatedAdmin($request);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'username' => [
                'nullable',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('pengguna', 'username')->ignore($user->id_pengguna, 'id_pengguna'),
            ],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('pengguna', 'email')->ignore($user->id_pengguna, 'id_pengguna'),
            ],
            'nomor_telepon' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'jenis_kelamin' => ['nullable', Rule::in(['laki-laki', 'perempuan'])],
            'deskripsi_diri' => ['nullable', 'string', 'max:2000'],
            'foto_profil' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'nama.max' => 'Nama lengkap maksimal 100 karakter.',
            'username.max' => 'Username maksimal 50 karakter.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung, dan garis bawah.',
            'username.unique' => 'Username sudah digunakan oleh akun lain.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 150 karakter.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'nomor_telepon.max' => 'Nomor telepon maksimal 20 karakter.',
            'alamat.max' => 'Alamat maksimal 1000 karakter.',
            'jenis_kelamin.in' => 'Jenis kelamin tidak valid.',
            'deskripsi_diri.max' => 'Deskripsi diri maksimal 2000 karakter.',
            'foto_profil.image' => 'Foto profil harus berupa file gambar.',
            'foto_profil.mimes' => 'Foto profil harus berformat JPG, JPEG, atau PNG.',
            'foto_profil.max' => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        $oldPhotoPath = $user->foto_profil;
        $newPhotoPath = null;

        if ($request->hasFile('foto_profil')) {
            $newPhotoPath = $request->file('foto_profil')->store('foto-profil', 'public');

            if ($newPhotoPath === false) {
                throw new RuntimeException('Foto profil gagal disimpan. Silakan coba kembali.');
            }

            $validated['foto_profil'] = $newPhotoPath;
        }

        try {
            DB::transaction(function () use ($user, $validated): void {
                if (! $user->update($validated)) {
                    throw new RuntimeException('Profil admin gagal disimpan. Silakan coba kembali.');
                }
            });
        } catch (Throwable $exception) {
            $this->deleteStoredFile('public', $newPhotoPath);

            throw $exception;
        }

        if ($newPhotoPath !== null && $oldPhotoPath !== null && str_starts_with($oldPhotoPath, 'foto-profil/')) {
            $this->deleteStoredFile('public', $oldPhotoPath);
        }

        return redirect()
            ->route('admin.profile.edit')
            ->with('success', 'Profil admin berhasil diperbarui.');
    }

    private function authenticatedAdmin(Request $request): User
    {
        $user = $request->user();

        abort_unless(
            $user instanceof User
            && $user->role === 'admin'
            && $user->status_akun !== 'ditangguhkan',
            403
        );

        return $user;
    }

    private function deleteStoredFile(string $disk, ?string $path): void
    {
        if ($path !== null && ! Storage::disk($disk)->delete($path)) {
            Log::warning('Gagal menghapus berkas foto profil admin.', [
                'disk' => $disk,
                'path' => $path,
            ]);
        }
    }
}
