<?php

namespace Tests\Feature;

use App\Models\JobVacancy;
use App\Models\KategoriPekerjaan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_search_filters_by_active_category_and_location(): void
    {
        $cleaning = KategoriPekerjaan::factory()->create(['nama_kategori' => 'Kebersihan']);
        $gardening = KategoriPekerjaan::factory()->create(['nama_kategori' => 'Taman']);
        $provider = User::factory()->employer()->create();

        JobVacancy::factory()->create([
            'id_penyedia' => $provider->getKey(),
            'id_kategori' => $cleaning->getKey(),
            'judul' => 'Bersihkan rumah Bandung',
            'lokasi' => 'Bandung',
        ]);
        JobVacancy::factory()->create([
            'id_penyedia' => $provider->getKey(),
            'id_kategori' => $gardening->getKey(),
            'judul' => 'Rawat taman Bandung',
            'lokasi' => 'Bandung',
        ]);
        JobVacancy::factory()->create([
            'id_penyedia' => $provider->getKey(),
            'id_kategori' => $cleaning->getKey(),
            'judul' => 'Bersihkan rumah Jakarta',
            'lokasi' => 'Jakarta',
        ]);
        JobVacancy::factory()->closed()->create([
            'id_penyedia' => $provider->getKey(),
            'id_kategori' => $cleaning->getKey(),
            'judul' => 'Lowongan ditutup Bandung',
            'lokasi' => 'Bandung',
        ]);

        $response = $this->get(route('jobs.index', [
            'id_kategori' => $cleaning->getKey(),
            'location' => 'Bandung',
        ]));

        $response->assertOk()
            ->assertSeeText('Bersihkan rumah Bandung')
            ->assertDontSeeText('Rawat taman Bandung')
            ->assertDontSeeText('Bersihkan rumah Jakarta')
            ->assertDontSeeText('Lowongan ditutup Bandung');
    }

    public function test_job_search_filters_by_title_location_and_category_independently(): void
    {
        $cleaning = KategoriPekerjaan::factory()->create(['nama_kategori' => 'Kebersihan']);
        $gardening = KategoriPekerjaan::factory()->create(['nama_kategori' => 'Taman']);
        $provider = User::factory()->employer()->create();

        JobVacancy::factory()->create([
            'id_penyedia' => $provider->getKey(),
            'id_kategori' => $cleaning->getKey(),
            'judul' => 'Bersihkan rumah Bandung',
            'lokasi' => 'Bandung',
        ]);
        JobVacancy::factory()->create([
            'id_penyedia' => $provider->getKey(),
            'id_kategori' => $cleaning->getKey(),
            'judul' => 'Bersihkan rumah Jakarta',
            'lokasi' => 'Jakarta',
        ]);
        JobVacancy::factory()->create([
            'id_penyedia' => $provider->getKey(),
            'id_kategori' => $gardening->getKey(),
            'judul' => 'Rawat taman Bandung',
            'lokasi' => 'Bandung',
        ]);

        $this->get(route('jobs.index', ['keyword' => 'Rawat']))
            ->assertOk()
            ->assertSeeText('Rawat taman Bandung')
            ->assertDontSeeText('Bersihkan rumah Bandung')
            ->assertDontSeeText('Bersihkan rumah Jakarta');

        $this->get(route('jobs.index', ['location' => 'Jakarta']))
            ->assertOk()
            ->assertSeeText('Bersihkan rumah Jakarta')
            ->assertDontSeeText('Bersihkan rumah Bandung')
            ->assertDontSeeText('Rawat taman Bandung');

        $this->get(route('jobs.index', ['id_kategori' => $cleaning->getKey()]))
            ->assertOk()
            ->assertSeeText('Bersihkan rumah Bandung')
            ->assertSeeText('Bersihkan rumah Jakarta')
            ->assertDontSeeText('Rawat taman Bandung');
    }

    public function test_inactive_categories_cannot_be_used_as_search_filters(): void
    {
        $category = KategoriPekerjaan::factory()->create(['status_kategori' => 'nonaktif']);

        $this->get(route('jobs.index', ['id_kategori' => $category->getKey()]))
            ->assertSessionHasErrors('id_kategori');
    }

    public function test_landing_page_hides_vacancies_from_suspended_providers(): void
    {
        $provider = User::factory()->employer()->create(['status_akun' => 'ditangguhkan']);
        JobVacancy::factory()->create([
            'id_penyedia' => $provider->getKey(),
            'judul' => 'Lowongan penyedia ditangguhkan',
        ]);

        $this->get(route('welcome'))
            ->assertOk()
            ->assertDontSeeText('Lowongan penyedia ditangguhkan');
    }

    public function test_active_vacancy_from_verified_provider_appears_on_both_public_pages_and_detail(): void
    {
        $provider = User::factory()->employer()->create(['status_akun' => 'aktif']);
        $vacancy = JobVacancy::factory()->create([
            'id_penyedia' => $provider->getKey(),
            'judul' => 'Bersihkan selokan',
        ]);

        $this->get(route('welcome'))
            ->assertOk()
            ->assertSeeText('Bersihkan selokan');
        $this->get(route('jobs.index'))
            ->assertOk()
            ->assertSeeText('Bersihkan selokan');
        $this->get(route('jobs.show', $vacancy->getKey()))
            ->assertOk()
            ->assertSeeText('Bersihkan selokan');
    }

    public function test_closed_and_unverified_provider_vacancies_are_not_public_or_openable(): void
    {
        $pendingProvider = User::factory()->employer()->create([
            'status_akun' => 'menunggu_verifikasi',
        ]);
        $unverifiedVacancy = JobVacancy::factory()->create([
            'id_penyedia' => $pendingProvider->getKey(),
            'judul' => 'Lowongan penyedia belum diverifikasi',
        ]);
        $activeProvider = User::factory()->employer()->create(['status_akun' => 'aktif']);
        $closedVacancy = JobVacancy::factory()->closed()->create([
            'id_penyedia' => $activeProvider->getKey(),
            'judul' => 'Lowongan yang sudah ditutup',
        ]);

        foreach ([route('welcome'), route('jobs.index')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertDontSeeText('Lowongan penyedia belum diverifikasi')
                ->assertDontSeeText('Lowongan yang sudah ditutup');
        }

        $this->get(route('jobs.show', $unverifiedVacancy->getKey()))->assertNotFound();
        $this->get(route('jobs.show', $closedVacancy->getKey()))->assertNotFound();
    }

    public function test_menampilkan_pesan_kosong_jika_lowongan_tidak_ditemukan(): void
    {
        $provider = User::factory()->employer()->create(['status_akun' => 'aktif']);
        JobVacancy::factory()->create([
            'id_penyedia' => $provider->getKey(),
            'judul' => 'Asisten Dapur',
            'lokasi' => 'Tangerang',
        ]);

        $response = $this->get(route('jobs.index', [
            'keyword' => 'Astronot',
            'location' => 'Mars',
        ]));

        $response->assertOk()
            ->assertSee('Lowongan tidak ditemukan');
    }

    public function test_akses_detail_lowongan_tidak_valid_mengembalikan_404(): void
    {
        $response = $this->get(route('jobs.show', 99999));

        $response->assertNotFound();
    }

    public function test_filter_pencarian_berdasarkan_gaji_minimal(): void
    {
        $provider = User::factory()->employer()->create(['status_akun' => 'aktif']);

        JobVacancy::factory()->create([
            'id_penyedia' => $provider->getKey(),
            'judul' => 'Teknisi AC Panggilan',
            'lokasi' => 'Jakarta Barat',
            'upah' => 250000,
        ]);

        JobVacancy::factory()->create([
            'id_penyedia' => $provider->getKey(),
            'judul' => 'Helper Gudang Harian',
            'lokasi' => 'Jakarta Barat',
            'upah' => 90000,
        ]);

        $response = $this->get(route('jobs.index', ['min_salary' => 200000]));

        $response->assertOk()
            ->assertSeeText('Teknisi AC Panggilan')
            ->assertDontSeeText('Helper Gudang Harian');
    }

    public function test_validasi_menolak_input_keyword_terlalu_panjang(): void
    {
        $longKeyword = str_repeat('a', 150);

        $response = $this->get(route('jobs.index', ['keyword' => $longKeyword]));

        $response->assertStatus(302)
            ->assertSessionHasErrors('keyword');
    }

    public function test_validasi_menolak_input_lokasi_terlalu_panjang(): void
    {
        $longLocation = str_repeat('b', 150);

        $response = $this->get(route('jobs.index', ['location' => $longLocation]));

        $response->assertStatus(302)
            ->assertSessionHasErrors('location');
    }

    public function test_pencarian_kata_kunci_mencakup_deskripsi_pekerjaan(): void
    {
        $provider = User::factory()->employer()->create(['status_akun' => 'aktif']);

        JobVacancy::factory()->create([
            'id_penyedia' => $provider->getKey(),
            'judul' => 'Staf Operasional',
            'lokasi' => 'Yogyakarta',
            'deskripsi' => 'Bertanggung jawab menyetrika seragam dan merapikan taplak meja.',
        ]);

        JobVacancy::factory()->create([
            'id_penyedia' => $provider->getKey(),
            'judul' => 'Staf Kasir',
            'lokasi' => 'Yogyakarta',
            'deskripsi' => 'Melayani transaksi kasir restoran.',
        ]);

        $response = $this->get(route('jobs.index', ['keyword' => 'menyetrika']));

        $response->assertOk()
            ->assertSeeText('Staf Operasional')
            ->assertDontSeeText('Staf Kasir');
    }

    public function test_pencarian_dengan_spasi_berlebih_tetap_berhasil(): void
    {
        $provider = User::factory()->employer()->create(['status_akun' => 'aktif']);

        JobVacancy::factory()->create([
            'id_penyedia' => $provider->getKey(),
            'judul' => 'Fotografer Event',
            'lokasi' => 'Surakarta (Solo)',
        ]);

        $response = $this->get(route('jobs.index', [
            'keyword' => '  Fotografer  ',
            'location' => '  Surakarta  ',
        ]));

        $response->assertOk()
            ->assertSeeText('Fotografer Event');
    }

    public function test_pagination_mempertahankan_parameter_pencarian(): void
    {
        $provider = User::factory()->employer()->create(['status_akun' => 'aktif']);
        $category = KategoriPekerjaan::factory()->create();

        for ($i = 1; $i <= 10; $i++) {
            JobVacancy::factory()->create([
                'id_penyedia' => $provider->getKey(),
                'id_kategori' => $category->getKey(),
                'judul' => "Kurir Bandung {$i}",
                'lokasi' => 'Bandung',
            ]);
        }

        $response = $this->get(route('jobs.index', ['location' => 'Bandung']));

        $response->assertOk()
            ->assertSee('location=Bandung');
    }
}
