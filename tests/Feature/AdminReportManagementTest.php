<?php

namespace Tests\Feature;

use App\Models\JobVacancy;
use App\Models\Lamaran;
use App\Models\LaporanAkun;
use App\Models\LaporanPekerja;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class AdminReportManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $connection = DB::connection();
        if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:') {
            throw new RuntimeException('AdminReportManagementTest hanya boleh menggunakan SQLite in-memory.');
        }

        foreach (['tindak_lanjut_laporan', 'laporan_pekerjas', 'laporan_akun', 'lamaran', 'lowongan', 'pengguna'] as $table) {
            Schema::dropIfExists($table);
        }

        $this->createTestSchema();
    }

    public function test_admin_can_view_filter_and_paginate_reports(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $reporter = User::factory()->create(['nama' => 'Pelapor Uji']);
        $provider = User::factory()->employer()->create(['nama' => 'Penyedia Uji']);
        $vacancy = $this->createVacancy($provider);

        for ($number = 1; $number <= 11; $number++) {
            $this->createReport($reporter, $provider, $vacancy, [
                'alasan' => "Bukti laporan {$number}",
                'status_laporan' => $number <= 2 ? 'ditolak' : 'menunggu',
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('Pelapor Uji')
            ->assertSee('Penyedia Uji')
            ->assertSee('Lowongan Uji Admin')
            ->assertSee('Bukti laporan')
            ->assertSee('Menunggu')
            ->assertSee('Diproses')
            ->assertSee('Selesai')
            ->assertSee('Halaman 1 dari 2')
            ->assertSee('Berikutnya')
            ->assertSee(route('admin.reports.index'));

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['akun_page' => 2]))
            ->assertOk()
            ->assertSee('Halaman 2 dari 2')
            ->assertSee('Bukti laporan 1')
            ->assertDontSee('Bukti laporan 11');

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['status' => 'ditolak']))
            ->assertOk()
            ->assertSee('2 laporan tersimpan')
            ->assertSee('Bukti laporan 1')
            ->assertDontSee('Bukti laporan 3');
    }

    public function test_admin_can_view_report_detail_and_related_identities(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $reporter = User::factory()->create(['nama' => 'Siti Pelapor', 'email' => 'siti@example.test']);
        $provider = User::factory()->employer()->create(['nama' => 'PT Penyedia', 'email' => 'provider@example.test']);
        $vacancy = $this->createVacancy($provider);
        $report = $this->createReport($reporter, $provider, $vacancy, [
            'alasan' => 'Diminta membayar biaya pendaftaran',
            'deskripsi' => 'Penyedia meminta transfer sebelum wawancara.',
            'bukti' => 'bukti-laporan/contoh.png',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reports.show', $report))
            ->assertOk()
            ->assertSee('Siti Pelapor')
            ->assertSee('siti@example.test')
            ->assertSee('PT Penyedia')
            ->assertSee('provider@example.test')
            ->assertSee('Lowongan Uji Admin')
            ->assertSee('Bandung')
            ->assertSee('Diminta membayar biaya pendaftaran')
            ->assertSee('Penyedia meminta transfer sebelum wawancara.')
            ->assertSee('bukti-laporan/contoh.png')
            ->assertSee('Menunggu')
            ->assertSee('Simpan Status');
    }

    public function test_admin_can_change_report_to_each_supported_review_status_without_deleting_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $reporter = User::factory()->create();
        $provider = User::factory()->employer()->create();
        $vacancy = $this->createVacancy($provider);
        $report = $this->createReport($reporter, $provider, $vacancy, [
            'alasan' => 'Alasan tetap tersimpan',
            'deskripsi' => 'Deskripsi tetap tersimpan',
        ]);

        foreach (['ditinjau', 'ditindaklanjuti', 'ditolak'] as $status) {
            $this->actingAs($admin)
                ->from(route('admin.reports.show', $report))
                ->patch(route('admin.reports.status.update', $report), ['status_laporan' => $status])
                ->assertRedirectToRoute('admin.reports.show', $report->getKey())
                ->assertSessionHas('success', 'Status laporan berhasil diperbarui.');

            $this->assertDatabaseHas('laporan_akun', [
                'id_laporan' => $report->getKey(),
                'id_pelapor' => $reporter->getKey(),
                'id_akun_dilaporkan' => $provider->getKey(),
                'id_lowongan' => $vacancy->getKey(),
                'alasan' => 'Alasan tetap tersimpan',
                'deskripsi' => 'Deskripsi tetap tersimpan',
                'status_laporan' => $status,
            ]);
            $this->assertDatabaseCount('laporan_akun', 1);
        }
    }

    public function test_admin_can_apply_sanctions_on_account_report_and_keep_active_when_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $reporter = User::factory()->create(['status_akun' => 'aktif']);
        $provider = User::factory()->employer()->create(['status_akun' => 'aktif']);
        $vacancyToClose = $this->createVacancy($provider);
        $vacancyKeepOpen = $this->createVacancy($provider);

        $reportClose = $this->createReport($reporter, $provider, $vacancyToClose);
        $reportReject = $this->createReport($reporter, $provider, $vacancyKeepOpen);

        $this->actingAs($admin)
            ->patch(route('admin.reports.status.update', $reportClose), [
                'status_laporan' => 'ditindaklanjuti',
                'tindakan_sanksi' => 'nonaktifkan_lowongan',
            ])
            ->assertRedirectToRoute('admin.reports.show', $reportClose->getKey())
            ->assertSessionHas('success');

        $this->assertDatabaseHas('lowongan', [
            'id_lowongan' => $vacancyToClose->getKey(),
            'status_lowongan' => 'ditutup',
        ]);
        $this->assertDatabaseHas('tindak_lanjut_laporan', [
            'id_laporan_akun' => $reportClose->getKey(),
            'id_admin' => $admin->getKey(),
            'keputusan_tindakan' => 'nonaktifkan_lowongan',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.reports.status.update', $reportReject), [
                'status_laporan' => 'ditolak',
                'tindakan_sanksi' => 'tangguhkan_akun',
            ])
            ->assertRedirectToRoute('admin.reports.show', $reportReject->getKey());

        $this->assertDatabaseHas('pengguna', [
            'id_pengguna' => $provider->getKey(),
            'status_akun' => 'aktif',
        ]);
        $this->assertDatabaseHas('lowongan', [
            'id_lowongan' => $vacancyKeepOpen->getKey(),
            'status_lowongan' => 'aktif',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.reports.status.update', $reportClose), [
                'status_laporan' => 'ditindaklanjuti',
                'tindakan_sanksi' => 'tangguhkan_akun',
            ])
            ->assertRedirectToRoute('admin.reports.show', $reportClose->getKey());

        $this->assertDatabaseHas('pengguna', [
            'id_pengguna' => $provider->getKey(),
            'status_akun' => 'ditangguhkan',
        ]);
    }

    public function test_admin_can_store_follow_up_note_and_empty_note_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'nama' => 'Admin Pemeriksa']);
        $reporter = User::factory()->create();
        $provider = User::factory()->employer()->create();
        $vacancy = $this->createVacancy($provider);
        $report = $this->createReport($reporter, $provider, $vacancy);

        $this->actingAs($admin)
            ->from(route('admin.reports.show', $report))
            ->post(route('admin.reports.notes.store', $report), [
                'catatan' => '',
            ])
            ->assertRedirectToRoute('admin.reports.show', $report->getKey())
            ->assertSessionHasErrors('catatan');

        $this->assertDatabaseCount('tindak_lanjut_laporan', 0);

        $this->actingAs($admin)
            ->post(route('admin.reports.notes.store', $report), [
                'catatan' => 'Sudah meminta klarifikasi penyedia melalui email resmi.',
                'keputusan_tindakan' => 'peringatan',
            ])
            ->assertRedirectToRoute('admin.reports.show', $report->getKey())
            ->assertSessionHas('success', 'Catatan tindak lanjut berhasil ditambahkan.');

        $this->assertDatabaseHas('tindak_lanjut_laporan', [
            'id_laporan_akun' => $report->getKey(),
            'id_admin' => $admin->getKey(),
            'catatan' => 'Sudah meminta klarifikasi penyedia melalui email resmi.',
            'keputusan_tindakan' => 'peringatan',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reports.show', $report))
            ->assertOk()
            ->assertSee('Sudah meminta klarifikasi penyedia melalui email resmi.')
            ->assertSee('Admin Pemeriksa');
    }

    public function test_admin_can_manage_worker_report_lifecycle_and_delete_reports(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $worker = User::factory()->create(['nama' => 'Pekerja Dilaporkan', 'status_akun' => 'aktif']);
        $provider = User::factory()->employer()->create(['nama' => 'Penyedia Pelapor', 'status_akun' => 'aktif']);
        $vacancy = $this->createVacancy($provider);
        $application = Lamaran::query()->create([
            'id_lowongan' => $vacancy->getKey(),
            'id_pencari' => $worker->getKey(),
            'status_lamaran' => 'diterima',
            'status_pekerjaan' => 'selesai',
        ]);
        $workerReport = LaporanPekerja::query()->create([
            'id_lamaran' => $application->getKey(),
            'alasan' => 'Tidak hadir saat shift akhir',
            'deskripsi' => 'Pekerja tidak datang tanpa pemberitahuan sebelumnya.',
            'bukti' => 'bukti-laporan/bukti-pekerja.png',
            'status' => 'menunggu',
        ]);
        $accountReport = $this->createReport($worker, $provider, $vacancy);

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['tab' => 'pekerja', 'worker_status' => 'menunggu']))
            ->assertOk()
            ->assertSee('Penyedia Pelapor')
            ->assertSee('Pekerja Dilaporkan')
            ->assertSee('Tidak hadir saat shift akhir');

        $this->actingAs($admin)
            ->get(route('admin.reports.worker.show', $workerReport))
            ->assertOk()
            ->assertSee('bukti-laporan/bukti-pekerja.png')
            ->assertSee('Pekerja Dilaporkan');

        $this->actingAs($admin)
            ->post(route('admin.reports.worker.notes.store', $workerReport), [
                'catatan' => 'Bukti absensi sudah diverifikasi bersama penyedia.',
                'keputusan_tindakan' => 'peringatan',
            ])
            ->assertRedirectToRoute('admin.reports.worker.show', $workerReport->getKey());

        $this->actingAs($admin)
            ->patch(route('admin.reports.worker.status.update', $workerReport), [
                'status' => 'ditindaklanjuti',
                'tindakan_sanksi' => 'tangguhkan_akun',
            ])
            ->assertRedirectToRoute('admin.reports.worker.show', $workerReport->getKey());

        $this->assertDatabaseHas('pengguna', [
            'id_pengguna' => $worker->getKey(),
            'status_akun' => 'ditangguhkan',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.reports.worker.destroy', $workerReport))
            ->assertRedirectToRoute('admin.reports.index', ['tab' => 'pekerja'])
            ->assertSessionHas('success', 'Laporan pekerja berhasil dihapus.');

        $this->assertDatabaseMissing('laporan_pekerjas', ['id' => $workerReport->getKey()]);

        $this->actingAs($admin)
            ->delete(route('admin.reports.destroy', $accountReport))
            ->assertRedirectToRoute('admin.reports.index', ['tab' => 'akun'])
            ->assertSessionHas('success', 'Laporan akun berhasil dihapus.');

        $this->assertDatabaseMissing('laporan_akun', ['id_laporan' => $accountReport->getKey()]);
    }

    public function test_invalid_status_and_invalid_report_id_are_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $reporter = User::factory()->create();
        $provider = User::factory()->employer()->create();
        $vacancy = $this->createVacancy($provider);
        $report = $this->createReport($reporter, $provider, $vacancy);

        $this->actingAs($admin)
            ->from(route('admin.reports.show', $report))
            ->patch(route('admin.reports.status.update', $report), ['status_laporan' => 'dihapus'])
            ->assertRedirectToRoute('admin.reports.show', $report->getKey())
            ->assertSessionHasErrors('status_laporan');

        $this->assertDatabaseHas('laporan_akun', [
            'id_laporan' => $report->getKey(),
            'status_laporan' => 'menunggu',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reports.show', 9999))
            ->assertNotFound();
    }

    public function test_only_admin_can_access_report_management_routes(): void
    {
        $reporter = User::factory()->create();
        $provider = User::factory()->employer()->create();
        $vacancy = $this->createVacancy($provider);
        $report = $this->createReport($reporter, $provider, $vacancy);

        $this->get(route('admin.reports.index'))
            ->assertRedirectToRoute('login');

        foreach (['pencari_kerja', 'penyedia_pekerjaan'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('admin.reports.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('admin.reports.show', $report))
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('admin.reports.notes.store', $report), ['catatan' => 'Catatan ilegal'])
                ->assertForbidden();

            $this->actingAs($user)
                ->patch(route('admin.reports.status.update', $report), ['status_laporan' => 'ditolak'])
                ->assertForbidden();

            $this->actingAs($user)
                ->delete(route('admin.reports.destroy', $report))
                ->assertForbidden();
        }

        $this->assertDatabaseHas('laporan_akun', [
            'id_laporan' => $report->getKey(),
            'status_laporan' => 'menunggu',
        ]);
    }

    private function createReport(User $reporter, User $provider, JobVacancy $vacancy, array $attributes = []): LaporanAkun
    {
        return LaporanAkun::factory()
            ->forVacancy($vacancy, $reporter)
            ->create(array_merge([
                'id_akun_dilaporkan' => $provider->getKey(),
            ], $attributes));
    }

    private function createVacancy(User $provider): JobVacancy
    {
        return $provider->jobVacancies()->create([
            'judul' => 'Lowongan Uji Admin',
            'deskripsi' => 'Deskripsi lowongan untuk pengujian Admin.',
            'lokasi' => 'Bandung',
            'upah' => 100000,
            'status_lowongan' => 'aktif',
        ]);
    }

    private function createTestSchema(): void
    {
        Schema::create('pengguna', function (Blueprint $table): void {
            $table->id('id_pengguna');
            $table->string('nama', 100)->nullable();
            $table->string('email', 150)->unique();
            $table->string('kata_sandi');
            $table->string('role')->default('pencari_kerja');
            $table->string('status_akun')->default('aktif');
            $table->rememberToken();
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();
        });

        Schema::create('lowongan', function (Blueprint $table): void {
            $table->id('id_lowongan');
            $table->foreignId('id_penyedia')
                ->constrained('pengguna', 'id_pengguna')
                ->restrictOnDelete();
            $table->string('judul', 150);
            $table->text('deskripsi');
            $table->string('lokasi');
            $table->decimal('upah', 15, 2)->default(0);
            $table->string('status_lowongan')->default('aktif');
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();
        });

        Schema::create('lamaran', function (Blueprint $table): void {
            $table->id('id_lamaran');
            $table->foreignId('id_lowongan')
                ->constrained('lowongan', 'id_lowongan')
                ->restrictOnDelete();
            $table->foreignId('id_pencari')
                ->constrained('pengguna', 'id_pengguna')
                ->restrictOnDelete();
            $table->text('pesan_lamaran')->nullable();
            $table->string('status_lamaran')->default('menunggu');
            $table->string('status_pekerjaan')->nullable();
            $table->timestamp('tanggal_lamaran')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();
            $table->timestamp('tanggal_mulai')->nullable();
            $table->timestamp('tanggal_selesai')->nullable();
            $table->text('catatan_penyelesaian')->nullable();
        });

        Schema::create('laporan_akun', function (Blueprint $table): void {
            $table->id('id_laporan');
            $table->foreignId('id_pelapor')
                ->constrained('pengguna', 'id_pengguna')
                ->restrictOnDelete();
            $table->foreignId('id_akun_dilaporkan')
                ->constrained('pengguna', 'id_pengguna')
                ->restrictOnDelete();
            $table->foreignId('id_lowongan')
                ->nullable()
                ->constrained('lowongan', 'id_lowongan')
                ->restrictOnDelete();
            $table->string('alasan', 150);
            $table->text('deskripsi')->nullable();
            $table->string('bukti')->nullable();
            $table->string('status_laporan')->default('menunggu');
            $table->timestamp('tanggal_laporan')->nullable()->useCurrent();
        });

        Schema::create('laporan_pekerjas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('id_lamaran')
                ->constrained('lamaran', 'id_lamaran')
                ->restrictOnDelete();
            $table->string('alasan');
            $table->text('deskripsi');
            $table->string('bukti')->nullable();
            $table->string('status')->default('menunggu');
            $table->timestamps();
        });

        Schema::create('tindak_lanjut_laporan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('id_laporan_akun')
                ->nullable()
                ->constrained('laporan_akun', 'id_laporan')
                ->cascadeOnDelete();
            $table->foreignId('id_laporan_pekerja')
                ->nullable()
                ->constrained('laporan_pekerjas', 'id')
                ->cascadeOnDelete();
            $table->foreignId('id_admin')
                ->constrained('pengguna', 'id_pengguna')
                ->restrictOnDelete();
            $table->text('catatan');
            $table->string('keputusan_tindakan', 60)->nullable();
            $table->timestamps();
        });
    }
}
