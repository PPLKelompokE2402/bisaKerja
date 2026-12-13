# Riwayat Commit Implementasi US-09 (Branch `Cahya_branch`)

Pengembangan fitur **US-09 — CRUD Ulasan Pekerja** dilakukan pada branch `Cahya_branch` tanpa mengubah pekerjaan anggota kelompok lain dan tanpa melakukan push ke remote repository.

| No | Hash | Pesan Commit | Tujuan Perubahan |
| :---: | :---: | :--- | :--- |
| 1 | `cc69168` | `docs(review): add US-09 overview and feature analysis documentation` | Dokumentasi ringkasan dan analisis bisnis US-09 |
| 2 | `dec3ca9` | `docs(review): add database schema and relationship documentation` | Dokumentasi struktur tabel `ulasan` dan relasi Eloquent |
| 3 | `a2ab40e` | `feat(review): add safe ulasan table migration for MySQL and SQLite` | Migration aman untuk tabel `ulasan` pada SQLite test dan MySQL |
| 4 | `34213b6` | `feat(review): create Ulasan model with table mapping and timestamps` | Model `Ulasan` beserta relasi dan query scope |
| 5 | `50ef918` | `feat(review): add ulasan relationship and completion helpers to Lamaran model` | Relasi `ulasan()` dan helper kelayakan review pada `Lamaran` |
| 6 | `49d42e0` | `feat(review): add given and received review relationships to User model` | Relasi `ulasanDiberikan()` dan `ulasanDiterima()` pada `User` |
| 7 | `8bfcaba` | `feat(review): add UlasanFactory for automated testing` | Factory `UlasanFactory` untuk pembangkitan data pengujian |
| 8 | `c154a25` | `feat(review): add UlasanPolicy for provider and worker authorization` | Policy otorisasi Penyedia dan Pekerja |
| 9 | `c9b3a8b` | `feat(review): add StoreUlasanRequest with rating and comment validation` | Validasi backend untuk pembuatan ulasan baru |
| 10 | `4869c3a` | `feat(review): add UpdateUlasanRequest for editing reviews` | Validasi backend untuk pembaruan ulasan |
| 11 | `af56509` | `feat(review): implement UlasanController index, create, and store actions` | Aksi daftar, form tambah, dan penyimpanan ulasan beserta aturan bisnis |
| 12 | `fb4afa1` | `feat(review): implement UlasanController show, edit, and update actions` | Aksi detail, form edit, dan pembaruan ulasan |
| 13 | `7f9ae14` | `feat(review): implement UlasanController destroy action` | Aksi penghapusan ulasan milik penyedia |
| 14 | `7976f2c` | `feat(review): implement UlasanController received action for workers` | Aksi daftar ulasan diterima *read-only* untuk pencari kerja |
| 15 | `ff07927` | `feat(review): register provider CRUD routes for worker reviews` | Registrasi 7 route CRUD Penyedia (`ulasan.*`) |
| 16 | `81bdbf9` | `feat(review): register read-only received reviews route for job seekers` | Registrasi route pekerja (`seeker.reviews.index`) |
| 17 | `763a3c7` | `feat(review): add reusable star rating display and interactive input partials` | Komponen tampilan dan input rating bintang 1–5 interaktif |
| 18 | `c91a826` | `feat(review): add delete confirmation modal partial` | Komponen modal konfirmasi sebelum menghapus ulasan |
| 19 | `7dc7ee8` | `feat(review): implement provider reviews index view` | Halaman daftar ulasan dan daftar pekerja siap diulas |
| 20 | `10e916d` | `feat(review): implement create review form view with worker summary` | Halaman form tambah ulasan beserta ringkasan tugas |
| 21 | `5d1cf61` | `feat(review): implement review detail view with edit and delete actions` | Halaman detail ulasan lengkap untuk penyedia |
| 22 | `833bbeb` | `feat(review): implement edit review form view` | Halaman edit ulasan dengan data sebelumnya |
| 23 | `8aaabf5` | `feat(review): implement read-only received reviews view for job seekers` | Halaman *read-only* ulasan diterima untuk pekerja |
| 24 | `d7b3114` | `feat(review): add Ulasan Pekerja navigation link to employer sidebar` | Integrasi menu Ulasan Pekerja di sidebar Penyedia |
| 25 | `fdb6262` | `feat(review): add Ulasan Saya navigation link to job seeker sidebar` | Integrasi menu Ulasan Saya di sidebar Pencari Kerja |
| 26 | `e3ef0a1` | `test(review): add comprehensive US-09 CRUD, validation, and authorization tests` | 25 automated test case lengkap pada `UlasanTest.php` |
| 27 | `1ebb93a` | `fix(review): resolve closure attribute checks in UlasanFactory` | Perbaikan pengecekan closure pada `UlasanFactory` |
| 28 | `99de131` | `style(review): apply Laravel Pint formatting to US-09 PHP files` | Penyesuaian gaya penulisan kode PHP dengan Laravel Pint |
| 29 | `3b5fa47` | `style(review): normalize trailing newline on review Blade partials` | Penyelarasan akhir baris pada file partial Blade ulasan |
| 30 | `07417e0` | `docs(review): add technical implementation guide for US-09` | Dokumentasi teknis komponen backend dan frontend |
| 31 | `022880c` | `docs(review): document automated test cases for US-09` | Dokumentasi 25 skenario automated test case US-09 |
| 32 | `f257a7a` | `style(review): normalize trailing newline on US-09 markdown docs` | Penyelarasan akhir baris pada dokumentasi markdown |
| 33 | *(HEAD)* | `docs(review): add commit history documentation for US-09` | Dokumentasi riwayat commit US-09 pada branch `Cahya_branch` |
