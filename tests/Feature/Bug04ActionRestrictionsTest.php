<?php

namespace Tests\Feature;

use App\Models\JobVacancy;
use App\Models\Lamaran;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class Bug04ActionRestrictionsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $connection = DB::connection();
        if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:') {
            throw new RuntimeException('Bug04ActionRestrictionsTest hanya boleh menggunakan SQLite in-memory.');
        }

        foreach (['lamaran', 'lowongan', 'kategori_pekerjaan', 'pengguna'] as $table) {
            Schema::dropIfExists($table);
        }

        $this->createTestSchema();
        Storage::fake('public');
        Storage::fake('local');
    }

    public function test_inactive_job_seekers_can_browse_but_cannot_submit_applications(): void
    {
        $provider = User::factory()->employer()->create();
        $vacancy = $this->createVacancy($provider);

        foreach (['belum_lengkap', 'menunggu_verifikasi', 'ditolak'] as $status) {
            $seeker = User::factory()->create(['status_akun' => $status]);

            $this->actingAs($seeker)
                ->get(route('jobs.index'))
                ->assertOk();

            $this->get(route('jobs.show', $vacancy->getKey()))
                ->assertOk()
                ->assertDontSee('Lamar Sekarang')
                ->assertSee($status === 'belum_lengkap' ? 'Lengkapi profil Anda' : 'Akun Anda', false);

            $this->get(route('jobs.apply', $vacancy->getKey()))
                ->assertOk()
                ->assertSee('Akun belum dapat mengirim lamaran');

            $this->postJson(route('jobs.apply.store', $vacancy->getKey()), $this->validApplication())
                ->assertForbidden()
                ->assertJsonPath('status_akun', $status);

            $this->from(route('jobs.apply', $vacancy->getKey()))
                ->post(route('jobs.apply.store', $vacancy->getKey()), $this->validApplication())
                ->assertRedirectToRoute('jobs.apply', $vacancy->getKey())
                ->assertSessionHas('error');

            $this->assertSame($status, $seeker->fresh()->status_akun);
            $this->assertSame(0, Lamaran::query()->where('id_pencari', $seeker->getKey())->count());
        }

        $this->assertDatabaseCount('lamaran', 0);
    }

    public function test_active_job_seeker_can_submit_an_application_and_suspended_seeker_remains_blocked(): void
    {
        $provider = User::factory()->employer()->create();
        $vacancy = $this->createVacancy($provider);
        $seeker = User::factory()->create(['status_akun' => 'aktif']);

        $this->actingAs($seeker)
            ->get(route('jobs.show', $vacancy->getKey()))
            ->assertOk()
            ->assertSee('Lamar Sekarang');

        $this->post(route('jobs.apply.store', $vacancy->getKey()), $this->validApplication())
            ->assertRedirectToRoute('jobs.apply', $vacancy->getKey());

        $this->assertDatabaseHas('lamaran', [
            'id_lowongan' => $vacancy->getKey(),
            'id_pencari' => $seeker->getKey(),
            'status_lamaran' => 'menunggu',
        ]);

        $suspendedSeeker = User::factory()->create(['status_akun' => 'ditangguhkan']);
        $this->actingAs($suspendedSeeker)
            ->postJson(route('jobs.apply.store', $vacancy->getKey()), $this->validApplication())
            ->assertForbidden();

        $this->assertSame('ditangguhkan', $suspendedSeeker->fresh()->status_akun);
        $this->assertDatabaseCount('lamaran', 1);
    }

    public function test_inactive_providers_cannot_perform_any_vacancy_management_action(): void
    {
        $categoryId = $this->createCategory();
        $payload = $this->validVacancy($categoryId);
        $expectedVacancyCount = 0;

        foreach (['belum_lengkap', 'menunggu_verifikasi', 'ditolak', 'ditangguhkan'] as $status) {
            $provider = User::factory()->employer()->create(['status_akun' => $status]);
            $vacancy = $this->createVacancy($provider, $categoryId);
            $expectedVacancyCount++;

            $this->actingAs($provider)
                ->get(route('employer.vacancies.index'))
                ->assertOk()
                ->assertDontSee('<button type="button" id="btn-create-vacancy"', false)
                ->assertDontSee('<dialog id="create-vacancy-dialog"', false)
                ->assertDontSee(route('employer.vacancies.edit', $vacancy), false);

            $this->postJson(route('employer.vacancies.store'), $payload)
                ->assertForbidden()
                ->assertJsonPath('status_akun', $status);

            $this->post(route('employer.vacancies.store'), $payload)
                ->assertRedirectToRoute('employer.vacancies.index')
                ->assertSessionHas('error');

            if ($status === 'belum_lengkap') {
                $this->get(route('employer.vacancies.index'))
                    ->assertOk()
                    ->assertSee('Lengkapi biodata Anda sebelum mengelola lowongan pekerjaan.');
            }

            $this->get(route('employer.vacancies.edit', $vacancy))
                ->assertRedirectToRoute('employer.vacancies.index')
                ->assertSessionHas('error');

            $this->put(route('employer.vacancies.update', $vacancy), $payload)
                ->assertRedirectToRoute('employer.vacancies.index')
                ->assertSessionHas('error');

            $this->patch(route('employer.vacancies.status.update', $vacancy), ['status' => 'ditutup'])
                ->assertRedirectToRoute('employer.vacancies.index')
                ->assertSessionHas('error');

            $this->delete(route('employer.vacancies.destroy', $vacancy))
                ->assertRedirectToRoute('employer.vacancies.index')
                ->assertSessionHas('error');

            $this->assertDatabaseCount('lowongan', $expectedVacancyCount);
            $this->assertDatabaseHas('lowongan', [
                'id_lowongan' => $vacancy->getKey(),
                'judul' => 'Lowongan Uji',
                'status_lowongan' => 'aktif',
            ]);
            $this->assertSame($status, $provider->fresh()->status_akun);
        }
    }

    public function test_active_provider_can_create_edit_close_and_reopen_owned_vacancies(): void
    {
        $provider = User::factory()->employer()->create(['status_akun' => 'aktif']);
        $categoryId = $this->createCategory();
        $payload = $this->validVacancy($categoryId);

        $this->actingAs($provider)
            ->post(route('employer.vacancies.store'), $payload)
            ->assertRedirectToRoute('employer.vacancies.index')
            ->assertSessionHas('status', 'Lowongan berhasil dipasang.');

        $vacancy = JobVacancy::query()->sole();

        $this->get(route('employer.vacancies.edit', $vacancy))
            ->assertOk()
            ->assertSee('Simpan Perubahan');

        $this->put(route('employer.vacancies.update', $vacancy), $this->validVacancy($categoryId, [
            'judul' => 'Judul Diperbarui',
        ]))
            ->assertRedirectToRoute('employer.vacancies.index')
            ->assertSessionHas('status', 'Lowongan berhasil diperbarui.');

        $this->patch(route('employer.vacancies.status.update', $vacancy), ['status' => 'ditutup'])
            ->assertRedirect()
            ->assertSessionHas('status', 'Lowongan berhasil ditutup.');

        $this->assertSame('ditutup', $vacancy->fresh()->status_lowongan);

        $this->patch(route('employer.vacancies.status.update', $vacancy), ['status' => 'aktif'])
            ->assertRedirect()
            ->assertSessionHas('status', 'Lowongan berhasil dibuka kembali.');

        $this->delete(route('employer.vacancies.destroy', $vacancy))
            ->assertRedirectToRoute('employer.vacancies.index')
            ->assertSessionHas('status', 'Lowongan berhasil ditutup. Data dan riwayat lamaran tetap disimpan.');

        $this->assertDatabaseHas('lowongan', [
            'id_lowongan' => $vacancy->getKey(),
            'judul' => 'Judul Diperbarui',
            'status_lowongan' => 'ditutup',
        ]);
    }

    public function test_role_and_vacancy_ownership_checks_remain_enforced(): void
    {
        $categoryId = $this->createCategory();
        $provider = User::factory()->employer()->create(['status_akun' => 'aktif']);
        $otherProvider = User::factory()->employer()->create(['status_akun' => 'aktif']);
        $vacancy = $this->createVacancy($otherProvider, $categoryId);
        $seeker = User::factory()->create(['status_akun' => 'aktif']);

        $this->actingAs($seeker)
            ->post(route('employer.vacancies.store'), $this->validVacancy($categoryId))
            ->assertForbidden();

        $this->actingAs($provider)
            ->put(route('employer.vacancies.update', $vacancy), $this->validVacancy($categoryId, [
                'judul' => 'Tidak boleh diubah',
            ]))
            ->assertNotFound();

        $this->assertDatabaseHas('lowongan', [
            'id_lowongan' => $vacancy->getKey(),
            'id_penyedia' => $otherProvider->getKey(),
            'judul' => 'Lowongan Uji',
        ]);
    }

    public function test_rejected_provider_stays_rejected_after_saving_biodata_and_replacement_document(): void
    {
        $provider = User::factory()->employer()->create([
            'status_akun' => 'ditolak',
            'dokumen_verifikasi' => 'dokumen-penyedia/current.pdf',
        ]);

        Storage::disk('public')->put('dokumen-penyedia/current.pdf', '%PDF-current');

        $this->actingAs($provider)
            ->put(route('provider.profile.update'), [
                'nama' => 'Penyedia Ditolak',
                'nomor_telepon' => '081234567890',
                'alamat' => 'Bandung',
                'jenis_pemberi' => 'Individu',
                'dokumen_verifikasi' => UploadedFile::fake()->create('dokumen-baru.pdf', 10, 'application/pdf'),
            ])
            ->assertRedirectToRoute('provider.biodata')
            ->assertSessionHas('status', 'Biodata berhasil diperbarui. Status akun tetap ditolak; hubungi Admin untuk informasi lebih lanjut.');

        $this->assertSame('ditolak', $provider->fresh()->status_akun);
    }

    /**
     * @return array<string, mixed>
     */
    private function validApplication(): array
    {
        return [
            'nama_lengkap' => 'Maya Pelamar',
            'tanggal_lahir' => '1994-06-12',
            'tempat_tinggal' => 'Bekasi',
            'keahlian' => 'Membersihkan rumah dan halaman',
            'pesan_lamaran' => 'Saya tertarik dengan pekerjaan ini.',
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validVacancy(int $categoryId, array $overrides = []): array
    {
        return array_merge([
            'judul' => 'Lowongan Uji',
            'id_kategori' => $categoryId,
            'lokasi' => 'Bandung',
            'upah' => 100000,
            'waktu_pekerjaan' => now()->addDays(3)->toDateString(),
            'deskripsi' => 'Deskripsi lowongan uji.',
        ], $overrides);
    }

    private function createCategory(): int
    {
        return (int) DB::table('kategori_pekerjaan')->insertGetId([
            'nama_kategori' => 'Rumah Tangga',
            'status_kategori' => 'aktif',
        ], 'id_kategori');
    }

    private function createVacancy(User $provider, ?int $categoryId = null): JobVacancy
    {
        return JobVacancy::query()->create([
            'id_penyedia' => $provider->getKey(),
            'id_kategori' => $categoryId,
            'judul' => 'Lowongan Uji',
            'deskripsi' => 'Deskripsi lowongan uji.',
            'lokasi' => 'Bandung',
            'upah' => 100000,
            'waktu_pekerjaan' => now()->addDays(3),
            'status_lowongan' => 'aktif',
        ]);
    }

    private function createTestSchema(): void
    {
        Schema::create('pengguna', function (Blueprint $table): void {
            $table->id('id_pengguna');
            $table->string('nama', 100)->nullable();
            $table->string('username', 50)->nullable()->unique();
            $table->string('email', 150)->unique();
            $table->string('kata_sandi');
            $table->string('nomor_telepon', 20)->nullable();
            $table->string('role')->default('pencari_kerja');
            $table->string('status_akun')->default('aktif');
            $table->text('alamat')->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('jenis_kelamin')->nullable();
            $table->text('deskripsi_diri')->nullable();
            $table->string('cv')->nullable();
            $table->string('foto_profil')->nullable();
            $table->text('keahlian')->nullable();
            $table->text('pengalaman_kerja')->nullable();
            $table->string('jenis_pemberi')->nullable();
            $table->string('nama_usaha')->nullable();
            $table->string('dokumen_verifikasi')->nullable();
            $table->timestamp('tanggal_verifikasi')->nullable();
            $table->unsignedBigInteger('id_admin_verifikator')->nullable();
            $table->text('catatan_verifikasi')->nullable();
            $table->rememberToken();
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();
        });

        Schema::create('kategori_pekerjaan', function (Blueprint $table): void {
            $table->id('id_kategori');
            $table->string('nama_kategori', 100);
            $table->string('status_kategori')->default('aktif');
        });

        Schema::create('lowongan', function (Blueprint $table): void {
            $table->id('id_lowongan');
            $table->unsignedBigInteger('id_penyedia');
            $table->unsignedBigInteger('id_kategori')->nullable();
            $table->string('judul', 150);
            $table->text('deskripsi');
            $table->string('lokasi');
            $table->decimal('upah', 15, 2)->default(0);
            $table->timestamp('waktu_pekerjaan')->nullable();
            $table->string('status_lowongan')->default('aktif');
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();
        });

        Schema::create('lamaran', function (Blueprint $table): void {
            $table->id('id_lamaran');
            $table->unsignedBigInteger('id_lowongan');
            $table->unsignedBigInteger('id_pencari');
            $table->text('pesan_lamaran')->nullable();
            $table->string('status_lamaran')->default('menunggu');
            $table->string('status_pekerjaan')->default('belum_mulai');
            $table->timestamp('tanggal_mulai')->nullable();
            $table->timestamp('tanggal_selesai')->nullable();
            $table->text('catatan_penyelesaian')->nullable();
            $table->timestamp('tanggal_lamaran')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();
            $table->unique(['id_lowongan', 'id_pencari']);
        });
    }
}
