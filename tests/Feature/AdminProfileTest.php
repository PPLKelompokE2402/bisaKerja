<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/**
 * DRAFT: Pengujian awal SCRUM-87 (US-18: Pengelolaan Profil Akun Admin).
 * Masih perlu disesuaikan setelah Acceptance Criteria Jira dikonfirmasi.
 */
class AdminProfileTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $connection = DB::connection();
        if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:') {
            throw new RuntimeException('AdminProfileTest hanya boleh menggunakan SQLite in-memory.');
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
            $table->string('status_akun')->default('aktif');
            $table->text('alamat')->nullable();
            $table->string('jenis_kelamin')->nullable();
            $table->text('deskripsi_diri')->nullable();
            $table->string('foto_profil')->nullable();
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
            $table->unsignedBigInteger('id_kategori')->nullable();
            $table->string('status_lowongan')->default('aktif');
        });

        Schema::create('lamaran', function (Blueprint $table): void {
            $table->id('id_lamaran');
            $table->string('status_lamaran')->default('menunggu');
            $table->string('status_pekerjaan')->nullable();
        });
    }

    public function test_admin_profile_routes_require_active_admin_authentication(): void
    {
        $this->get(route('admin.profile.edit'))->assertRedirectToRoute('login');
        $this->put(route('admin.profile.update'))->assertRedirectToRoute('login');

        foreach ([
            User::factory()->create(['role' => 'pencari_kerja']),
            User::factory()->employer()->create(),
            User::factory()->create(['role' => 'admin', 'status_akun' => 'ditangguhkan']),
        ] as $user) {
            $this->actingAs($user)->get(route('admin.profile.edit'))->assertForbidden();
            $this->actingAs($user)->put(route('admin.profile.update'))->assertForbidden();
        }
    }

    public function test_admin_can_view_and_update_their_own_profile_with_photo(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'nama' => 'Admin Lama',
            'username' => 'admin_lama',
            'email' => 'admin.lama@bisakerja.local',
            'role' => 'admin',
            'status_akun' => 'aktif',
            'foto_profil' => 'foto-profil/admin-lama.jpg',
        ]);
        $otherUser = User::factory()->create([
            'nama' => 'Pengguna Lain',
            'username' => 'user_lain',
            'email' => 'user.lain@bisakerja.local',
            'role' => 'pencari_kerja',
        ]);

        Storage::disk('public')->put('foto-profil/admin-lama.jpg', 'old admin photo');

        $this->actingAs($admin)
            ->get(route('admin.profile.edit'))
            ->assertOk()
            ->assertViewIs('admin.profile')
            ->assertSee('value="Admin Lama"', false)
            ->assertSee('value="admin.lama@bisakerja.local"', false);

        $this->actingAs($admin)
            ->put(route('admin.profile.update'), [
                'id_pengguna' => $otherUser->getKey(),
                'role' => 'pencari_kerja',
                'status_akun' => 'ditangguhkan',
                'nama' => 'Admin Baru',
                'username' => 'admin_baru',
                'email' => 'admin.baru@bisakerja.local',
                'nomor_telepon' => '081234567890',
                'alamat' => 'Jl. Merdeka No. 1, Bandung',
                'jenis_kelamin' => 'perempuan',
                'deskripsi_diri' => 'Administrator utama platform bisaKerja.',
                'foto_profil' => UploadedFile::fake()->image('admin-baru.png'),
            ])
            ->assertRedirectToRoute('admin.profile.edit')
            ->assertSessionHas('success', 'Profil admin berhasil diperbarui.');

        $admin->refresh();
        $this->assertSame('Admin Baru', $admin->nama);
        $this->assertSame('admin_baru', $admin->username);
        $this->assertSame('admin.baru@bisakerja.local', $admin->email);
        $this->assertSame('081234567890', $admin->nomor_telepon);
        $this->assertSame('Jl. Merdeka No. 1, Bandung', $admin->alamat);
        $this->assertSame('perempuan', $admin->jenis_kelamin);
        $this->assertSame('Administrator utama platform bisaKerja.', $admin->deskripsi_diri);
        $this->assertSame('admin', $admin->role);
        $this->assertSame('aktif', $admin->status_akun);
        $this->assertNotNull($admin->foto_profil);
        $this->assertStringStartsWith('foto-profil/', $admin->foto_profil);

        Storage::disk('public')->assertExists($admin->foto_profil);
        Storage::disk('public')->assertMissing('foto-profil/admin-lama.jpg');

        $this->assertSame('Pengguna Lain', $otherUser->fresh()->nama);
    }

    public function test_admin_can_update_profile_while_keeping_same_email_and_username(): void
    {
        $admin = User::factory()->create([
            'nama' => 'Admin Tetap',
            'username' => 'admin_tetap',
            'email' => 'admin.tetap@bisakerja.local',
            'role' => 'admin',
            'status_akun' => 'aktif',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.profile.update'), [
                'nama' => 'Admin Tetap Updated',
                'username' => 'admin_tetap',
                'email' => 'admin.tetap@bisakerja.local',
                'nomor_telepon' => '081111111111',
            ])
            ->assertRedirectToRoute('admin.profile.edit')
            ->assertSessionHas('success', 'Profil admin berhasil diperbarui.');

        $admin->refresh();
        $this->assertSame('Admin Tetap Updated', $admin->nama);
        $this->assertSame('081111111111', $admin->nomor_telepon);
    }

    public function test_invalid_admin_profile_fields_are_rejected_without_saving_changes(): void
    {
        Storage::fake('public');

        $otherUser = User::factory()->create([
            'username' => 'dipakai_orang',
            'email' => 'dipakai@bisakerja.local',
        ]);
        $admin = User::factory()->create([
            'nama' => 'Nama Sebelum',
            'username' => 'admin_awal',
            'email' => 'admin.awal@bisakerja.local',
            'role' => 'admin',
            'status_akun' => 'aktif',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.profile.edit'))
            ->put(route('admin.profile.update'), [
                'nama' => '',
                'username' => $otherUser->username,
                'email' => $otherUser->email,
                'nomor_telepon' => str_repeat('1', 21),
                'jenis_kelamin' => 'tidak_valid',
                'foto_profil' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirectToRoute('admin.profile.edit')
            ->assertSessionHasErrors([
                'nama',
                'username',
                'email',
                'nomor_telepon',
                'jenis_kelamin',
                'foto_profil',
            ]);

        $admin->refresh();
        $this->assertSame('Nama Sebelum', $admin->nama);
        $this->assertSame('admin_awal', $admin->username);
        $this->assertSame('admin.awal@bisakerja.local', $admin->email);
        Storage::disk('public')->assertDirectoryEmpty('foto-profil');
    }

    public function test_admin_dashboard_and_profile_page_show_profile_navigation_links(): void
    {
        $admin = User::factory()->create([
            'nama' => 'Admin Navigasi',
            'role' => 'admin',
            'status_akun' => 'aktif',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('href="'.route('admin.profile.edit').'"', false)
            ->assertSee('<span>Dashboard</span>', false)
            ->assertSee('<span>Verifikasi Akun</span>', false)
            ->assertSee('<span>Manajemen Pengguna</span>', false)
            ->assertSee('<span>Profil</span>', false)
            ->assertSee('href="'.route('admin.kategori.index').'"', false)
            ->assertSee('<span>Kategori Pekerjaan</span>', false)
            ->assertSee('href="'.route('admin.reports.index').'"', false)
            ->assertSee('<span>Laporan Pengguna</span>', false)
            ->assertSee('aria-label="Profil Administrator"', false)
            ->assertSee('Admin Navigasi');

        $this->actingAs($admin)
            ->get(route('admin.profile.edit'))
            ->assertOk()
            ->assertViewIs('admin.profile')
            ->assertSee('class="menu-link active"', false)
            ->assertSee('class="admin-profile active"', false)
            ->assertSee('href="'.route('admin.profile.edit').'"', false)
            ->assertSee('<span>Profil</span>', false);
    }
}
