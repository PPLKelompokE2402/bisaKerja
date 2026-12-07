# Dokumentasi Implementasi Teknis US-09 (Ulasan Pekerja)

## 1. Komponen Backend

### A. Migration
- [database/migrations/2026_12_07_000001_create_ulasan_table.php](../../database/migrations/2026_12_07_000001_create_ulasan_table.php)
  - Membuat tabel `ulasan` pada database pengujian (SQLite `:memory:`) dan memverifikasi tabel serta kolom utama (`rating`, `komentar`, `tanggal_ulasan`) secara aman pada MySQL `bisaKerja-db2` tanpa merusak skema atau data existing.

### B. Model & Relasi
- [app/Models/Ulasan.php](../../app/Models/Ulasan.php)
  - `$table = 'ulasan'`, `$primaryKey = 'id_ulasan'`
  - `CREATED_AT = 'tanggal_ulasan'`, `UPDATED_AT = null`
  - Relasi: `lamaran()`, `pemberiUlasan()`, `penerimaUlasan()`
  - Query scope: `scopeOwnedByProvider()`, `scopeReceivedByWorker()`
- [app/Models/Lamaran.php](../../app/Models/Lamaran.php)
  - Menambahkan relasi `ulasan()`, helper `isEligibleForReview()`, dan scope `scopeEligibleForReviewByProvider()`.
- [app/Models/User.php](../../app/Models/User.php)
  - Menambahkan relasi `ulasanDiberikan()` dan `ulasanDiterima()`.

### C. Validasi & Otorisasi
- [app/Http/Requests/StoreUlasanRequest.php](../../app/Http/Requests/StoreUlasanRequest.php)
  - Memastikan hanya `penyedia_pekerjaan` yang lolos `authorize()`.
  - Memvalidasi `id_lamaran` (`required|integer|exists:lamaran,id_lamaran`), `rating` (`required|integer|min:1|max:5`), dan `komentar` (`required|string|min:5|max:1000`, setelah di-`trim()`).
- [app/Http/Requests/UpdateUlasanRequest.php](../../app/Http/Requests/UpdateUlasanRequest.php)
  - Memvalidasi perubahan `rating` (1–5) dan `komentar` (5–1000 karakter).
- [app/Policies/UlasanPolicy.php](../../app/Policies/UlasanPolicy.php)
  - `viewAny`, `create`: khusus `penyedia_pekerjaan`.
  - `createForApplication`: memastikan lamaran berasal dari `lowongan` milik penyedia terkait.
  - `view`, `update`, `delete`: memastikan penyedia adalah pembuat ulasan (`id_pemberi_ulasan`).
  - `viewReceived`: khusus `pencari_kerja`.

### D. Controller & Route
- [app/Http/Controllers/UlasanController.php](../../app/Http/Controllers/UlasanController.php)
  - `index`: menampilkan statistik ringkas, daftar pekerja selesai yang menunggu ulasan, dan riwayat ulasan penyedia.
  - `create` & `store`: memverifikasi kepemilikan lowongan, `status_lamaran === 'diterima'`, `status_pekerjaan === 'selesai'`, serta pencegahan duplikasi ulasan sebelum menyimpan (`id_pemberi_ulasan` dan `id_penerima_ulasan` ditetapkan di server).
  - `show`: menampilkan detail lengkap ulasan milik penyedia.
  - `edit` & `update`: menampilkan form terisi nilai sebelumnya dan memperbarui `rating` serta `komentar`.
  - `destroy`: menghapus baris pada tabel `ulasan` tanpa memengaruhi tabel `lamaran`, `lowongan`, ataupun `pengguna`.
  - `received`: menampilkan rata-rata rating dan daftar ulasan *read-only* milik pekerja yang login.
- [routes/web.php](../../routes/web.php)
  - Penyedia (`middleware(['auth', 'role:penyedia_pekerjaan'])`): `ulasan.index`, `ulasan.create`, `ulasan.store`, `ulasan.show`, `ulasan.edit`, `ulasan.update`, `ulasan.destroy`.
  - Pekerja (`middleware(['auth', 'role:pencari_kerja'])`): `seeker.reviews.index` (`/ulasan-saya`).

---

## 2. Komponen Frontend (Blade & Tailwind CSS v4)

- [resources/views/ulasan/index.blade.php](../../resources/views/ulasan/index.blade.php) — Halaman daftar ulasan penyedia, pekerja menunggu ulasan, empty state, dan tombol aksi.
- [resources/views/ulasan/create.blade.php](../../resources/views/ulasan/create.blade.php) — Form tambah ulasan dengan ringkasan lamaran, rating bintang interaktif 1–5, dan penghitung karakter komentar.
- [resources/views/ulasan/show.blade.php](../../resources/views/ulasan/show.blade.php) — Halaman detail ulasan lengkap dengan aksi Edit dan Hapus.
- [resources/views/ulasan/edit.blade.php](../../resources/views/ulasan/edit.blade.php) — Form ubah rating dan komentar yang memuat nilai ulasan sebelumnya.
- [resources/views/ulasan/received.blade.php](../../resources/views/ulasan/received.blade.php) — Halaman *read-only* ulasan diterima untuk pencari kerja.
- Partial pendukung:
  - `resources/views/ulasan/partials/star-rating-display.blade.php`
  - `resources/views/ulasan/partials/star-rating-input.blade.php`
  - `resources/views/ulasan/partials/delete-modal.blade.php`
- Integrasi navigasi minimal:
  - Menu **Ulasan Pekerja** pada [resources/views/components/layouts/employer.blade.php](../../resources/views/components/layouts/employer.blade.php)
  - Menu **Ulasan Saya** pada [resources/views/components/seeker/sidebar.blade.php](../../resources/views/components/seeker/sidebar.blade.php)
