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

class ReportSubmissionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $connection = DB::connection();
        if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:') {
            throw new RuntimeException('ReportSubmissionTest hanya boleh menggunakan SQLite in-memory.');
        }

        foreach (['laporan_akun', 'lowongan', 'pengguna'] as $table) {
            Schema::dropIfExists($table);
        }

        $this->createTestSchema();
    }

    public function test_active_job_seeker_can_submit_report_with_server_verified_accounts_and_pending_status(): void
    {
        $reporter = User::factory()->create(['status_akun' => 'aktif']);
        $provider = User::factory()->employer()->create(['status_akun' => 'aktif']);
        $spoofedAccount = User::factory()->employer()->create(['status_akun' => 'aktif']);
        $vacancy = $this->createVacancy($provider);

        $this->actingAs($reporter)
            ->post(route('jobs.reports.store', $vacancy), [
                'alasan' => 'Informasi pekerjaan mencurigakan',
                'deskripsi' => 'Lowongan meminta pembayaran sebelum wawancara.',
                'id_pelapor' => $spoofedAccount->getKey(),
                'id_akun_dilaporkan' => $spoofedAccount->getKey(),
            ])
            ->assertRedirectToRoute('jobs.show', $vacancy->getKey())
            ->assertSessionHas('success', 'Laporan berhasil dikirim kepada Admin untuk ditinjau.');

        $report = LaporanAkun::query()->sole();

        $this->assertSame($reporter->getKey(), $report->id_pelapor);
        $this->assertSame($provider->getKey(), $report->id_akun_dilaporkan);
        $this->assertSame($vacancy->getKey(), $report->id_lowongan);
        $this->assertSame('menunggu', $report->status_laporan);
        $this->assertNotNull($report->tanggal_laporan);
        $this->assertTrue($report->pelapor->is($reporter));
        $this->assertTrue($report->akunDilaporkan->is($provider));
        $this->assertTrue($report->lowongan->is($vacancy));
    }

    public function test_job_seekers_with_non_active_statuses_cannot_submit_reports(): void
    {
        $provider = User::factory()->employer()->create(['status_akun' => 'aktif']);
        $vacancy = $this->createVacancy($provider);

        foreach (['belum_lengkap', 'menunggu_verifikasi', 'ditolak', 'ditangguhkan'] as $status) {
            $reporter = User::factory()->create(['status_akun' => $status]);

            $this->actingAs($reporter)
                ->post(route('jobs.reports.store', $vacancy), $this->validPayload())
                ->assertRedirectToRoute('jobs.show', $vacancy->getKey())
                ->assertSessionHas('error', 'Hanya Pencari Kerja dengan akun aktif yang dapat mengirim laporan.');

            $this->assertSame($status, $reporter->fresh()->status_akun);
        }

        $this->assertDatabaseCount('laporan_akun', 0);
    }

    public function test_user_roles_other_than_job_seeker_cannot_submit_reports(): void
    {
        $provider = User::factory()->employer()->create(['status_akun' => 'aktif']);
        $vacancy = $this->createVacancy($provider);

        foreach ([$provider, User::factory()->create(['role' => 'admin'])] as $user) {
            $this->actingAs($user)
                ->post(route('jobs.reports.store', $vacancy), $this->validPayload())
                ->assertForbidden();
        }

        $this->assertDatabaseCount('laporan_akun', 0);
    }

    public function test_job_seeker_cannot_report_their_own_account(): void
    {
        $reporter = User::factory()->create(['status_akun' => 'aktif']);
        $ownVacancy = $this->createVacancy($reporter);

        $this->actingAs($reporter)
            ->post(route('jobs.reports.store', $ownVacancy), $this->validPayload())
            ->assertRedirectToRoute('jobs.show', $ownVacancy->getKey())
            ->assertSessionHas('error', 'Anda tidak dapat melaporkan akun milik sendiri.');

        $this->assertDatabaseCount('laporan_akun', 0);
    }

    public function test_report_is_rejected_when_vacancy_owner_is_not_a_provider(): void
    {
        $reporter = User::factory()->create(['status_akun' => 'aktif']);
        $nonProvider = User::factory()->create(['status_akun' => 'aktif']);
        $vacancy = $this->createVacancy($nonProvider);

        $this->actingAs($reporter)
            ->post(route('jobs.reports.store', $vacancy), $this->validPayload())
            ->assertRedirectToRoute('jobs.show', $vacancy->getKey())
            ->assertSessionHas('error', 'Penyedia lowongan ini tidak dapat diverifikasi untuk dilaporkan.');

        $this->assertDatabaseCount('laporan_akun', 0);
    }

    public function test_report_for_a_missing_vacancy_returns_not_found(): void
    {
        $reporter = User::factory()->create(['status_akun' => 'aktif']);

        $this->actingAs($reporter)
            ->post(route('jobs.reports.store', 999), $this->validPayload())
            ->assertNotFound();

        $this->assertDatabaseCount('laporan_akun', 0);
    }

    public function test_duplicate_pending_or_reviewed_reports_are_rejected(): void
    {
        $reporter = User::factory()->create(['status_akun' => 'aktif']);
        $provider = User::factory()->employer()->create(['status_akun' => 'aktif']);

        foreach (['menunggu', 'ditinjau'] as $status) {
            $vacancy = $this->createVacancy($provider);
            LaporanAkun::factory()->forVacancy($vacancy, $reporter)->create([
                'alasan' => 'Laporan yang sudah ada',
                'status_laporan' => $status,
            ]);

            $this->actingAs($reporter)
                ->post(route('jobs.reports.store', $vacancy), $this->validPayload())
                ->assertRedirectToRoute('jobs.show', $vacancy->getKey())
                ->assertSessionHas('error', 'Laporan untuk lowongan ini masih menunggu atau sedang ditinjau.');
        }

        $this->assertDatabaseCount('laporan_akun', 2);
    }

    public function test_new_report_is_allowed_after_prior_report_was_rejected_or_followed_up(): void
    {
        $reporter = User::factory()->create(['status_akun' => 'aktif']);
        $provider = User::factory()->employer()->create(['status_akun' => 'aktif']);

        foreach (['ditolak', 'ditindaklanjuti'] as $priorStatus) {
            $vacancy = $this->createVacancy($provider);
            LaporanAkun::factory()->forVacancy($vacancy, $reporter)->create([
                'alasan' => 'Laporan sebelumnya',
                'status_laporan' => $priorStatus,
            ]);

            $this->actingAs($reporter)
                ->post(route('jobs.reports.store', $vacancy), $this->validPayload())
                ->assertRedirectToRoute('jobs.show', $vacancy->getKey())
                ->assertSessionHas('success');
        }

        $this->assertDatabaseCount('laporan_akun', 4);
        $this->assertSame(2, LaporanAkun::query()->where('status_laporan', 'menunggu')->count());
    }

    public function test_report_fields_are_validated_against_the_table_capacity(): void
    {
        $reporter = User::factory()->create(['status_akun' => 'aktif']);
        $provider = User::factory()->employer()->create(['status_akun' => 'aktif']);
        $vacancy = $this->createVacancy($provider);

        foreach ([
            ['alasan' => str_repeat('A', 151), 'deskripsi' => 'Valid'],
            ['alasan' => 'Valid', 'deskripsi' => str_repeat('D', 16384)],
        ] as $payload) {
            $this->actingAs($reporter)
                ->post(route('jobs.reports.store', $vacancy), $payload)
                ->assertRedirectToRoute('jobs.show', $vacancy->getKey())
                ->assertSessionHas('error');
        }

        $this->assertDatabaseCount('laporan_akun', 0);
    }

    public function test_report_description_is_optional(): void
    {
        $reporter = User::factory()->create(['status_akun' => 'aktif']);
        $provider = User::factory()->employer()->create(['status_akun' => 'aktif']);
        $vacancy = $this->createVacancy($provider);
        $payload = $this->validPayload();
        unset($payload['deskripsi']);

        $this->actingAs($reporter)
            ->post(route('jobs.reports.store', $vacancy), $payload)
            ->assertRedirectToRoute('jobs.show', $vacancy->getKey())
            ->assertSessionHas('success');

        $this->assertDatabaseHas('laporan_akun', [
            'id_pelapor' => $reporter->getKey(),
            'id_akun_dilaporkan' => $provider->getKey(),
            'id_lowongan' => $vacancy->getKey(),
            'deskripsi' => null,
        ]);
    }

    public function test_report_form_is_only_available_to_active_job_seekers(): void
    {
        $provider = User::factory()->employer()->create(['status_akun' => 'aktif']);
        $vacancy = $this->createVacancy($provider);
        $detailRoute = route('jobs.show', $vacancy->getKey());

        $this->get($detailRoute)
            ->assertOk()
            ->assertDontSee('id="open-report-modal"', false)
            ->assertDontSee('<dialog id="report-provider-dialog"', false);

        foreach ([
            $provider,
            User::factory()->create(['role' => 'admin']),
        ] as $user) {
            $this->actingAs($user)
                ->get($detailRoute)
                ->assertOk()
                ->assertDontSee('id="open-report-modal"', false)
                ->assertDontSee('<dialog id="report-provider-dialog"', false);
        }

        foreach (['belum_lengkap', 'menunggu_verifikasi', 'ditolak', 'ditangguhkan'] as $status) {
            $jobSeeker = User::factory()->create(['status_akun' => $status]);

            $this->actingAs($jobSeeker)
                ->get($detailRoute)
                ->assertOk()
                ->assertDontSee('id="open-report-modal"', false)
                ->assertDontSee('<dialog id="report-provider-dialog"', false);
        }

        $activeJobSeeker = User::factory()->create(['status_akun' => 'aktif']);
        $response = $this->actingAs($activeJobSeeker)->get($detailRoute);

        $response
            ->assertOk()
            ->assertSee('id="open-report-modal"', false)
            ->assertSee('<dialog id="report-provider-dialog"', false)
            ->assertSee('action="'.route('jobs.reports.store', $vacancy->getKey()).'"', false)
            ->assertSee('name="alasan"', false)
            ->assertSee('maxlength="150"', false)
            ->assertSee('name="deskripsi"', false)
            ->assertSee('maxlength="16383"', false)
            ->assertSee('data-report-dialog-close', false)
            ->assertSee('reportDialog.showModal()', false)
            ->assertSee('reportDialog.close()', false)
            ->assertDontSee('name="id_pelapor"', false)
            ->assertDontSee('name="id_akun_dilaporkan"', false);
    }

    public function test_success_and_duplicate_error_messages_render_on_the_job_detail_page(): void
    {
        $reporter = User::factory()->create(['status_akun' => 'aktif']);
        $provider = User::factory()->employer()->create(['status_akun' => 'aktif']);
        $vacancy = $this->createVacancy($provider);

        $this->actingAs($reporter)
            ->followingRedirects()
            ->post(route('jobs.reports.store', $vacancy), $this->validPayload())
            ->assertOk()
            ->assertSee('Laporan berhasil dikirim kepada Admin untuk ditinjau.');

        $duplicateReporter = User::factory()->create(['status_akun' => 'aktif']);
        LaporanAkun::factory()->forVacancy($vacancy, $duplicateReporter)->create([
            'status_laporan' => 'ditinjau',
        ]);

        $this->actingAs($duplicateReporter)
            ->followingRedirects()
            ->post(route('jobs.reports.store', $vacancy), $this->validPayload())
            ->assertOk()
            ->assertSee('Laporan untuk lowongan ini masih menunggu atau sedang ditinjau.');
    }

    public function test_report_form_reopens_and_displays_server_validation_errors(): void
    {
        $reporter = User::factory()->create(['status_akun' => 'aktif']);
        $provider = User::factory()->employer()->create(['status_akun' => 'aktif']);
        $vacancy = $this->createVacancy($provider);

        $reasonResponse = $this->actingAs($reporter)
            ->followingRedirects()
            ->post(route('jobs.reports.store', $vacancy), [
                'alasan' => str_repeat('a', 151),
                'deskripsi' => 'Deskripsi valid.',
            ]);

        $reasonResponse
            ->assertOk()
            ->assertSee('data-open-on-load', false)
            ->assertSee('Alasan laporan maksimal 150 karakter.')
            ->assertSee('id="report-reason"', false)
            ->assertSee('id="report-description"', false);

        $descriptionResponse = $this->actingAs($reporter)
            ->followingRedirects()
            ->post(route('jobs.reports.store', $vacancy), [
                'alasan' => 'Alasan valid.',
                'deskripsi' => str_repeat('b', 16384),
            ]);

        $descriptionResponse
            ->assertOk()
            ->assertSee('data-open-on-load', false)
            ->assertSee('Deskripsi laporan terlalu panjang.')
            ->assertSee('id="report-description"', false);
    }

    public function test_migration_adds_nullable_lowongan_foreign_key_and_rolls_back_only_that_column(): void
    {
        Schema::dropIfExists('laporan_akun');
        Schema::create('laporan_akun', function (Blueprint $table): void {
            $table->id('id_laporan');
            $table->foreignId('id_pelapor')->constrained('pengguna', 'id_pengguna')->restrictOnDelete();
            $table->foreignId('id_akun_dilaporkan')->constrained('pengguna', 'id_pengguna')->restrictOnDelete();
            $table->string('alasan', 150);
            $table->text('deskripsi')->nullable();
            $table->string('status_laporan')->default('menunggu');
            $table->timestamp('tanggal_laporan')->nullable()->useCurrent();
        });

        $migration = require database_path('migrations/2026_12_06_132836_add_id_lowongan_to_laporan_akun_table.php');
        $migration->up();

        $this->assertTrue(Schema::hasColumn('laporan_akun', 'id_lowongan'));
        $column = collect(DB::select("PRAGMA table_info('laporan_akun')"))
            ->firstWhere('name', 'id_lowongan');
        $foreignKey = collect(DB::select("PRAGMA foreign_key_list('laporan_akun')"))
            ->firstWhere('from', 'id_lowongan');

        $this->assertNotNull($column);
        $this->assertSame(0, (int) $column->notnull);
        $this->assertNotNull($foreignKey);
        $this->assertSame('lowongan', $foreignKey->table);
        $this->assertSame('id_lowongan', $foreignKey->to);
        $this->assertSame('RESTRICT', strtoupper($foreignKey->on_delete));

        $migration->down();

        $this->assertFalse(Schema::hasColumn('laporan_akun', 'id_lowongan'));
        $this->assertTrue(Schema::hasColumn('laporan_akun', 'id_pelapor'));
        $this->assertTrue(Schema::hasColumn('laporan_akun', 'status_laporan'));
    }

    public function test_report_submission_is_rate_limited(): void
    {
        $reporter = User::factory()->create(['status_akun' => 'aktif']);
        $provider = User::factory()->employer()->create(['status_akun' => 'aktif']);
        $vacancy = $this->createVacancy($provider);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->actingAs($reporter)
                ->post(route('jobs.reports.store', $vacancy), $this->validPayload())
                ->assertRedirectToRoute('jobs.show', $vacancy->getKey());
        }

        $this->actingAs($reporter)
            ->post(route('jobs.reports.store', $vacancy), $this->validPayload())
            ->assertTooManyRequests();

        $this->assertDatabaseCount('laporan_akun', 1);
    }

    /**
     * @return array<string, string>
     */
    private function validPayload(): array
    {
        return [
            'alasan' => 'Informasi pekerjaan mencurigakan',
            'deskripsi' => 'Lowongan meminta pembayaran sebelum wawancara.',
        ];
    }

    private function createVacancy(User $provider): JobVacancy
    {
        return $provider->jobVacancies()->create([
            'judul' => 'Lowongan Uji',
            'deskripsi' => 'Deskripsi lowongan uji.',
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
            $table->timestamp('waktu_pekerjaan')->nullable();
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
