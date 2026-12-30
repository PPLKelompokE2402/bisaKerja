<?php

namespace Database\Seeders;

use App\Models\JobVacancy;
use App\Models\Lamaran;
use App\Models\LaporanAkun;
use App\Models\LaporanPekerja;
use App\Models\TindakLanjutLaporan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class AdminReportTestSeeder extends Seeder
{
    /**
     * Seed idempotent sample report data for local testing and Selenium E2E.
     */
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@bisakerja.local'],
            [
                'nama' => 'Administrator bisaKerja',
                'kata_sandi' => Hash::make('GantiPasswordAdmin123!'),
                'role' => 'admin',
                'status_akun' => 'aktif',
            ]
        );

        $seeker = User::updateOrCreate(
            ['email' => 'pencari.uji@bisakerja.local'],
            [
                'nama' => 'Budi Pencari Uji',
                'kata_sandi' => Hash::make('PasswordUji123!'),
                'role' => 'pencari_kerja',
                'status_akun' => 'aktif',
            ]
        );

        $provider = User::updateOrCreate(
            ['email' => 'penyedia.uji@bisakerja.local'],
            [
                'nama' => 'Toko Maju Uji',
                'nama_usaha' => 'Toko Maju Uji',
                'kata_sandi' => Hash::make('PasswordUji123!'),
                'role' => 'penyedia_pekerjaan',
                'status_akun' => 'aktif',
            ]
        );

        $vacancyPrimary = JobVacancy::updateOrCreate(
            [
                'id_penyedia' => $provider->getKey(),
                'judul' => '[UJI-US16] Helper Gudang Harian',
            ],
            [
                'deskripsi' => 'Lowongan uji untuk verifikasi penindakan laporan pelanggaran oleh Admin.',
                'lokasi' => 'Bandung',
                'upah' => 150000,
                'status_lowongan' => 'aktif',
            ]
        );

        $vacancyReject = JobVacancy::updateOrCreate(
            [
                'id_penyedia' => $provider->getKey(),
                'judul' => '[UJI-US16] Staff Kemasan Akhir Pekan',
            ],
            [
                'deskripsi' => 'Lowongan uji untuk verifikasi laporan yang ditolak (status tetap aktif).',
                'lokasi' => 'Cimahi',
                'upah' => 120000,
                'status_lowongan' => 'aktif',
            ]
        );

        $vacancyWorker = JobVacancy::updateOrCreate(
            [
                'id_penyedia' => $provider->getKey(),
                'judul' => '[UJI-US16] Kurir Pengantaran Lokal',
            ],
            [
                'deskripsi' => 'Lowongan uji untuk verifikasi laporan pekerja beserta bukti lampiran.',
                'lokasi' => 'Bandung',
                'upah' => 175000,
                'status_lowongan' => 'aktif',
            ]
        );

        // Pastikan file bukti PNG 1x1 valid tersedia di disk public
        $proofPath = 'bukti-laporan/bukti-uji-us16.png';
        if (! Storage::disk('public')->exists($proofPath)) {
            $tinyPng = base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
            );
            Storage::disk('public')->put($proofPath, $tinyPng);
        }

        $reportPending = LaporanAkun::updateOrCreate(
            [
                'id_pelapor' => $seeker->getKey(),
                'id_akun_dilaporkan' => $provider->getKey(),
                'id_lowongan' => $vacancyPrimary->getKey(),
                'alasan' => '[UJI-US16] Meminta biaya administrasi awal',
            ],
            [
                'deskripsi' => 'Penyedia meminta transfer Rp50.000 sebelum jadwal wawancara.',
                'bukti' => $proofPath,
                'status_laporan' => 'menunggu',
            ]
        );

        $reportProcessing = LaporanAkun::updateOrCreate(
            [
                'id_pelapor' => $seeker->getKey(),
                'id_akun_dilaporkan' => $provider->getKey(),
                'id_lowongan' => $vacancyPrimary->getKey(),
                'alasan' => '[UJI-US16] Alamat kerja tidak sesuai iklan',
            ],
            [
                'deskripsi' => 'Lokasi yang dikirim lewat pesan berbeda dengan kota yang tertera.',
                'status_laporan' => 'ditinjau',
            ]
        );

        TindakLanjutLaporan::updateOrCreate(
            [
                'id_laporan_akun' => $reportProcessing->getKey(),
                'id_admin' => $admin->getKey(),
                'catatan' => 'Sedang menghubungi kedua pihak untuk klarifikasi lokasi kerja.',
            ],
            [
                'keputusan_tindakan' => 'peringatan',
            ]
        );

        LaporanAkun::updateOrCreate(
            [
                'id_pelapor' => $seeker->getKey(),
                'id_akun_dilaporkan' => $provider->getKey(),
                'id_lowongan' => $vacancyPrimary->getKey(),
                'alasan' => '[UJI-US16] Riwayat laporan selesai terverifikasi',
            ],
            [
                'deskripsi' => 'Laporan sebelumnya sudah ditindaklanjuti dan diarsipkan sebagai selesai.',
                'status_laporan' => 'ditindaklanjuti',
            ]
        );

        LaporanAkun::updateOrCreate(
            [
                'id_pelapor' => $seeker->getKey(),
                'id_akun_dilaporkan' => $provider->getKey(),
                'id_lowongan' => $vacancyReject->getKey(),
                'alasan' => '[UJI-US16] Laporan tanpa indikasi pelanggaran',
            ],
            [
                'deskripsi' => 'Laporan uji untuk memastikan status ditolak menjaga lowongan tetap aktif.',
                'status_laporan' => 'ditolak',
            ]
        );

        LaporanAkun::updateOrCreate(
            [
                'id_pelapor' => $seeker->getKey(),
                'id_akun_dilaporkan' => $provider->getKey(),
                'id_lowongan' => $vacancyReject->getKey(),
                'alasan' => '[UJI-US16] Laporan Spam Uji Hapus',
            ],
            [
                'deskripsi' => 'Data spam khusus pengujian dialog konfirmasi dan penghapusan laporan.',
                'status_laporan' => 'menunggu',
            ]
        );

        $application = Lamaran::updateOrCreate(
            [
                'id_lowongan' => $vacancyWorker->getKey(),
                'id_pencari' => $seeker->getKey(),
            ],
            [
                'pesan_lamaran' => 'Saya siap bekerja sebagai kurir pengantaran lokal.',
                'status_lamaran' => 'diterima',
                'status_pekerjaan' => 'selesai',
            ]
        );

        LaporanPekerja::updateOrCreate(
            [
                'id_lamaran' => $application->getKey(),
                'alasan' => '[UJI-US16] Keterlambatan pengantaran berulang',
            ],
            [
                'deskripsi' => 'Pekerja terlambat lebih dari 2 jam tanpa konfirmasi pada shift pengantaran.',
                'bukti' => $proofPath,
                'status' => 'menunggu',
            ]
        );

        // Pastikan status awal objek uji tetap siap untuk pengujian
        if ($reportPending->status_laporan === 'menunggu' && $vacancyPrimary->status_lowongan !== 'aktif') {
            $vacancyPrimary->update(['status_lowongan' => 'aktif']);
        }
    }
}
