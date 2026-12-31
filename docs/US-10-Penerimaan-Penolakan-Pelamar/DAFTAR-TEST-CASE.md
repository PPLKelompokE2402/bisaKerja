# Daftar Test Case Penerimaan & Penolakan Pelamar (`tests/Feature/ProviderApplicantDecisionTest.php`)

Seluruh test dijalankan menggunakan PHPUnit pada database SQLite in-memory (`:memory:`) dengan trait `RefreshDatabase`.

| No | Nama Test Method | Skenario yang Diuji | Hasil |
| :---: | :--- | :--- | :---: |
| 1 | `test_provider_can_open_pelamar_saya_page` | Penyedia berhasil membuka halaman Pelamar Saya dan komponen tombol keputusan tersedia | PASS |
| 2 | `test_provider_can_open_applicant_detail_page_and_api_detail` | Penyedia dapat membuka halaman detail pelamar `/lamaran/{id}` maupun endpoint detail API | PASS |
| 3 | `test_pending_application_displays_accept_and_reject_buttons_while_processed_hides_them` | Status `menunggu` menampilkan tombol Terima & Tolak, sedangkan `diterima` / `ditolak` menyembunyikannya | PASS |
| 4 | `test_provider_can_accept_pending_applicant_and_persist_diterima_without_completing_work` | Penyedia berhasil menerima pelamar; `status_lamaran = 'diterima'` tersimpan di DB dan `status_pekerjaan` tetap `'belum_mulai'` | PASS |
| 5 | `test_provider_can_reject_pending_applicant_and_persist_ditolak` | Penyedia berhasil menolak pelamar; `status_lamaran = 'ditolak'` tersimpan di DB | PASS |
| 6 | `test_summary_counts_update_accurately_after_accept_and_reject` | Ringkasan `menunggu` berkurang sementara `diterima` dan `ditolak` bertambah di API Pelamar Saya | PASS |
| 7 | `test_already_accepted_or_rejected_applications_cannot_be_reprocessed` | Lamaran yang sudah diterima atau ditolak ditolak saat mencoba diterima/ditolak ulang | PASS |
| 8 | `test_job_seeker_cannot_access_provider_decision_routes` | Pencari kerja mendapat `403 Forbidden` dan tidak dapat memproses lamaran | PASS |
| 9 | `test_provider_cannot_view_or_decide_another_providers_application` | Penyedia lain mendapat `403 Forbidden` saat mencoba melihat atau mengubah lamaran milik penyedia lain | PASS |
| 10 | `test_guest_cannot_access_or_execute_decision_actions` | Pengguna belum login diarahkan ke halaman login dan data tidak berubah | PASS |
| 11 | `test_search_and_status_filter_continue_working_after_decisions` | Pencarian nama pelamar dan filter status `diterima` / `ditolak` tetap berfungsi | PASS |
| 12 | `test_us09_review_feature_remains_unaffected_and_integrates_with_accepted_completed_work` | Fitur Ulasan US-09 tetap berjalan normal dan menolak lamaran yang baru diterima sebelum `status_pekerjaan = 'selesai'` | PASS |

