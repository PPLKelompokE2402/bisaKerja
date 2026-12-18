# Dokumentasi Fitur US-09 — CRUD Ulasan Pekerja (BisaKerja)

## Ringkasan User Story

> **US-09:** Sebagai Penyedia, saya ingin memberikan ulasan pada pekerja yang telah menyelesaikan tugasnya.

Fitur ini memungkinkan pengguna dengan peran **Penyedia Pekerjaan** (`penyedia_pekerjaan`) untuk membuat, melihat, mengubah, dan menghapus ulasan beserta rating bintang (1–5) dan komentar kepada **Pencari Kerja** (`pencari_kerja`) yang telah menyelesaikan tugas pada lowongan miliknya. Selain itu, pekerja juga dapat melihat seluruh ulasan yang ditujukan kepadanya secara *read-only*.

---

## Struktur Dokumentasi

1. [ANALISIS-FITUR.md](ANALISIS-FITUR.md) — Analisis arsitektur project, aturan bisnis, dan keamanan US-09.
2. [DATABASE-DAN-RELASI.md](DATABASE-DAN-RELASI.md) — Struktur tabel `ulasan`, foreign key, unique constraint, dan relasi Eloquent.
3. [IMPLEMENTASI.md](IMPLEMENTASI.md) — Penjelasan teknis backend, route, otorisasi, dan frontend.
4. [DAFTAR-TEST-CASE.md](DAFTAR-TEST-CASE.md) — Daftar lengkap skenario automated testing beserta hasil eksekusinya.
5. [RIWAYAT-COMMIT.md](RIWAYAT-COMMIT.md) — Catatan progres implementasi dan daftar commit pada branch `Cahya_branch`.

---

## Ringkasan Kemampuan Fitur

| Operasi | Aktor | Deskripsi |
| :--- | :--- | :--- |
| **Create** | Penyedia Pekerjaan | Memberikan rating (1–5 bintang) dan komentar untuk pekerja dengan `status_lamaran = 'diterima'` dan `status_pekerjaan = 'selesai'`. |
| **Read** | Penyedia Pekerjaan | Melihat daftar ulasan yang pernah dibuat, daftar pekerja selesai yang belum diulas, serta detail setiap ulasan. |
| **Read (Pekerja)** | Pencari Kerja | Melihat rata-rata rating dan daftar ulasan yang diterimanya (*read-only*, tanpa akses ubah/hapus). |
| **Update** | Penyedia Pekerjaan | Mengubah rating dan komentar pada ulasan yang dibuat oleh dirinya sendiri. |
| **Delete** | Penyedia Pekerjaan | Menghapus ulasan miliknya dengan dialog konfirmasi tanpa memengaruhi data lamaran, lowongan, maupun pengguna. |

