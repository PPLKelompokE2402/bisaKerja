# Implementasi Pekerjaan Saya

Tanggal: 10 Desember 2026. Branch: `Haidar_Branch`.

## Hasil analisis proyek

- Working tree awal bersih. Tidak dilakukan pergantian branch, pull, merge, commit, atau push.
- Versi terpasang dikonfirmasi dengan `composer show --direct`: PHP CLI 8.4.13, Laravel 13.40.0, Sanctum 4.3.3, PHPUnit 12.5.43, Pint 1.32.1, dan Boost 2.10.4. Versi constraint di `composer.json` tidak selalu sama dengan versi terpasang.
- Frontend menggunakan Blade. `package.json` mencantumkan Vite 8, Tailwind CSS 4, dan Laravel Vite Plugin 3; halaman pencari kerja juga menggunakan stylesheet dan JavaScript langsung di `public/`.
- `app/Http/Controllers` menangani halaman dan aksi web; controller monitoring JSON ada di subfolder `Api`. `resources/views/components` menyediakan header dan sidebar bersama. Factory dan PHPUnit feature test sudah tersedia.
- `AGENTS.md` dan `CLAUDE.md` diperiksa. `.ai/rules` tidak tersedia. Skill Laravel dan testing dibaca dari paket Boost yang terpasang di `vendor/laravel/boost/.ai/laravel/skill/`.
- Sumber data terbaru adalah `Lamaran` (`lamaran`) → `JobVacancy` (`lowongan`) → `User` (`pengguna`). `JobApplicationController` menyimpan pengajuan baru ke `lamaran`; halaman Lowongan, Lamaran Saya, dan Pelamar Saya memakai relasi ini.
- `JobApplication` → `Job` masih tersedia untuk tabel lama `job_applications` dan `job_listings`. Tabel `job_vacancies` juga masih ada. Fitur baru tidak menggabungkan sumber lama tersebut karena akan berpotensi menduplikasi atau menampilkan pekerjaan yang tidak terkait alur terbaru.
- Login yang sudah ada membuat token Sanctum dan session melalui `/auth/session`. Fitur baru memakai session web asli, middleware `auth` dan `role:pencari_kerja`, serta CSRF untuk form. Tidak ada autentikasi demo atau bypass baru.
- Halaman Lamaran Saya tetap menggunakan controller JSON dan tampilan yang sudah ada. Tidak ada penggantian implementasinya.
- `ProviderApplicantController` pada checkout ini hanya menyediakan monitoring/detail/berkas pelamar. Belum ditemukan endpoint keputusan menerima atau menolak lamaran. Fitur baru membaca keputusan `status_lamaran = diterima` yang tersimpan dan tidak menambahkan proses persetujuan di luar cakupan.

Skema database MySQL aktif diperiksa memakai tool `database-schema` Boost. Kolom yang dibutuhkan sudah ada:

| Data | Sumber |
| --- | --- |
| Pemilik pekerjaan | `lamaran.id_pencari` |
| Bukti lamaran diterima | `lamaran.status_lamaran = diterima` |
| Status pengerjaan | `lamaran.status_pekerjaan` |
| Mulai dan selesai aktual | `lamaran.tanggal_mulai`, `lamaran.tanggal_selesai` |
| Judul, lokasi, upah, jadwal | `lowongan.judul`, `lokasi`, `upah`, `waktu_pekerjaan` |
| Penyedia | Relasi `lowongan.employer`, menggunakan `nama_usaha` jika terisi, lalu `nama` |

Enum MySQL `status_pekerjaan` berisi `belum_mulai`, `berlangsung`, `selesai`, dan `dibatalkan`. Pemeriksaan agregat read-only melalui Boost menemukan sembilan lamaran: semuanya `menunggu` / `belum_mulai`. Karena belum ada yang diterima, empty state pada database lokal saat pemeriksaan merupakan hasil yang sesuai.

## Arsitektur dan alur fitur

