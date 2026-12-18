# Struktur Database dan Relasi (Penerimaan & Penolakan Pelamar)

## 1. Status Struktur Database
Fitur ini menggunakan skema tabel **`lamaran`** dan **`lowongan`** yang sudah tersedia pada database MySQL `bisaKerja-db2` maupun migrasi SQLite `2026_11_14_091113_create_missing_vacancy_monitoring_tables.php`, sehingga **tidak diperlukan migration baru maupun perubahan tabel**.

### Kolom Relevan pada Tabel `lamaran`
| Kolom | Tipe Data (MySQL) | Keterangan |
| :--- | :--- | :--- |
| `id_lamaran` | `bigint unsigned` (PK) | Identitas unik lamaran |
| `id_lowongan` | `bigint unsigned` (FK) | Merujuk ke `lowongan.id_lowongan` (untuk verifikasi kepemilikan Penyedia `id_penyedia`) |
| `id_pencari` | `bigint unsigned` (FK) | Merujuk ke `pengguna.id_pengguna` (pelamar) |
| `status_lamaran` | `enum('menunggu','diterima','ditolak','ditarik')` | Status keputusan lamaran (default: `menunggu`) |
| `status_pekerjaan` | `enum('belum_mulai','berlangsung','selesai','dibatalkan')` | Tetap dipertahankan (`belum_mulai`) saat lamaran diterima |
| `diperbarui_pada` | `timestamp` | Diperbarui otomatis saat keputusan disimpan |

---

## 2. Relasi Model yang Digunakan
- `Lamaran::lowongan()` (`belongsTo App\Models\JobVacancy`, FK `id_lowongan`) — digunakan oleh `LamaranPolicy` untuk memverifikasi `id_penyedia`.
- `Lamaran::pencari()` (`belongsTo App\Models\User`, FK `id_pencari`) — digunakan untuk menampilkan identitas lengkap pelamar pada halaman detail.
- `JobVacancy::employer()` (`belongsTo App\Models\User`, FK `id_penyedia`).

---

## 3. Keterkaitan dengan Fitur Ulasan (US-09)
Fitur Ulasan US-09 mensyaratkan `status_lamaran === 'diterima'` dan `status_pekerjaan === 'selesai'`. Dengan fitur penerimaan pelamar ini, Penyedia dapat mengubah `status_lamaran` dari `menunggu` menjadi `diterima` secara resmi di aplikasi, sementara `status_pekerjaan` tetap dikelola sesuai alur pekerjaan tanpa mengubah kode US-09 sedikit pun.

