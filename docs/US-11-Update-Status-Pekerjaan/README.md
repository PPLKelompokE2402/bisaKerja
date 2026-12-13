# Dokumentasi Fitur US-11 — Update Status Pekerjaan Menjadi Selesai

## Ringkasan Fitur

Fitur ini memungkinkan **Penyedia Pekerjaan** (`penyedia_pekerjaan`) memperbarui progres tugas pekerja yang lamarannya telah berstatus `diterima`, mulai dari `belum_mulai` → `berlangsung` → `selesai`.

Dengan tercapainya status `status_lamaran = 'diterima'` dan `status_pekerjaan = 'selesai'`, lamaran secara otomatis memenuhi persyaratan fitur **US-09 (Ulasan Pekerja)** tanpa mengubah satu baris pun kode fitur US-09.

---

## Daftar Dokumen

1. [ANALISIS-FITUR.md](ANALISIS-FITUR.md) — Analisis kondisi project, aturan state-machine `status_pekerjaan`, dan integrasi dengan US-09.
2. [DATABASE-DAN-RELASI.md](DATABASE-DAN-RELASI.md) — Struktur kolom `status_pekerjaan`, `tanggal_mulai`, `tanggal_selesai`, serta relasi model.
3. [IMPLEMENTASI.md](IMPLEMENTASI.md) — Penjelasan teknis controller, policy, route, tampilan detail pelamar, dan modal Pelamar Saya.
4. [DAFTAR-TEST-CASE.md](DAFTAR-TEST-CASE.md) — Daftar skenario automated testing pada `tests/Feature/WorkStatusTest.php` beserta hasil aktualnya.