1. Login sebagai pencari kerja menggunakan halaman login yang sudah ada.
2. Pilih **Pekerjaan Saya** pada sidebar yang dipakai Beranda/Lowongan, Lamaran Saya, Chat, dan Profil.
3. `SeekerWorkController@index` membatasi query dengan ID pengguna dari session dan `status_lamaran = diterima`. Parameter browser tidak menentukan pemilik pekerjaan.
4. Relasi lowongan dan penyedia di-eager-load. Halaman memakai dua tabel seperti pola Lamaran Saya: pekerjaan aktif dan riwayat. Masing-masing dipaginasi 15 baris, dengan parameter `active_page` dan `history_page` yang independen.
5. Pekerjaan selesai/dibatalkan masuk riwayat. Status lama yang tidak dikenali tetap terlihat tanpa tombol perubahan. Halaman pagination yang melebihi batas diarahkan ke halaman terakhir yang valid.
6. Form memperbarui status melalui PATCH, lalu melakukan redirect ke halaman yang membaca ulang database. Status tetap tersimpan saat refresh. Notifikasi berhasil/gagal dan kesalahan validasi ditampilkan dalam bahasa Indonesia.

Header dan sidebar dipakai ulang melalui `<x-app-header />` dan `<x-seeker.sidebar />`. Gaya tabel, tombol, latar, font, radius, dan spacing memakai `seeker-applications.css`. CSS tambahan hanya dimuat di halaman baru dan seluruh selektornya diawali `.seeker-work`. Tabel dapat digeser pada layar kecil; navigasi halaman baru dapat membungkus ke baris berikutnya. Tidak ada library atau design system baru.

Halaman dirender di server sehingga tidak membutuhkan loading pengambilan data melalui AJAX. Ketika form dikirim, JavaScript menampilkan pesan menyimpan dan menonaktifkan tombol untuk mencegah kiriman berulang. Tanpa JavaScript, form dan checkbox konfirmasi tetap bekerja. Kegagalan query daftar menghasilkan tampilan retry dengan HTTP 503; kegagalan query pembaruan menghasilkan notifikasi gagal tanpa membocorkan detail SQL.

## Transisi status dan keamanan

| Status tersimpan | Label | Aksi yang tersedia |
| --- | --- | --- |
| `NULL` atau `belum_mulai` | Belum Dimulai | Mulai Kerjakan → `berlangsung` |
| `berlangsung` | Sedang Dikerjakan | Tandai Selesai → `selesai` |
| `selesai` | Selesai | Riwayat, tanpa aksi |
| `dibatalkan` | Dibatalkan | Riwayat, tanpa aksi |
| Nilai lain | Status belum dikenali | Hanya dibaca; hubungi penyedia |

- `NULL` diperlakukan sebagai belum dimulai agar kompatibel dengan migration yang mengizinkan NULL. Pembacaan tidak mengubah nilai lama.
- Mulai mengisi `tanggal_mulai` jika belum terisi. Selesai mengisi `tanggal_selesai`; tanggal mulai tetap dipertahankan.
- Selesai memerlukan checkbox konfirmasi yang divalidasi server. Jika JavaScript aktif, pengguna juga mendapat dialog konfirmasi sebelum form dikirim.
- Tidak dapat melompati tahap mulai, kembali ke tahap sebelumnya, membuka kembali pekerjaan selesai, atau membatalkan pekerjaan melalui fitur ini.
- Nilai status dan urutan transisi divalidasi di server berdasarkan konstanta model. Atribut dari request yang tidak berkaitan, termasuk pemilik, status lamaran, dan tanggal, tidak ikut disimpan.
- Query pembaruan memeriksa kembali ID, kepemilikan, penerimaan lamaran, dan status pekerjaan sebelumnya dalam satu UPDATE bersyarat. Perubahan bersamaan tidak ditimpa; pengguna mendapat pesan untuk memeriksa status terbaru.
- Pekerjaan pengguna lain dan lamaran yang belum diterima mengembalikan 404 pada endpoint perubahan. Penyedia/admin ditolak dengan 403. Tamu dialihkan ke login. Session akun ditangguhkan juga ditolak.
- `status_lamaran` dan `status_lowongan` tidak diubah. Penyelesaian seorang pekerja tidak menyelesaikan lowongan untuk semua pelamar.
- Output pengguna di-escape melalui Blade. Respons berhasil menggunakan cache privat `no-store`. Data pekerjaan tidak dihapus.

## File baru dan alasan

