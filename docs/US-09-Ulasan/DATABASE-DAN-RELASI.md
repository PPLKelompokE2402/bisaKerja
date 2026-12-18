# Struktur Database dan Relasi Fitur US-09 (Ulasan Pekerja)

## 1. Struktur Tabel `ulasan`

Tabel `ulasan` pada database `bisaKerja-db2` memiliki skema sebagai berikut:

| Kolom | Tipe Data | Null | Default | Keterangan |
| :--- | :--- | :---: | :--- | :--- |
| `id_ulasan` | `bigint unsigned` | Tidak | Auto Increment | Primary Key |
| `id_lamaran` | `bigint unsigned` | Tidak | - | Foreign Key ke `lamaran.id_lamaran` |
| `id_pemberi_ulasan` | `bigint unsigned` | Tidak | - | Foreign Key ke `pengguna.id_pengguna` (Penyedia) |
| `id_penerima_ulasan` | `bigint unsigned` | Tidak | - | Foreign Key ke `pengguna.id_pengguna` (Pekerja) |
| `rating` | `tinyint unsigned` | Tidak | - | Penilaian bintang 1 sampai 5 |
| `komentar` | `text` | Ya | `NULL` | Komentar/ulasan teks dari Penyedia (wajib pada form US-09) |
| `tanggal_ulasan` | `timestamp` | Ya | `CURRENT_TIMESTAMP` | Waktu pembuatan ulasan |

### Constraint & Indeks
- **Primary Key:** `id_ulasan`
- **Unique Constraint:** `uq_ulasan_lamaran_pemberi` (`id_lamaran`, `id_pemberi_ulasan`) — menjamin satu lamaran hanya menerima satu ulasan dari penyedia yang sama.
- **Foreign Keys:**
  - `fk_ulasan_lamaran` (`id_lamaran` → `lamaran.id_lamaran`, `ON DELETE RESTRICT`, `ON UPDATE CASCADE`)
  - `fk_ulasan_pemberi` (`id_pemberi_ulasan` → `pengguna.id_pengguna`, `ON DELETE RESTRICT`, `ON UPDATE CASCADE`)
  - `fk_ulasan_penerima` (`id_penerima_ulasan` → `pengguna.id_pengguna`, `ON DELETE RESTRICT`, `ON UPDATE CASCADE`)

### Catatan Timestamp
Tabel `ulasan` tidak menggunakan kolom `created_at` dan `updated_at` standar Laravel maupun kolom `diperbarui_pada`. Model `App\Models\Ulasan` mengonfigurasi:
- `public const CREATED_AT = 'tanggal_ulasan';`
- `public const UPDATED_AT = null;`

---

## 2. Diagram Relasi Eloquent

```text
pengguna (User: penyedia_pekerjaan)
  ├── hasMany JobVacancy (lowongan.id_penyedia)
  └── hasMany Ulasan via ulasanDiberikan() (ulasan.id_pemberi_ulasan)

pengguna (User: pencari_kerja)
  ├── hasMany Lamaran via lamaranSaya() (lamaran.id_pencari)
  └── hasMany Ulasan via ulasanDiterima() (ulasan.id_penerima_ulasan)

lowongan (JobVacancy)
  ├── belongsTo User via employer() (id_penyedia)
  └── hasMany Lamaran via lamaran() (id_lowongan)

lamaran (Lamaran)
  ├── belongsTo JobVacancy via lowongan() (id_lowongan)
  ├── belongsTo User via pencari() (id_pencari)
  └── hasOne Ulasan via ulasan() (id_lamaran)

ulasan (Ulasan)
  ├── belongsTo Lamaran via lamaran() (id_lamaran)
  ├── belongsTo User via pemberiUlasan() (id_pemberi_ulasan)
  └── belongsTo User via penerimaUlasan() (id_penerima_ulasan)
```

---

## 3. Kompatibilitas Migration (MySQL & SQLite Test)

Migration `2026_12_07_000001_create_ulasan_table.php` memeriksa keberadaan tabel `ulasan` serta kolom-kolom utamanya (`Schema::hasTable` dan `Schema::hasColumn`) agar:
1. Tidak menimpa atau merusak tabel `ulasan` yang sudah tersedia pada MySQL `bisaKerja-db2`.
2. Tetap membentuk skema `ulasan` secara identik pada SQLite `:memory:` saat menjalankan automated testing PHPUnit.

