<?php

namespace Tests\Feature;

use App\Models\JobVacancy;
use App\Models\KategoriPekerjaan;
use App\Models\Lamaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCategoryAndStatisticTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'status_akun' => 'aktif',
        ]);
    }

    public function test_guest_and_non_admin_cannot_access_admin_dashboard_or_category_routes(): void
    {
        $category = KategoriPekerjaan::factory()->create();

        $this->get(route('admin.dashboard'))->assertRedirectToRoute('login');
        $this->get(route('admin.kategori.index'))->assertRedirectToRoute('login');
        $this->post(route('admin.kategori.store'), [])->assertRedirectToRoute('login');
        $this->put(route('admin.kategori.update', $category), [])->assertRedirectToRoute('login');
        $this->delete(route('admin.kategori.destroy', $category))->assertRedirectToRoute('login');

        foreach (['pencari_kerja', 'penyedia_pekerjaan'] as $role) {
            $user = User::factory()->create(['role' => $role, 'status_akun' => 'aktif']);

            $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.kategori.index'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.kategori.store'), [
                'nama_kategori' => 'Ilegal',
                'status_kategori' => 'aktif',
            ])->assertForbidden();
            $this->actingAs($user)->put(route('admin.kategori.update', $category), [
                'nama_kategori' => 'Ubah Ilegal',
                'status_kategori' => 'aktif',
            ])->assertForbidden();
            $this->actingAs($user)->delete(route('admin.kategori.destroy', $category))->assertForbidden();
        }
    }

    public function test_admin_can_view_category_list_and_filter_by_keyword_and_status(): void
    {
        $admin = $this->createAdmin();

        KategoriPekerjaan::factory()->create([
            'nama_kategori' => 'Kebersihan Rumah',
            'deskripsi' => 'Jasa bersih rumah harian',
            'status_kategori' => 'aktif',
        ]);

        KategoriPekerjaan::factory()->create([
            'nama_kategori' => 'Perbaikan Elektronik',
            'deskripsi' => 'Servis AC dan kulkas',
            'status_kategori' => 'nonaktif',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.kategori.index'))
            ->assertOk()
            ->assertSeeText('Kebersihan Rumah')
            ->assertSeeText('Perbaikan Elektronik');

        $this->actingAs($admin)
            ->get(route('admin.kategori.index', ['q' => 'Kebersihan', 'status' => 'aktif']))
            ->assertOk()
            ->assertSeeText('Kebersihan Rumah')
            ->assertDontSeeText('Perbaikan Elektronik');
    }

    public function test_admin_can_create_category_and_validates_duplicate_or_empty_input(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->post(route('admin.kategori.store'), [
                'nama_kategori' => '',
                'status_kategori' => 'aktif',
            ])
            ->assertSessionHasErrors('nama_kategori');

        $this->actingAs($admin)
            ->post(route('admin.kategori.store'), [
                'nama_kategori' => '  Perawatan Taman  ',
                'deskripsi' => 'Potong rumput dan tata kebun',
                'status_kategori' => 'aktif',
            ])
            ->assertRedirectToRoute('admin.kategori.index')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('kategori_pekerjaan', [
            'nama_kategori' => 'Perawatan Taman',
            'deskripsi' => 'Potong rumput dan tata kebun',
            'status_kategori' => 'aktif',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.kategori.store'), [
                'nama_kategori' => 'Perawatan Taman',
                'status_kategori' => 'aktif',
            ])
            ->assertSessionHasErrors('nama_kategori');
    }

    public function test_admin_can_update_category(): void
    {
        $admin = $this->createAdmin();
        $category = KategoriPekerjaan::factory()->create([
            'nama_kategori' => 'Antar Jemput',
            'deskripsi' => 'Kurir lokal',
            'status_kategori' => 'aktif',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.kategori.update', $category), [
                'nama_kategori' => 'Kurir & Logistik',
                'deskripsi' => 'Pengantaran paket dan barang',
                'status_kategori' => 'nonaktif',
            ])
            ->assertRedirectToRoute('admin.kategori.index')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('kategori_pekerjaan', [
            'id_kategori' => $category->getKey(),
            'nama_kategori' => 'Kurir & Logistik',
            'deskripsi' => 'Pengantaran paket dan barang',
            'status_kategori' => 'nonaktif',
        ]);
    }

    public function test_admin_can_delete_category_safely(): void
    {
        $admin = $this->createAdmin();
        $provider = User::factory()->employer()->create(['status_akun' => 'aktif']);
        $category = KategoriPekerjaan::factory()->create(['nama_kategori' => 'Kategori Hapus']);
        $vacancy = JobVacancy::factory()->create([
            'id_penyedia' => $provider->getKey(),
            'id_kategori' => $category->getKey(),
            'status_lowongan' => 'aktif',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.kategori.destroy', $category))
            ->assertRedirectToRoute('admin.kategori.index')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('kategori_pekerjaan', [
            'id_kategori' => $category->getKey(),
        ]);

        $this->assertDatabaseHas('lowongan', [
            'id_lowongan' => $vacancy->getKey(),
            'id_kategori' => null,
        ]);
    }

    public function test_admin_dashboard_displays_accurate_statistics_and_active_vacancies_per_category(): void
    {
        $admin = $this->createAdmin();
        $seeker1 = User::factory()->create(['role' => 'pencari_kerja', 'status_akun' => 'aktif']);
        $seeker2 = User::factory()->create(['role' => 'pencari_kerja', 'status_akun' => 'menunggu_verifikasi']);
        $provider = User::factory()->employer()->create(['status_akun' => 'aktif']);

        $cleaning = KategoriPekerjaan::factory()->create([
            'nama_kategori' => 'Kebersihan',
            'status_kategori' => 'aktif',
        ]);
        $garden = KategoriPekerjaan::factory()->create([
            'nama_kategori' => 'Pertamanan',
            'status_kategori' => 'aktif',
        ]);

        $activeVacancy1 = JobVacancy::factory()->create([
            'id_penyedia' => $provider->getKey(),
            'id_kategori' => $cleaning->getKey(),
            'status_lowongan' => 'aktif',
        ]);
        $activeVacancy2 = JobVacancy::factory()->create([
            'id_penyedia' => $provider->getKey(),
            'id_kategori' => $cleaning->getKey(),
            'status_lowongan' => 'aktif',
        ]);
        JobVacancy::factory()->closed()->create([
            'id_penyedia' => $provider->getKey(),
            'id_kategori' => $cleaning->getKey(),
        ]);
        JobVacancy::factory()->create([
            'id_penyedia' => $provider->getKey(),
            'id_kategori' => $garden->getKey(),
            'status_lowongan' => 'aktif',
        ]);

        Lamaran::factory()->create([
            'id_lowongan' => $activeVacancy1->getKey(),
            'id_pencari' => $seeker1->getKey(),
            'status_lamaran' => 'diterima',
            'status_pekerjaan' => 'berlangsung',
        ]);
        Lamaran::factory()->create([
            'id_lowongan' => $activeVacancy2->getKey(),
            'id_pencari' => $seeker2->getKey(),
            'status_lamaran' => 'diterima',
            'status_pekerjaan' => 'selesai',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertViewHas('userStats', function (array $stats): bool {
                return $stats['total'] === 3
                    && $stats['pencari_kerja'] === 2
                    && $stats['penyedia_pekerjaan'] === 1
                    && $stats['aktif'] === 2
                    && $stats['menunggu_verifikasi'] === 1;
            })
            ->assertViewHas('vacancyStats', function (array $stats): bool {
                return $stats['total'] === 4
                    && $stats['aktif'] === 3
                    && $stats['ditutup'] === 1;
            })
            ->assertViewHas('activityStats', function (array $stats): bool {
                return $stats['total_lamaran'] === 2
                    && $stats['diterima'] === 2
                    && $stats['pekerjaan_berlangsung'] === 1
                    && $stats['pekerjaan_selesai'] === 1;
            })
            ->assertViewHas('categoryStats', function ($categories) use ($cleaning, $garden): bool {
                $cleaningStat = $categories->firstWhere('id_kategori', $cleaning->getKey());
                $gardenStat = $categories->firstWhere('id_kategori', $garden->getKey());

                return $cleaningStat !== null
                    && (int) $cleaningStat->lowongan_aktif_count === 2
                    && (int) $cleaningStat->total_lowongan_count === 3
                    && $gardenStat !== null
                    && (int) $gardenStat->lowongan_aktif_count === 1;
            })
            ->assertSeeText('Kebersihan')
            ->assertSeeText('Pertamanan');
    }

    public function test_category_crud_updates_immediately_reflect_on_admin_dashboard(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->post(route('admin.kategori.store'), [
            'nama_kategori' => 'Jasa Katering',
            'deskripsi' => 'Masak harian',
            'status_kategori' => 'aktif',
        ])->assertRedirectToRoute('admin.kategori.index');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeText('Jasa Katering');

        $category = KategoriPekerjaan::where('nama_kategori', 'Jasa Katering')->firstOrFail();

        $this->actingAs($admin)->put(route('admin.kategori.update', $category), [
            'nama_kategori' => 'Kuliner & Katering',
            'deskripsi' => 'Masak harian',
            'status_kategori' => 'aktif',
        ])->assertRedirectToRoute('admin.kategori.index');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeText('Kuliner & Katering')
            ->assertDontSeeText('Jasa Katering');

        $this->actingAs($admin)
            ->delete(route('admin.kategori.destroy', $category))
            ->assertRedirectToRoute('admin.kategori.index');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSeeText('Kuliner & Katering');
    }
}
