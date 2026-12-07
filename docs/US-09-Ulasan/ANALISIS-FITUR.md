# Analisis Fitur US-09 — Ulasan Pekerja

## 1. Konteks Arsitektur Project BisaKerja

- **Framework:** Laravel 13.43.0 (PHP 8.4.12)
- **Autentikasi:** Laravel Session (`/auth/session`) & Sanctum (`pengguna` sebagai model autentikasi utama `App\Models\User`).
- **Role Pengguna (`pengguna.role`):**
  - `penyedia_pekerjaan` (Penyedia / Pemberi Kerja)
  - `pencari_kerja` (Pekerja / Pelamar)
  - `admin` (Administrator)
- **Tampilan UI:** Blade Templates, Tailwind CSS v4 (`resources/css/app.css`), dan Vanilla JavaScript.
- **Database:** MySQL `bisaKerja-db2` (pengembangan lokal) dan SQLite `:memory:` (automated testing PHPUnit).

---

## 2. Penentuan Status Pekerjaan Selesai

Berdasarkan pemeriksaan model `App\Models\Lamaran`, `SeekerApplicationController`, dan `SeekerApplicationTest`:

- Tabel `lamaran` menyimpan dua status terpisah:
  - `status_lamaran`: `menunggu`, `diterima`, `ditolak`, `ditarik`
  - `status_pekerjaan`: `belum_mulai`, `berlangsung`, `selesai`, `dibatalkan`
- Pekerjaan dinyatakan selesai oleh sistem apabila **`lamaran.status_pekerjaan === 'selesai'`**.
- Untuk kebutuhan US-09, pekerja dapat diulas apabila memenuhi **kedua syarat berikut**:
  1. `lamaran.status_lamaran === 'diterima'`
  2. `lamaran.status_pekerjaan === 'selesai'`

---

## 3. Aturan Bisnis & Batasan Keamanan

1. **Kontrol Akses Role:**
   - Seluruh operasi CRUD (`index`, `create`, `store`, `show`, `edit`, `update`, `destroy`) hanya boleh diakses oleh pengguna terautentikasi dengan role `penyedia_pekerjaan`.
   - Pengguna dengan role `pencari_kerja` hanya dapat mengakses halaman daftar ulasan yang diterimanya (`seeker.reviews.index`) secara *read-only*.
   - Pengguna yang belum login diarahkan ke halaman login (`route('login')`).
2. **Kepemilikan Data (Anti-IDOR):**
   - Penyedia hanya dapat mengulas lamaran yang berasal dari lowongan miliknya sendiri (`lowongan.id_penyedia === auth()->id()`).
   - Penyedia hanya dapat melihat detail, mengubah, dan menghapus ulasan yang dibuat oleh dirinya sendiri (`ulasan.id_pemberi_ulasan === auth()->id()`).
   - Nilai `id_pemberi_ulasan` diambil langsung dari pengguna yang login (`auth()->user()->id_pengguna`), sedangkan `id_penerima_ulasan` diambil langsung dari `lamaran->id_pencari` di server, bukan dari input pengguna.
3. **Pencegahan Ulasan Ganda:**
   - Satu lamaran hanya boleh memiliki satu ulasan dari Penyedia terkait (`uq_ulasan_lamaran_pemberi` pada `id_lamaran` + `id_pemberi_ulasan`), dijaga pada level logika aplikasi dan constraint database.
4. **Integritas Data saat Delete:**
   - Menghapus ulasan hanya menghapus baris pada tabel `ulasan` tanpa menghapus atau mengubah baris di tabel `lamaran`, `lowongan`, maupun `pengguna`.

