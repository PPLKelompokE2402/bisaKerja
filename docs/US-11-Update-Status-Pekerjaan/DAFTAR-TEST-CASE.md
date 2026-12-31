# Daftar Test Case US-11 (`tests/Feature/WorkStatusTest.php`)

Seluruh pengujian dijalankan menggunakan PHPUnit pada SQLite `:memory:` (`RefreshDatabase`).

| No | Nama Method Test | Skenario yang Diuji | Hasil |
| :---: | :--- | :--- | :---: |
| 1 | `test_provider_can_open_accepted_applicant_detail_and_see_work_status` | Penyedia melihat status pekerjaan (`Belum Mulai`, `Berlangsung`, `Selesai`) dan tombol aksi yang sesuai pada detail pelamar | PASS |
| 2 | `test_provider_can_start_accepted_belum_mulai_work_and_then_complete_it` | Penyedia mengubah status dari `belum_mulai` → `berlangsung` → `selesai`, `tanggal_mulai` & `tanggal_selesai` terisi, `status_lamaran` tetap `diterima` | PASS |
| 3 | `test_provider_can_complete_ongoing_work_via_json_and_preserve_accepted_status` | Endpoint JSON menyelesaikan pekerjaan `berlangsung` → `selesai` dan mempertahankan `status_lamaran = 'diterima'` | PASS |
| 4 | `test_completed_work_cannot_be_reprocessed` | Pekerjaan berstatus `selesai` ditolak (`422`/flash error) saat mencoba diselesaikan atau dimulai kembali | PASS |
| 5 | `test_belum_mulai_work_cannot_jump_directly_to_selesai` | Pekerjaan `belum_mulai` tidak dapat langsung melompat ke `selesai` sebelum `berlangsung` | PASS |
| 6 | `test_pending_and_rejected_applications_cannot_be_started_or_completed` | Lamaran berstatus `menunggu` dan `ditolak` ditolak saat mencoba memulai atau menyelesaikan pekerjaan | PASS |
| 7 | `test_cancelled_work_cannot_be_marked_as_completed` | Pekerjaan berstatus `dibatalkan` tidak dapat ditandai selesai | PASS |
| 8 | `test_job_seeker_cannot_access_work_status_endpoints` | Pencari kerja mendapat `403 Forbidden` pada endpoint perubahan status pekerjaan | PASS |
| 9 | `test_another_provider_cannot_update_work_status_for_foreign_vacancy` | Penyedia lain mendapat `403 Forbidden` saat mencoba mengubah status pekerjaan bukan miliknya | PASS |
| 10 | `test_guest_cannot_update_work_status` | Pengguna yang belum login diarahkan ke halaman login tanpa perubahan database | PASS |
| 11 | `test_completed_work_via_us11_unlocks_us09_review_submission` | Pekerjaan yang diselesaikan lewat US-11 langsung memenuhi syarat dan berhasil diulas melalui fitur US-09 tanpa mengubah US-09 | PASS |

