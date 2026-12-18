# Struktur Database dan Relasi US-11

## 1. Status Database
Fitur ini memanfaatkan kolom yang sudah ada pada tabel **`lamaran`** di MySQL `bisaKerja-db2` serta migrasi SQLite `2026_11_14_091113_create_missing_vacancy_monitoring_tables.php`, sehingga **tidak ada migration baru maupun perubahan skema database**.

### Kolom Tabel `lamaran` yang Digunakan
| Kolom | Tipe Data | Keterangan |
| :--- | :--- | :--- |
| `status_lamaran` | `enum('menunggu','diterima','ditolak','ditarik')` | Harus bernilai `'diterima'` dan **tidak diubah** saat status pekerjaan diperbarui |
| `status_pekerjaan` | `enum('belum_mulai','berlangsung','selesai','dibatalkan')` | Diperbarui dari `'belum_mulai'` → `'berlangsung'` → `'selesai'` |
| `tanggal_mulai` | `datetime` | Diisi otomatis saat pekerjaan dimulai (`status_pekerjaan = 'berlangsung'`) |
| `tanggal_selesai` | `datetime` | Diisi otomatis saat pekerjaan ditandai selesai (`status_pekerjaan = 'selesai'`) |
| `catatan_penyelesaian` | `text` | Opsional (jika disertakan saat menyelesaikan pekerjaan) |

---

## 2. Integrasi Relasi dengan US-09 (Tanpa Perubahan Kode US-09)
- `Lamaran::lowongan()` digunakan untuk verifikasi pemilik lowongan (`id_penyedia`).
- Setelah `status_pekerjaan` menjadi `'selesai'` dan `status_lamaran` tetap `'diterima'`, query `Lamaran::scopeEligibleForReviewByProvider()` dan `Lamaran::isEligibleForReview()` pada fitur US-09 langsung mengenali lamaran tersebut sebagai tugas yang siap diulas.