| File | Alasan |
| --- | --- |
| `app/Http/Controllers/SeekerWorkController.php` | Query pekerjaan milik akun login, pagination, otorisasi, validasi, perubahan status atomik, serta penanganan kesalahan database. |
| `resources/views/seeker/work.blade.php` | Dua tabel pekerjaan, informasi penyedia/jadwal/upah, form status, konfirmasi, empty state, notifikasi, dan retry. |
| `public/css/seeker-work.css` | Gaya khusus fitur dan penyesuaian responsif tanpa mengganti stylesheet global. |
| `public/js/seeker-work.js` | Dialog selesai, pesan menyimpan, pencegahan kiriman ganda, serta pemulihan tombol saat kembali melalui browser. |
| `tests/Feature/SeekerWorkTest.php` | 32 kasus feature testing dengan database SQLite memory yang terisolasi. |
| `IMPLEMENTASI_PEKERJAAN_SAYA.md` | Analisis, penggunaan, hasil pengujian, dan skenario Selenium IDE. |

## File lama yang dimodifikasi

| File | Alasan |
| --- | --- |
| `app/Models/Lamaran.php` | Menambahkan label dan transisi status pekerjaan sebagai sumber aturan yang dipakai controller dan view. Relasi/fillable/casts lama dipertahankan. |
| `routes/web.php` | Menambahkan dua named route untuk halaman dan perubahan status dengan autentikasi, role, serta cache privat. |
| `resources/views/components/seeker/sidebar.blade.php` | Menambahkan satu menu Pekerjaan Saya dan penanda aktif tanpa mengganti tujuan navigasi lain. |

Tidak ada migration, tabel, model, dependency, atau konfigurasi global baru. Tidak ada perintah migrasi yang dijalankan terhadap database utama. Log pengujian lokal disimpan di `storage/app/private/pekerjaan-saya-baseline.txt` dan `pekerjaan-saya-final.txt`, yang diabaikan Git.

## Route dan menjalankan secara lokal

| Metode | Path | Named route |
| --- | --- | --- |
| GET | `/pekerjaan-saya` | `seeker.work.index` |
| PATCH | `/pekerjaan-saya/{lamaran}/status` | `seeker.work.update` |

URL dikonfirmasi melalui `get-absolute-url` Boost: **http://localhost:8000/pekerjaan-saya**.

1. Pastikan lingkungan proyek dan database yang sudah ada dapat digunakan, lalu jalankan `php artisan serve` sesuai konfigurasi lokal.
2. Masuk melalui login asli sebagai pencari kerja dan pilih Pekerjaan Saya.
3. Untuk pekerjaan berisi data, gunakan lamaran diterima yang telah disiapkan oleh tim di lingkungan uji. Checkout saat ini belum menyediakan aksi penerimaan lamaran pada UI penyedia. Tidak perlu menambah data dummy atau mengganti status database utama untuk membuka halaman kosong.
4. Tidak perlu build ulang Vite untuk aset baru ini karena dimuat langsung dari `public/css` dan `public/js`. Gunakan proses Vite proyek jika menguji halaman lain yang membutuhkannya.
5. Jalankan test fitur dengan `php artisan test --compact tests/Feature/SeekerWorkTest.php`.
6. Jalankan regresi dengan `php artisan test --compact`. Semua test tersebut memakai konfigurasi SQLite `:memory:` dari `phpunit.xml`, bukan MySQL utama. Pastikan lingkungan terminal tidak menimpa konfigurasi testing tersebut.

## Pengujian yang benar-benar dijalankan

| Pemeriksaan | Hasil |
| --- | --- |
| Fitur baru | **32 lulus, 179 assertion** |
| Seluruh suite sesudah implementasi | **179 test: 143 lulus, 13 failure, 23 error; 1.122 assertion** |
| Perbandingan regresi | Nama seluruh 36 kegagalan lama sama dengan baseline; tidak ada kegagalan baru. Sebanyak 147 test lama terdiri dari 111 lulus, 13 failure, dan 23 error. |
| Route dan middleware | Dua route terdaftar; auth, role pencari kerja, web/CSRF, dan cache privat terkonfirmasi. |
| Sintaks JavaScript | `node --check public/js/seeker-work.js` lulus. |
| Format PHP | Pint pada empat file PHP yang diubah lulus. Pemanggilan `--dirty --format agent` sudah dicoba, tetapi pemindaian terhalang akses baca `.pytest_cache`; fallback menggunakan daftar file eksplisit. |
| Whitespace diff | `git diff --check` lulus. |

