<?php

namespace Tests\Feature;

use App\Models\JobVacancy;
use App\Models\Lamaran;
use App\Models\Ulasan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UlasanTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Create an accepted and completed application owned by a provider.
     *
     * @return array{provider: User, worker: User, vacancy: JobVacancy, lamaran: Lamaran}
     */
    private function createCompletedApplication(?User $provider = null, ?User $worker = null): array
    {
        $provider ??= User::factory()->employer()->create();
        $worker ??= User::factory()->create(['role' => 'pencari_kerja']);
        $vacancy = JobVacancy::factory()->create([
            'id_penyedia' => $provider->getKey(),
        ]);
        $lamaran = Lamaran::factory()->create([
            'id_lowongan' => $vacancy->getKey(),
            'id_pencari' => $worker->getKey(),
            'status_lamaran' => 'diterima',
            'status_pekerjaan' => 'selesai',
            'tanggal_selesai' => now(),
        ]);

        return compact('provider', 'worker', 'vacancy', 'lamaran');
    }

    // =========================================================================
    // CREATE TESTS
    // =========================================================================

    public function test_provider_can_open_create_review_form_for_completed_accepted_application(): void
    {
        ['provider' => $provider, 'worker' => $worker, 'vacancy' => $vacancy, 'lamaran' => $lamaran] = $this->createCompletedApplication();

        $response = $this->actingAs($provider)
            ->get(route('ulasan.create', ['lamaran' => $lamaran->getKey()]));

        $response->assertOk()
            ->assertViewIs('ulasan.create')
            ->assertSee($worker->nama)
            ->assertSee($vacancy->judul)
            ->assertSee('Kirim Ulasan');
    }

    public function test_provider_can_create_review_for_completed_accepted_worker(): void
    {
        ['provider' => $provider, 'worker' => $worker, 'lamaran' => $lamaran] = $this->createCompletedApplication();
        $otherUser = User::factory()->create();

        $response = $this->actingAs($provider)->post(route('ulasan.store'), [
            'id_lamaran' => $lamaran->getKey(),
            'id_pemberi_ulasan' => $otherUser->getKey(),
            'id_penerima_ulasan' => $otherUser->getKey(),
            'rating' => 5,
            'komentar' => 'Pekerjaan selesai tepat waktu dan hasilnya sangat rapi.',
        ]);

        $response->assertRedirect(route('ulasan.index'))
            ->assertSessionHas('status', 'Ulasan pekerja berhasil disimpan.');

        $this->assertDatabaseHas('ulasan', [
            'id_lamaran' => $lamaran->getKey(),
            'id_pemberi_ulasan' => $provider->getKey(),
            'id_penerima_ulasan' => $worker->getKey(),
            'rating' => 5,
            'komentar' => 'Pekerjaan selesai tepat waktu dan hasilnya sangat rapi.',
        ]);
    }

    public function test_store_rejects_empty_rating(): void
    {
        ['provider' => $provider, 'lamaran' => $lamaran] = $this->createCompletedApplication();

        $response = $this->actingAs($provider)
            ->from(route('ulasan.create', ['lamaran' => $lamaran->getKey()]))
            ->post(route('ulasan.store'), [
                'id_lamaran' => $lamaran->getKey(),
                'rating' => '',
                'komentar' => 'Pekerja datang tepat waktu dan ramah.',
            ]);

        $response->assertSessionHasErrors(['rating']);
        $this->assertDatabaseCount('ulasan', 0);
    }

    public function test_store_rejects_rating_below_one(): void
    {
        ['provider' => $provider, 'lamaran' => $lamaran] = $this->createCompletedApplication();

        $response = $this->actingAs($provider)->post(route('ulasan.store'), [
            'id_lamaran' => $lamaran->getKey(),
            'rating' => 0,
            'komentar' => 'Pekerja cukup baik dalam menjalankan tugas.',
        ]);

        $response->assertSessionHasErrors(['rating']);
        $this->assertDatabaseCount('ulasan', 0);
    }

    public function test_store_rejects_rating_above_five(): void
    {
        ['provider' => $provider, 'lamaran' => $lamaran] = $this->createCompletedApplication();

        $response = $this->actingAs($provider)->post(route('ulasan.store'), [
            'id_lamaran' => $lamaran->getKey(),
            'rating' => 6,
            'komentar' => 'Pekerjaan diselesaikan dengan sangat memuaskan.',
        ]);

        $response->assertSessionHasErrors(['rating']);
        $this->assertDatabaseCount('ulasan', 0);
    }

    public function test_store_rejects_empty_or_whitespace_comment(): void
    {
        ['provider' => $provider, 'lamaran' => $lamaran] = $this->createCompletedApplication();

        $response = $this->actingAs($provider)->post(route('ulasan.store'), [
            'id_lamaran' => $lamaran->getKey(),
            'rating' => 4,
            'komentar' => '     ',
        ]);

        $response->assertSessionHasErrors(['komentar']);
        $this->assertDatabaseCount('ulasan', 0);
    }

    public function test_store_rejects_comment_shorter_than_minimum_or_too_long(): void
    {
        ['provider' => $provider, 'lamaran' => $lamaran] = $this->createCompletedApplication();

        $this->actingAs($provider)->post(route('ulasan.store'), [
            'id_lamaran' => $lamaran->getKey(),
            'rating' => 4,
            'komentar' => 'Baik',
        ])->assertSessionHasErrors(['komentar']);

        $this->actingAs($provider)->post(route('ulasan.store'), [
            'id_lamaran' => $lamaran->getKey(),
            'rating' => 4,
            'komentar' => str_repeat('a', 1001),
        ])->assertSessionHasErrors(['komentar']);

        $this->assertDatabaseCount('ulasan', 0);
    }

    public function test_provider_cannot_review_incomplete_work(): void
    {
        $provider = User::factory()->employer()->create();
        $vacancy = JobVacancy::factory()->create(['id_penyedia' => $provider->getKey()]);

        foreach (['belum_mulai', 'berlangsung', 'dibatalkan'] as $workStatus) {
            $lamaran = Lamaran::factory()->create([
                'id_lowongan' => $vacancy->getKey(),
                'status_lamaran' => 'diterima',
                'status_pekerjaan' => $workStatus,
            ]);

            $response = $this->actingAs($provider)->post(route('ulasan.store'), [
                'id_lamaran' => $lamaran->getKey(),
                'rating' => 5,
                'komentar' => 'Mencoba mengulas pekerjaan yang belum selesai.',
            ]);

            $response->assertSessionHas('error');
        }

        $this->assertDatabaseCount('ulasan', 0);
    }

    public function test_provider_cannot_review_unaccepted_application(): void
    {
        $provider = User::factory()->employer()->create();
        $vacancy = JobVacancy::factory()->create(['id_penyedia' => $provider->getKey()]);

        foreach (['menunggu', 'ditolak'] as $appStatus) {
            $lamaran = Lamaran::factory()->create([
                'id_lowongan' => $vacancy->getKey(),
                'status_lamaran' => $appStatus,
                'status_pekerjaan' => 'selesai',
            ]);

            $response = $this->actingAs($provider)->post(route('ulasan.store'), [
                'id_lamaran' => $lamaran->getKey(),
                'rating' => 4,
                'komentar' => 'Mencoba mengulas lamaran yang belum diterima.',
            ]);

            $response->assertSessionHas('error');
        }

        $this->assertDatabaseCount('ulasan', 0);
    }

    public function test_provider_cannot_review_worker_on_another_providers_vacancy(): void
    {
        ['lamaran' => $foreignApplication] = $this->createCompletedApplication();
        $intruderProvider = User::factory()->employer()->create();

        $this->actingAs($intruderProvider)
            ->get(route('ulasan.create', ['lamaran' => $foreignApplication->getKey()]))
            ->assertForbidden();

        $this->actingAs($intruderProvider)
            ->post(route('ulasan.store'), [
                'id_lamaran' => $foreignApplication->getKey(),
                'rating' => 5,
                'komentar' => 'Ulasan tidak sah pada lowongan penyedia lain.',
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('ulasan', 0);
    }

    public function test_duplicate_review_for_same_application_is_rejected(): void
    {
        ['provider' => $provider, 'worker' => $worker, 'lamaran' => $lamaran] = $this->createCompletedApplication();

        Ulasan::factory()->create([
            'id_lamaran' => $lamaran->getKey(),
            'id_pemberi_ulasan' => $provider->getKey(),
            'id_penerima_ulasan' => $worker->getKey(),
            'rating' => 5,
            'komentar' => 'Ulasan pertama yang sudah tersimpan sebelumnya.',
        ]);

        $response = $this->actingAs($provider)->post(route('ulasan.store'), [
            'id_lamaran' => $lamaran->getKey(),
            'rating' => 2,
            'komentar' => 'Mencoba mengirim ulasan kedua untuk lamaran sama.',
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseCount('ulasan', 1);
    }

    // =========================================================================
    // READ TESTS
    // =========================================================================

    public function test_provider_can_view_their_own_reviews_list_and_pending_workers(): void
    {
        ['provider' => $provider, 'worker' => $reviewedWorker, 'vacancy' => $reviewedVacancy, 'lamaran' => $reviewedApp] = $this->createCompletedApplication();

        Ulasan::factory()->create([
            'id_lamaran' => $reviewedApp->getKey(),
            'id_pemberi_ulasan' => $provider->getKey(),
            'id_penerima_ulasan' => $reviewedWorker->getKey(),
            'rating' => 5,
            'komentar' => 'Kinerja pekerja sangat baik dan bertanggung jawab.',
        ]);

        $pendingWorker = User::factory()->create(['role' => 'pencari_kerja', 'nama' => 'Rina Pekerja Selesai']);
        $this->createCompletedApplication($provider, $pendingWorker);

        ['worker' => $otherWorker, 'lamaran' => $otherApp] = $this->createCompletedApplication();
        Ulasan::factory()->create([
            'id_lamaran' => $otherApp->getKey(),
            'id_pemberi_ulasan' => $otherApp->lowongan->id_penyedia,
            'id_penerima_ulasan' => $otherWorker->getKey(),
            'komentar' => 'Komentar rahasia milik penyedia lain.',
        ]);

        $response = $this->actingAs($provider)->get(route('ulasan.index'));

        $response->assertOk()
            ->assertViewIs('ulasan.index')
            ->assertSee($reviewedWorker->nama)
            ->assertSee($reviewedVacancy->judul)
            ->assertSee('Kinerja pekerja sangat baik dan bertanggung jawab.')
            ->assertSee('Rina Pekerja Selesai')
            ->assertDontSee('Komentar rahasia milik penyedia lain.');
    }

    public function test_provider_can_view_detail_of_their_own_review(): void
    {
        ['provider' => $provider, 'worker' => $worker, 'vacancy' => $vacancy, 'lamaran' => $lamaran] = $this->createCompletedApplication();

        $ulasan = Ulasan::factory()->create([
            'id_lamaran' => $lamaran->getKey(),
            'id_pemberi_ulasan' => $provider->getKey(),
            'id_penerima_ulasan' => $worker->getKey(),
            'rating' => 4,
            'komentar' => 'Pekerjaan selesai dengan komunikasi yang jelas.',
        ]);

        $response = $this->actingAs($provider)->get(route('ulasan.show', $ulasan));

        $response->assertOk()
            ->assertViewIs('ulasan.show')
            ->assertSee($worker->nama)
            ->assertSee($vacancy->judul)
            ->assertSee('4 dari 5 bintang')
            ->assertSee('Pekerjaan selesai dengan komunikasi yang jelas.');
    }

    public function test_provider_cannot_view_detail_of_another_providers_review(): void
    {
        $ulasan = Ulasan::factory()->create();
        $otherProvider = User::factory()->employer()->create();

        $this->actingAs($otherProvider)
            ->get(route('ulasan.show', $ulasan))
            ->assertForbidden();
    }

    public function test_worker_can_view_received_reviews_in_readonly_mode(): void
    {
        $provider = User::factory()->employer()->create(['nama' => 'Pak Hendra', 'nama_usaha' => 'Toko Berkah']);
        $worker = User::factory()->create(['role' => 'pencari_kerja']);
        ['vacancy' => $vacancy, 'lamaran' => $lamaran] = $this->createCompletedApplication($provider, $worker);

        $ulasan = Ulasan::factory()->create([
            'id_lamaran' => $lamaran->getKey(),
            'id_pemberi_ulasan' => $provider->getKey(),
            'id_penerima_ulasan' => $worker->getKey(),
            'rating' => 5,
            'komentar' => 'Sangat cekatan membantu merapikan gudang.',
        ]);

        $response = $this->actingAs($worker)->get(route('seeker.reviews.index'));

        $response->assertOk()
            ->assertViewIs('ulasan.received')
            ->assertSee('Toko Berkah')
            ->assertSee($vacancy->judul)
            ->assertSee('Sangat cekatan membantu merapikan gudang.')
            ->assertDontSee(route('ulasan.edit', $ulasan))
            ->assertDontSee(route('ulasan.destroy', $ulasan));
    }

    public function test_worker_cannot_view_reviews_belonging_to_other_workers(): void
    {
        $workerA = User::factory()->create(['role' => 'pencari_kerja']);
        $workerB = User::factory()->create(['role' => 'pencari_kerja']);
        ['provider' => $provider, 'lamaran' => $lamaranB] = $this->createCompletedApplication(null, $workerB);

        Ulasan::factory()->create([
            'id_lamaran' => $lamaranB->getKey(),
            'id_pemberi_ulasan' => $provider->getKey(),
            'id_penerima_ulasan' => $workerB->getKey(),
            'komentar' => 'Ulasan khusus untuk pekerja B saja.',
        ]);

        $response = $this->actingAs($workerA)->get(route('seeker.reviews.index'));

        $response->assertOk()
            ->assertDontSee('Ulasan khusus untuk pekerja B saja.')
            ->assertSee('Belum ada ulasan yang diterima');
    }

    // =========================================================================
    // UPDATE TESTS
    // =========================================================================

    public function test_provider_can_open_edit_form_and_update_their_own_review(): void
    {
        ['provider' => $provider, 'worker' => $worker, 'lamaran' => $lamaran] = $this->createCompletedApplication();

        $ulasan = Ulasan::factory()->create([
            'id_lamaran' => $lamaran->getKey(),
            'id_pemberi_ulasan' => $provider->getKey(),
            'id_penerima_ulasan' => $worker->getKey(),
            'rating' => 3,
            'komentar' => 'Komentar awal sebelum diperbarui.',
        ]);

        $this->actingAs($provider)
            ->get(route('ulasan.edit', $ulasan))
            ->assertOk()
            ->assertViewIs('ulasan.edit')
            ->assertSee('Komentar awal sebelum diperbarui.');

        $response = $this->actingAs($provider)->put(route('ulasan.update', $ulasan), [
            'rating' => 5,
            'komentar' => 'Setelah dicek ulang, hasil kerjanya sangat memuaskan.',
        ]);

        $response->assertRedirect(route('ulasan.show', $ulasan))
            ->assertSessionHas('status', 'Ulasan berhasil diperbarui.');

        $this->assertDatabaseHas('ulasan', [
            'id_ulasan' => $ulasan->getKey(),
            'rating' => 5,
            'komentar' => 'Setelah dicek ulang, hasil kerjanya sangat memuaskan.',
        ]);
    }

    public function test_another_provider_cannot_edit_or_update_review(): void
    {
        $ulasan = Ulasan::factory()->create([
            'rating' => 4,
            'komentar' => 'Ulasan asli yang harus tetap terlindungi.',
        ]);
        $otherProvider = User::factory()->employer()->create();

        $this->actingAs($otherProvider)
            ->get(route('ulasan.edit', $ulasan))
            ->assertForbidden();

        $this->actingAs($otherProvider)
            ->put(route('ulasan.update', $ulasan), [
                'rating' => 1,
                'komentar' => 'Percobaan perusakan ulasan milik penyedia lain.',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('ulasan', [
            'id_ulasan' => $ulasan->getKey(),
            'rating' => 4,
            'komentar' => 'Ulasan asli yang harus tetap terlindungi.',
        ]);
    }

    public function test_update_rejects_invalid_rating(): void
    {
        ['provider' => $provider, 'worker' => $worker, 'lamaran' => $lamaran] = $this->createCompletedApplication();

        $ulasan = Ulasan::factory()->create([
            'id_lamaran' => $lamaran->getKey(),
            'id_pemberi_ulasan' => $provider->getKey(),
            'id_penerima_ulasan' => $worker->getKey(),
            'rating' => 4,
            'komentar' => 'Komentar valid awal.',
        ]);

        foreach (['', 0, 6] as $invalidRating) {
            $this->actingAs($provider)
                ->put(route('ulasan.update', $ulasan), [
                    'rating' => $invalidRating,
                    'komentar' => 'Komentar valid tetap terisi.',
                ])
                ->assertSessionHasErrors(['rating']);
        }

        $this->assertDatabaseHas('ulasan', [
            'id_ulasan' => $ulasan->getKey(),
            'rating' => 4,
        ]);
    }

    public function test_update_rejects_invalid_comment(): void
    {
        ['provider' => $provider, 'worker' => $worker, 'lamaran' => $lamaran] = $this->createCompletedApplication();

        $ulasan = Ulasan::factory()->create([
            'id_lamaran' => $lamaran->getKey(),
            'id_pemberi_ulasan' => $provider->getKey(),
            'id_penerima_ulasan' => $worker->getKey(),
            'rating' => 4,
            'komentar' => 'Komentar awal tetap aman.',
        ]);

        foreach (['', '   ', 'Oke', str_repeat('z', 1001)] as $invalidComment) {
            $this->actingAs($provider)
                ->put(route('ulasan.update', $ulasan), [
                    'rating' => 5,
                    'komentar' => $invalidComment,
                ])
                ->assertSessionHasErrors(['komentar']);
        }

        $this->assertDatabaseHas('ulasan', [
            'id_ulasan' => $ulasan->getKey(),
            'komentar' => 'Komentar awal tetap aman.',
        ]);
    }

    // =========================================================================
    // DELETE TESTS
    // =========================================================================

    public function test_provider_can_delete_their_own_review_without_deleting_related_records(): void
    {
        ['provider' => $provider, 'worker' => $worker, 'vacancy' => $vacancy, 'lamaran' => $lamaran] = $this->createCompletedApplication();

        $ulasan = Ulasan::factory()->create([
            'id_lamaran' => $lamaran->getKey(),
            'id_pemberi_ulasan' => $provider->getKey(),
            'id_penerima_ulasan' => $worker->getKey(),
        ]);

        $response = $this->actingAs($provider)->delete(route('ulasan.destroy', $ulasan));

        $response->assertRedirect(route('ulasan.index'))
            ->assertSessionHas('status', 'Ulasan berhasil dihapus.');

        $this->assertDatabaseMissing('ulasan', ['id_ulasan' => $ulasan->getKey()]);
        $this->assertDatabaseHas('lamaran', ['id_lamaran' => $lamaran->getKey()]);
        $this->assertDatabaseHas('lowongan', ['id_lowongan' => $vacancy->getKey()]);
        $this->assertDatabaseHas('pengguna', ['id_pengguna' => $worker->getKey()]);
        $this->assertDatabaseHas('pengguna', ['id_pengguna' => $provider->getKey()]);
    }

    public function test_another_provider_cannot_delete_review(): void
    {
        $ulasan = Ulasan::factory()->create();
        $otherProvider = User::factory()->employer()->create();

        $this->actingAs($otherProvider)
            ->delete(route('ulasan.destroy', $ulasan))
            ->assertForbidden();

        $this->assertDatabaseHas('ulasan', ['id_ulasan' => $ulasan->getKey()]);
    }

    // =========================================================================
    // AUTHENTICATION & ROLE AUTHORIZATION TESTS
    // =========================================================================

    public function test_guest_cannot_access_any_review_routes(): void
    {
        $ulasan = Ulasan::factory()->create();

        $this->get(route('ulasan.index'))->assertRedirectToRoute('login');
        $this->get(route('ulasan.create'))->assertRedirectToRoute('login');
        $this->post(route('ulasan.store'), [])->assertRedirectToRoute('login');
        $this->get(route('ulasan.show', $ulasan))->assertRedirectToRoute('login');
        $this->get(route('ulasan.edit', $ulasan))->assertRedirectToRoute('login');
        $this->put(route('ulasan.update', $ulasan), [])->assertRedirectToRoute('login');
        $this->delete(route('ulasan.destroy', $ulasan))->assertRedirectToRoute('login');
        $this->get(route('seeker.reviews.index'))->assertRedirectToRoute('login');
    }

    public function test_worker_cannot_access_provider_review_crud_routes(): void
    {
        $worker = User::factory()->create(['role' => 'pencari_kerja']);
        $ulasan = Ulasan::factory()->create(['id_penerima_ulasan' => $worker->getKey()]);

        $this->actingAs($worker)->get(route('ulasan.index'))->assertForbidden();
        $this->actingAs($worker)->get(route('ulasan.create'))->assertForbidden();
        $this->actingAs($worker)->post(route('ulasan.store'), [
            'id_lamaran' => $ulasan->id_lamaran,
            'rating' => 5,
            'komentar' => 'Pekerja mencoba mengakses route create penyedia.',
        ])->assertForbidden();
        $this->actingAs($worker)->get(route('ulasan.show', $ulasan))->assertForbidden();
        $this->actingAs($worker)->get(route('ulasan.edit', $ulasan))->assertForbidden();
        $this->actingAs($worker)->put(route('ulasan.update', $ulasan), [
            'rating' => 1,
            'komentar' => 'Pekerja mencoba mengubah ulasan sendiri.',
        ])->assertForbidden();
        $this->actingAs($worker)->delete(route('ulasan.destroy', $ulasan))->assertForbidden();

        $this->assertDatabaseHas('ulasan', ['id_ulasan' => $ulasan->getKey()]);
    }

    public function test_provider_cannot_access_worker_received_reviews_route(): void
    {
        $provider = User::factory()->employer()->create();

        $this->actingAs($provider)->get(route('seeker.reviews.index'))->assertForbidden();
    }
}
