# Analisis Fitur US-11 — Update Status Pekerjaan Menjadi Selesai

## 1. Latar Belakang & Kebutuhan Bisnis
- Fitur Ulasan (**US-09**) mewajibkan dua syarat pada tabel `lamaran` sebelum Penyedia dapat memberikan ulasan kepada pekerja:
  1. `status_lamaran = 'diterima'`
  2. `status_pekerjaan = 'selesai'`
- Fitur penerimaan/penolakan pelamar sebelumnya sudah mampu mengubah `status_lamaran` menjadi `'diterima'`, namun `status_pekerjaan` tetap berada pada `'belum_mulai'`.
- Contoh nyata pada database lokal `bisaKerja-db2`: lamaran *Cahya Awalia Saharani* pada lowongan *jastip baju bangkok* (`id_lamaran = 6`) sudah berstatus `diterima` dan `belum_mulai`, sehingga membutuhkan transisi status pekerjaan hingga `selesai`.

---

## 2. Alur Transisi Status Pekerjaan (`status_pekerjaan`)
1. **`belum_mulai`** (`status_lamaran = 'diterima'`):
   - Penyedia dapat menekan tombol **Mulai Pekerjaan** (dengan dialog konfirmasi) untuk mengubah status menjadi `berlangsung` dan mencatat `tanggal_mulai`.
   - Tidak diperbolehkan langsung melompat dari `belum_mulai` ke `selesai`.
2. **`berlangsung`** (`status_lamaran = 'diterima'`):
   - Penyedia melihat tombol **Tandai Pekerjaan Selesai** (dengan dialog konfirmasi) untuk mengubah status menjadi `selesai` dan mencatat `tanggal_selesai`.
3. **`selesai`**:
   - Badge hijau **Selesai** ditampilkan, tombol penyelesaian disembunyikan, dan tidak dapat diproses ulang.
   - `status_lamaran` tetap terjaga sebagai `'diterima'`.
   - Lamaran memenuhi syarat untuk diberi ulasan melalui **US-09**.
4. **`dibatalkan`** atau `status_lamaran` bukan `'diterima'` (`menunggu` / `ditolak`):
   - Tindakan mulai maupun selesai ditolak di backend (`422` JSON / flash error) dan tombol disembunyikan di UI.