Test baru mencakup akses, navigasi, role, akun ditangguhkan, pembatasan pemilik, menunggu/ditolak/ditarik tidak tampil, status NULL, informasi lowongan/penyedia, upah nol/pecahan, tanggal kosong, escaping, riwayat selesai/dibatalkan, status tidak dikenal, transisi valid/tidak valid, konfirmasi, persistensi dan refresh, payload manipulasi, integrasi riwayat Lamaran Saya, pagination, serta kegagalan baca/tulis dan pembaruan bersamaan.

Baseline yang disimpan ulang memuat satu test scaffold hasil generator sebelum diganti dengan pengujian fitur; test scaffold tersebut dikecualikan dari perbandingan 147 test lama. Perbandingan dilakukan terhadap nama `failures` dan `error_details`, bukan hanya jumlah.

Kegagalan lama yang ditemukan meliputi test memakai kolom lama `name`/`title`, kolom profil yang tidak tersedia pada skema SQLite hasil migration (`jenis_pemberi`/`tanggal_lahir`), ekspektasi redirect/enum/validasi lama, serta ekstensi GD yang belum terpasang. Kegagalan tersebut tidak diperbaiki di luar cakupan.

**Selenium IDE, pemeriksaan visual browser, dan perjalanan lengkap dari keputusan penyedia sampai penyelesaian belum dijalankan.** Tidak ada klaim bahwa seluruh suite proyek atau seluruh alur browser sudah lulus.

## Skenario manual untuk Selenium IDE

Gunakan database pengujian terpisah dan akun asli pengujian: pencari A, pencari B, penyedia, serta admin. Siapkan lewat fixture/factory lingkungan testing: A mempunyai satu lamaran diterima/belum mulai, satu diterima/berlangsung, satu diterima/selesai, satu menunggu, dan satu ditolak; B mempunyai pekerjaan diterima sendiri. Simpan ID lamaran tersebut sebagai variabel Selenium IDE `workA`, `runningA`, `finishedA`, dan `workB`. Jangan menaruh kata sandi akun nyata di file rekaman yang dibagikan.

Base URL mengikuti server pengujian. Rekam langkah login dari halaman asli karena ID form mengikuti implementasi login yang sudah ada. Selector baris adalah `css=#work-row-${workA}`; ubah variabel sesuai pekerjaan yang diuji.

