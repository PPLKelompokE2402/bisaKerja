<?php

namespace Tests\Feature;

use App\Models\JobVacancy;
use App\Models\LaporanAkun;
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

        foreach (['laporan_akun', 'lowongan', 'pengguna'] as $table) {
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
            ->assertSee('Halaman 1 dari 2')
            ->assertSee('Berikutnya')
            ->assertSee(route('admin.reports.index'));

        $this->actingAs($admin)
            ->get(route('admin.reports.index', ['page' => 2]))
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
                ->patch(route('admin.reports.status.update', $report), ['status_laporan' => 'ditolak'])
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
            $table->string('status_laporan')->default('menunggu');
            $table->timestamp('tanggal_laporan')->nullable()->useCurrent();
        });
    }
}
