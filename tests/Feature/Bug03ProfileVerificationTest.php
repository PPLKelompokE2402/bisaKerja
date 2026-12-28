<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class Bug03ProfileVerificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $connection = DB::connection();
        if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:') {
            throw new RuntimeException('Bug03ProfileVerificationTest hanya boleh menggunakan SQLite in-memory.');
        }

        Schema::dropIfExists('pengguna');
        Schema::create('pengguna', function (Blueprint $table): void {
            $table->id('id_pengguna');
            $table->string('nama', 100)->nullable();
            $table->string('username', 50)->nullable()->unique();
            $table->string('email', 150)->unique();
            $table->string('kata_sandi');
            $table->string('nomor_telepon', 20)->nullable();
            $table->string('role')->default('pencari_kerja');
            $table->string('status_akun')->default('belum_lengkap');
            $table->text('alamat')->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('jenis_kelamin')->nullable();
            $table->text('deskripsi_diri')->nullable();
            $table->string('cv')->nullable();
            $table->string('foto_profil')->nullable();
            $table->text('keahlian')->nullable();
            $table->text('pengalaman_kerja')->nullable();
            $table->string('jenis_pemberi')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('nama_usaha')->nullable();
            $table->string('dokumen_verifikasi')->nullable();
            $table->timestamp('tanggal_verifikasi')->nullable();
            $table->unsignedBigInteger('id_admin_verifikator')->nullable();
            $table->text('catatan_verifikasi')->nullable();
            $table->rememberToken();
            $table->timestamp('dibuat_pada')->nullable();
            $table->timestamp('diperbarui_pada')->nullable();
        });
    }

    public function test_incomplete_job_seeker_moves_to_verification_queue_after_profile_save(): void
    {
        $jobSeeker = User::factory()->create(['status_akun' => 'belum_lengkap']);
        $incompleteJobSeeker = User::factory()->create(['status_akun' => 'belum_lengkap']);

        $this->actingAs($jobSeeker)
            ->put(route('profile.update'), $this->completeJobSeekerProfile())
            ->assertRedirectToRoute('profile.edit')
            ->assertSessionHas('success', 'Profil berhasil diperbarui.');

        $this->assertDatabaseHas('pengguna', [
            'id_pengguna' => $jobSeeker->getKey(),
            'nama' => 'Pencari Kerja Lengkap',
            'status_akun' => 'menunggu_verifikasi',
        ]);

        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);

        $this->getJson('/api/admin/pending-users')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_pengguna', $jobSeeker->getKey())
            ->assertJsonPath('data.0.role', 'pencari_kerja');

        $this->assertDatabaseHas('pengguna', [
            'id_pengguna' => $incompleteJobSeeker->getKey(),
            'status_akun' => 'belum_lengkap',
        ]);
    }

    public function test_active_job_seeker_stays_active_after_profile_edit(): void
    {
        $jobSeeker = User::factory()->create(['status_akun' => 'aktif']);

        $this->actingAs($jobSeeker)
            ->put(route('profile.update'), $this->completeJobSeekerProfile())
            ->assertRedirectToRoute('profile.edit');

        $this->assertDatabaseHas('pengguna', [
            'id_pengguna' => $jobSeeker->getKey(),
            'status_akun' => 'aktif',
        ]);
    }

    public function test_suspended_job_seeker_cannot_update_profile_or_status(): void
    {
        $jobSeeker = User::factory()->create(['status_akun' => 'ditangguhkan']);

        $this->actingAs($jobSeeker)
            ->put(route('profile.update'), $this->completeJobSeekerProfile())
            ->assertForbidden();

        $this->assertDatabaseHas('pengguna', [
            'id_pengguna' => $jobSeeker->getKey(),
            'status_akun' => 'ditangguhkan',
        ]);
    }

    public function test_rejected_job_seeker_does_not_return_to_verification_queue_after_profile_edit(): void
    {
        $jobSeeker = User::factory()->create(['status_akun' => 'ditolak']);

        $this->actingAs($jobSeeker)
            ->put(route('profile.update'), $this->completeJobSeekerProfile())
            ->assertRedirectToRoute('profile.edit');

        $this->assertDatabaseHas('pengguna', [
            'id_pengguna' => $jobSeeker->getKey(),
            'status_akun' => 'ditolak',
        ]);
    }

    public function test_failed_profile_validation_does_not_change_incomplete_status(): void
    {
        $jobSeeker = User::factory()->create([
            'nama' => 'Nama Sebelum',
            'status_akun' => 'belum_lengkap',
        ]);

        $this->actingAs($jobSeeker)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), [
                ...$this->completeJobSeekerProfile(),
                'keahlian' => '',
            ])
            ->assertSessionHasErrors(['keahlian']);

        $this->assertDatabaseHas('pengguna', [
            'id_pengguna' => $jobSeeker->getKey(),
            'nama' => 'Nama Sebelum',
            'status_akun' => 'belum_lengkap',
        ]);
    }

    public function test_new_provider_profile_submission_reaches_controller_and_enters_admin_queue(): void
    {
        Storage::fake('public');

        $provider = User::factory()->employer()->create([
            'status_akun' => 'belum_lengkap',
        ]);
        $incompleteJobSeeker = User::factory()->create(['status_akun' => 'belum_lengkap']);
        $waitingJobSeeker = User::factory()->create([
            'nama' => 'Pencari Kerja Menunggu',
            'nomor_telepon' => '081111111111',
            'alamat' => 'Jakarta',
            'keahlian' => 'Memasak',
            'pengalaman_kerja' => 'Pernah bekerja di dapur',
            'status_akun' => 'menunggu_verifikasi',
        ]);

        $this->actingAs($provider)
            ->get(route('provider.biodata'))
            ->assertOk()
            ->assertViewIs('auth.biodata-penyedia')
            ->assertSee(route('provider.profile.update'));

        $this->actingAs($provider)
            ->put(route('provider.profile.update'), [
                'nama' => 'Penyedia Lengkap',
                'nomor_telepon' => '081234567890',
                'alamat' => 'Bandung',
                'jenis_pemberi' => 'Individu',
                'dokumen_verifikasi' => UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf'),
            ])
            ->assertRedirectToRoute('provider.biodata')
            ->assertSessionHas('status', 'Biodata berhasil disimpan. Akun Anda sedang menunggu verifikasi Admin.');

        $provider->refresh();
        $this->assertSame('menunggu_verifikasi', $provider->status_akun);
        $this->assertSame('Penyedia Lengkap', $provider->nama);
        $this->assertSame('Individu', $provider->jenis_pemberi);
        $this->assertStringStartsWith('dokumen-penyedia/', $provider->dokumen_verifikasi);
        $this->assertTrue(Storage::disk('public')->exists($provider->dokumen_verifikasi));

        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/admin/pending-users')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $queuedIds = array_column($response->json('data'), 'id_pengguna');
        $this->assertEqualsCanonicalizing([
            $provider->getKey(),
            $waitingJobSeeker->getKey(),
        ], $queuedIds);
        $this->assertNotContains($incompleteJobSeeker->getKey(), $queuedIds);

        $this->assertDatabaseHas('pengguna', [
            'id_pengguna' => $provider->getKey(),
            'status_akun' => 'menunggu_verifikasi',
        ]);
    }

    public function test_active_provider_stays_active_without_replacing_verification_document(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('dokumen-penyedia/current.pdf', '%PDF-current');

        $provider = User::factory()->employer()->create([
            'status_akun' => 'aktif',
            'dokumen_verifikasi' => 'dokumen-penyedia/current.pdf',
        ]);

        $this->actingAs($provider)
            ->put(route('provider.profile.update'), [
                'nama' => 'Penyedia Aktif',
                'nomor_telepon' => '081234567890',
                'alamat' => 'Bandung',
                'jenis_pemberi' => 'Individu',
            ])
            ->assertRedirectToRoute('provider.biodata');

        $this->assertDatabaseHas('pengguna', [
            'id_pengguna' => $provider->getKey(),
            'status_akun' => 'aktif',
            'dokumen_verifikasi' => 'dokumen-penyedia/current.pdf',
        ]);
    }

    public function test_replacing_active_provider_document_requeues_verification(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('dokumen-penyedia/current.pdf', '%PDF-current');

        $provider = User::factory()->employer()->create([
            'status_akun' => 'aktif',
            'dokumen_verifikasi' => 'dokumen-penyedia/current.pdf',
        ]);

        $this->actingAs($provider)
            ->put(route('provider.profile.update'), [
                'nama' => 'Penyedia Diperbarui',
                'nomor_telepon' => '081234567890',
                'alamat' => 'Bandung',
                'jenis_pemberi' => 'Individu',
                'dokumen_verifikasi' => UploadedFile::fake()->create('dokumen-baru.pdf', 10, 'application/pdf'),
            ])
            ->assertRedirectToRoute('provider.biodata');

        $provider->refresh();
        $this->assertSame('menunggu_verifikasi', $provider->status_akun);
        $this->assertNotSame('dokumen-penyedia/current.pdf', $provider->dokumen_verifikasi);
        $this->assertFalse(Storage::disk('public')->exists('dokumen-penyedia/current.pdf'));
        $this->assertTrue(Storage::disk('public')->exists($provider->dokumen_verifikasi));
    }

    /**
     * @return array<string, string>
     */
    private function completeJobSeekerProfile(): array
    {
        return [
            'nama' => 'Pencari Kerja Lengkap',
            'nomor_telepon' => '081234567890',
            'alamat' => 'Bandung',
            'keahlian' => 'Memasak dan merapikan rumah',
            'pengalaman_kerja' => 'Pernah bekerja sebagai asisten rumah tangga',
        ];
    }
}