| Skenario | Langkah/command utama | Hasil yang diperiksa |
| --- | --- | --- |
| Akses lewat navigasi | Login A; `click` pada `linkText=Pekerjaan Saya`; `waitForElementVisible` pada `css=#work-active` | Judul tampil, menu memiliki `aria-current=page`, kedua bagian terlihat. |
| Daftar milik A | `assertElementPresent` pada baris A; `assertElementNotPresent` pada baris B, menunggu, dan ditolak | Informasi judul, penyedia, lokasi, upah, jadwal, dan status sesuai fixture. |
| Mulai bekerja | `click` pada `css=#work-row-${workA} button[type=submit]`; tunggu halaman baru; `assertText` badge | Badge menjadi Sedang Dikerjakan dan notifikasi berhasil muncul. |
| Persistensi | `refresh`; tunggu baris A | Status tetap Sedang Dikerjakan; tersedia tombol Tandai Selesai. |
| Tanpa checkbox | Klik Tandai Selesai tanpa mencentang checkbox | Validasi browser menahan form; status tetap berlangsung. Validasi server juga diuji PHPUnit. |
| Batalkan dialog | `check` pada checkbox konfirmasi baris A; `chooseCancelOnNextConfirmation`; klik Tandai Selesai; `assertConfirmation` dengan teks dialog | Pekerjaan tetap berada pada bagian aktif dan tombol tetap dapat digunakan. |
| Selesaikan | `chooseOkOnNextConfirmation`; klik Tandai Selesai; `assertConfirmation` berisi `Tandai pekerjaan ini selesai? Status ini tidak dapat diubah kembali.` | Baris pindah ke `#work-history`, badge Selesai, notifikasi berhasil. |
| Riwayat setelah refresh | `refresh`; `assertElementPresent` pada `css=#work-history #work-row-${workA}` | Tetap tersimpan; tidak ada tombol perubahan pada baris selesai. |
| Konsistensi Lamaran Saya | Buka menu Lamaran Saya dan tunggu data riwayat | Pekerjaan selesai yang sama muncul pada riwayat; keputusan lamaran tetap diterima pada database uji. |
| Pekerjaan pengguna lain | Login B lalu buka Pekerjaan Saya | Baris milik A tidak tampil. Manipulasi endpoint update A ditolak 404 dalam PHPUnit; jangan mengandalkan menyembunyikan tombol sebagai otorisasi. |
| Empty state | Login pencari tanpa lamaran diterima | Empty state aktif dan riwayat tampil; tautan Cari lowongan bekerja. |
| Tamu dan role lain | Logout; `open /pekerjaan-saya`; ulangi setelah login penyedia/admin | Tamu ke login, penyedia/admin ditolak. |
| Pagination | Siapkan lebih dari 15 pekerjaan aktif dan riwayat; klik Berikutnya pada masing-masing | Pagination independen, pekerjaan tidak tercampur antaruser. |
| Navigasi dan responsif | Uji Beranda, Lamaran Saya, Chat, Profil; buka ukuran desktop dan 390px/360px | Tujuan navigasi tetap benar; header konsisten; tabel dapat digeser, halaman baru tidak melebar karena tabel. |
| Kiriman ganda dan kembali | Klik aksi dua kali dengan cepat; gunakan Back setelah submit | Tidak terjadi transisi ganda, tombol tidak terkunci setelah kembali. |
| Kegagalan koneksi | Di lingkungan uji saja, hentikan akses DB sementara; buka halaman atau kirim form | Query daftar menampilkan retry; query perubahan menampilkan pesan gagal setelah koneksi/session memungkinkan request diproses. PHPUnit menguji kedua kegagalan query secara terisolasi. |

Pekerjaan yang sudah dimulai/selesai perlu fixture baru sebelum mengulang skenario transisi; fitur sengaja tidak menyediakan tombol mengembalikan status.

## Batas integrasi

- Alur menerima/menolak oleh penyedia perlu disediakan modul tim terkait untuk pengujian end-to-end lengkap. Keputusan itu harus mengubah baris `lamaran` yang sama agar langsung terbaca di halaman ini.
- Penulisan status dari modul lain harus memakai nilai enum yang sama dan tidak mengubah `status_lamaran` ketika hanya mengubah progres pekerjaan. Status tak dikenal ditampilkan read-only.
- `dibatalkan` yang sudah ada ditampilkan di riwayat, tetapi fitur ini tidak memberi pencari kerja wewenang membatalkan atau membuka kembali pekerjaan.
- Riwayat Lamaran Saya yang sudah ada memakai `status_pekerjaan = selesai`; penambahan tampilan pembatalan di Pekerjaan Saya tidak mengubah aturan lama tersebut.
- Pengujian otomatis menggunakan SQLite memory, sedangkan database aplikasi memakai MySQL enum. Skema MySQL sudah diverifikasi read-only; operasi tulis MySQL dan visual browser belum diuji agar data utama tidak diubah.
- Tidak ada perubahan pada login/registrasi, pencarian/pengajuan lamaran, pengelolaan lowongan, admin, maupun implementasi monitoring lama. Sidebar bersama hanya mendapat tautan fitur baru.

Referensi API yang diperiksa: [Laravel 13 Query Builder](https://laravel.com/docs/13.x/queries), [Validation](https://laravel.com/docs/13.x/validation), [HTTP Tests](https://laravel.com/docs/13.x/http-tests), dan [PHPUnit 12.5](https://docs.phpunit.de/en/12.5/writing-tests-for-phpunit.html). Pencarian `search-docs` Boost dicoba terlebih dahulu tetapi koneksi HTTP lokal diblokir, sehingga dokumentasi resmi diakses melalui web sebagai fallback.
