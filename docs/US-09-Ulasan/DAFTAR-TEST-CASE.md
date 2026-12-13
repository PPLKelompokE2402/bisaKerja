# Daftar Test Case Automated Testing US-09 (`tests/Feature/UlasanTest.php`)

Seluruh test dijalankan menggunakan PHPUnit pada database SQLite in-memory (`:memory:`) dengan trait `RefreshDatabase`, sehingga terisolasi penuh dari database MySQL lokal `bisaKerja-db2`.

| No | Nama Method Test | Kategori | Kondisi & Ekspektasi |
| :---: | :--- | :--- | :--- |
| 1 | `test_provider_can_open_create_review_form_for_completed_accepted_application` | Create | Penyedia dapat membuka form ulasan untuk lamaran berstatus `diterima` dan `selesai` pada lowongannya (`200 OK`). |
| 2 | `test_provider_can_create_review_for_completed_accepted_worker` | Create | Penyedia berhasil menyimpan ulasan; `id_pemberi_ulasan` & `id_penerima_ulasan` tetap diambil dari server meskipun input dimanipulasi. |
| 3 | `test_store_rejects_empty_rating` | Validasi Create | Rating kosong ditolak dengan error validasi `rating` dan 0 data tersimpan. |
| 4 | `test_store_rejects_rating_below_one` | Validasi Create | Rating `< 1` (`0`) ditolak dengan error validasi `rating`. |
| 5 | `test_store_rejects_rating_above_five` | Validasi Create | Rating `> 5` (`6`) ditolak dengan error validasi `rating`. |
| 6 | `test_store_rejects_empty_or_whitespace_comment` | Validasi Create | Komentar kosong atau hanya spasi ditolak dengan error validasi `komentar`. |
| 7 | `test_store_rejects_comment_shorter_than_minimum_or_too_long` | Validasi Create | Komentar `< 5` karakter atau `> 1000` karakter ditolak dengan error validasi `komentar`. |
| 8 | `test_provider_cannot_review_incomplete_work` | Aturan Bisnis | Pekerjaan dengan `status_pekerjaan` (`belum_mulai`, `berlangsung`, `dibatalkan`) ditolak dengan pesan error. |
| 9 | `test_provider_cannot_review_unaccepted_application` | Aturan Bisnis | Lamaran dengan `status_lamaran` (`menunggu`, `ditolak`) ditolak meskipun `status_pekerjaan = 'selesai'`. |
| 10 | `test_provider_cannot_review_worker_on_another_providers_vacancy` | Otorisasi Create | Penyedia lain mendapat `403 Forbidden` saat mencoba membuka/mengirim ulasan untuk lowongan bukan miliknya. |
| 11 | `test_duplicate_review_for_same_application_is_rejected` | Pencegahan Duplikasi | Pengiriman ulasan kedua untuk `id_lamaran` yang sama oleh penyedia sama ditolak dan jumlah baris tetap 1. |
| 12 | `test_provider_can_view_their_own_reviews_list_and_pending_workers` | Read | Penyedia melihat daftar ulasan miliknya dan pekerja menunggu ulasan, tanpa melihat ulasan milik penyedia lain. |
| 13 | `test_provider_can_view_detail_of_their_own_review` | Read | Penyedia dapat membuka halaman detail ulasan miliknya (`200 OK`). |
| 14 | `test_provider_cannot_view_detail_of_another_providers_review` | Otorisasi Read | Penyedia lain mendapat `403 Forbidden` saat mengakses detail ulasan milik orang lain. |
| 15 | `test_worker_can_view_received_reviews_in_readonly_mode` | Read (Pekerja) | Pekerja melihat ulasan yang diterimanya pada `/ulasan-saya` tanpa tombol edit/hapus. |
| 16 | `test_worker_cannot_view_reviews_belonging_to_other_workers` | Otorisasi Read (Pekerja) | Pekerja A tidak dapat melihat ulasan yang ditujukan kepada Pekerja B. |
| 17 | `test_provider_can_open_edit_form_and_update_their_own_review` | Update | Penyedia pembuat ulasan dapat membuka form edit (terisi data lama) dan memperbarui rating serta komentar. |
| 18 | `test_another_provider_cannot_edit_or_update_review` | Otorisasi Update | Penyedia lain mendapat `403 Forbidden` saat membuka edit maupun mengirim PUT update; data asli tidak berubah. |
| 19 | `test_update_rejects_invalid_rating` | Validasi Update | Rating kosong, `0`, atau `6` ditolak saat update. |
| 20 | `test_update_rejects_invalid_comment` | Validasi Update | Komentar kosong, spasi saja, `< 5` karakter, atau `> 1000` karakter ditolak saat update. |
| 21 | `test_provider_can_delete_their_own_review_without_deleting_related_records` | Delete & Integritas | Penyedia dapat menghapus ulasannya; data `lamaran`, `lowongan`, dan `pengguna` tetap utuh. |
| 22 | `test_another_provider_cannot_delete_review` | Otorisasi Delete | Penyedia lain mendapat `403 Forbidden` saat mencoba menghapus ulasan; record `ulasan` tetap ada. |
| 23 | `test_guest_cannot_access_any_review_routes` | Autentikasi | Pengguna yang belum login diarahkan ke halaman login pada seluruh route ulasan Penyedia & Pekerja. |
| 24 | `test_worker_cannot_access_provider_review_crud_routes` | Role Guard | Pencari kerja mendapat `403 Forbidden` pada seluruh route CRUD ulasan milik Penyedia. |
| 25 | `test_provider_cannot_access_worker_received_reviews_route` | Role Guard | Penyedia mendapat `403 Forbidden` pada route `/ulasan-saya` milik Pekerja. |
