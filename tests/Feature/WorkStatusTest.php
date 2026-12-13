<?php

namespace Tests\Feature;

use App\Models\JobVacancy;
use App\Models\Lamaran;
use App\Models\Ulasan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkStatusTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Create a job application owned by a provider with configurable statuses.
     *
     * @return array{provider: User, worker: User, vacancy: JobVacancy, lamaran: Lamaran}
     */
    private function makeApplication(
        string $statusLamaran = 'diterima',
        string $statusPekerjaan = 'berlangsung',
        ?User $provider = null,
    ): array {
        $provider ??= User::factory()->employer()->create();
        $worker = User::factory()->create(['role' => 'pencari_kerja']);
        $vacancy = JobVacancy::factory()->create([
            'id_penyedia' => $provider->getKey(),
        ]);
        $lamaran = Lamaran::factory()->create([
            'id_lowongan' => $vacancy->getKey(),
            'id_pencari' => $worker->getKey(),
            'status_lamaran' => $statusLamaran,
            'status_pekerjaan' => $statusPekerjaan,
        ]);

        return compact('provider', 'worker', 'vacancy', 'lamaran');
    }

    public function test_provider_can_open_accepted_applicant_detail_and_see_work_status(): void
    {
        ['provider' => $provider, 'lamaran' => $belumMulai] = $this->makeApplication('diterima', 'belum_mulai');
        ['lamaran' => $berlangsung] = $this->makeApplication('diterima', 'berlangsung', $provider);
        ['lamaran' => $selesai] = $this->makeApplication('diterima', 'selesai', $provider);

        $this->actingAs($provider)
            ->get(route('provider.applications.show', $belumMulai))
            ->assertOk()
            ->assertSee('Informasi Status Pekerjaan')
            ->assertSee('Pekerjaan: Belum Mulai')
            ->assertSee('Mulai Pekerjaan')
            ->assertDontSee('Tandai Pekerjaan Selesai');

        $this->actingAs($provider)
            ->get(route('provider.applications.show', $berlangsung))
            ->assertOk()
            ->assertSee('Pekerjaan: Berlangsung')
            ->assertSee('Tandai Pekerjaan Selesai');

        $this->actingAs($provider)
            ->get(route('provider.applications.show', $selesai))
            ->assertOk()
            ->assertSee('Pekerjaan: Selesai')
            ->assertDontSee('Tandai Pekerjaan Selesai')
            ->assertDontSee('Mulai Pekerjaan');
    }

    public function test_provider_can_start_accepted_belum_mulai_work_and_then_complete_it(): void
    {
        ['provider' => $provider, 'lamaran' => $lamaran] = $this->makeApplication('diterima', 'belum_mulai');

        $this->actingAs($provider)
            ->post(route('provider.applications.work.start', $lamaran))
            ->assertRedirect(route('provider.applications.show', $lamaran))
            ->assertSessionHas('status', 'Status pekerjaan berhasil diperbarui menjadi berlangsung.');

        $this->assertDatabaseHas('lamaran', [
            'id_lamaran' => $lamaran->getKey(),
            'status_lamaran' => 'diterima',
            'status_pekerjaan' => 'berlangsung',
        ]);
        $this->assertNotNull($lamaran->fresh()->tanggal_mulai);

        $this->actingAs($provider)
            ->post(route('provider.applications.work.complete', $lamaran))
            ->assertRedirect(route('provider.applications.show', $lamaran))
            ->assertSessionHas('status', 'Status pekerjaan berhasil diperbarui menjadi selesai.');

        $fresh = $lamaran->fresh();
        $this->assertSame('selesai', $fresh->status_pekerjaan);
        $this->assertSame('diterima', $fresh->status_lamaran);
        $this->assertNotNull($fresh->tanggal_selesai);
    }

    public function test_provider_can_complete_ongoing_work_via_json_and_preserve_accepted_status(): void
    {
        ['provider' => $provider, 'lamaran' => $lamaran] = $this->makeApplication('diterima', 'berlangsung');

        $response = $this->actingAs($provider)
            ->postJson(route('provider.applications.work.complete', $lamaran));

        $response->assertOk()
            ->assertJsonPath('message', 'Status pekerjaan berhasil diperbarui menjadi selesai.')
            ->assertJsonPath('data.status', 'diterima')
            ->assertJsonPath('data.status_pekerjaan', 'selesai')
            ->assertJsonPath('data.status_pekerjaan_label', 'Selesai');

        $this->assertDatabaseHas('lamaran', [
            'id_lamaran' => $lamaran->getKey(),
            'status_lamaran' => 'diterima',
            'status_pekerjaan' => 'selesai',
        ]);
    }

    public function test_completed_work_cannot_be_reprocessed(): void
    {
        ['provider' => $provider, 'lamaran' => $lamaran] = $this->makeApplication('diterima', 'selesai');

        $this->actingAs($provider)
            ->post(route('provider.applications.work.complete', $lamaran))
            ->assertSessionHas('error');

        $this->actingAs($provider)
            ->postJson(route('provider.applications.work.complete', $lamaran))
            ->assertUnprocessable();

        $this->actingAs($provider)
            ->postJson(route('provider.applications.work.start', $lamaran))
            ->assertUnprocessable();

        $this->assertDatabaseHas('lamaran', [
            'id_lamaran' => $lamaran->getKey(),
            'status_lamaran' => 'diterima',
            'status_pekerjaan' => 'selesai',
        ]);
    }

    public function test_belum_mulai_work_cannot_jump_directly_to_selesai(): void
    {
        ['provider' => $provider, 'lamaran' => $lamaran] = $this->makeApplication('diterima', 'belum_mulai');

        $this->actingAs($provider)
            ->post(route('provider.applications.work.complete', $lamaran))
            ->assertSessionHas('error');

        $this->actingAs($provider)
            ->postJson(route('provider.applications.work.complete', $lamaran))
            ->assertUnprocessable();

        $this->assertDatabaseHas('lamaran', [
            'id_lamaran' => $lamaran->getKey(),
            'status_pekerjaan' => 'belum_mulai',
        ]);
    }

    public function test_pending_and_rejected_applications_cannot_be_started_or_completed(): void
    {
        ['provider' => $provider, 'lamaran' => $pending] = $this->makeApplication('menunggu', 'berlangsung');
        ['lamaran' => $rejected] = $this->makeApplication('ditolak', 'berlangsung', $provider);

        foreach ([$pending, $rejected] as $application) {
            $this->actingAs($provider)
                ->postJson(route('provider.applications.work.start', $application))
                ->assertUnprocessable();

            $this->actingAs($provider)
                ->postJson(route('provider.applications.work.complete', $application))
                ->assertUnprocessable();

            $this->assertDatabaseHas('lamaran', [
                'id_lamaran' => $application->getKey(),
                'status_pekerjaan' => 'berlangsung',
            ]);
        }
    }

    public function test_cancelled_work_cannot_be_marked_as_completed(): void
    {
        ['provider' => $provider, 'lamaran' => $cancelled] = $this->makeApplication('diterima', 'dibatalkan');

        $this->actingAs($provider)
            ->get(route('provider.applications.show', $cancelled))
            ->assertOk()
            ->assertSee('Pekerjaan: Dibatalkan')
            ->assertDontSee('Tandai Pekerjaan Selesai');

        $this->actingAs($provider)
            ->postJson(route('provider.applications.work.complete', $cancelled))
            ->assertUnprocessable();

        $this->actingAs($provider)
            ->postJson(route('provider.applications.work.start', $cancelled))
            ->assertUnprocessable();

        $this->assertDatabaseHas('lamaran', [
            'id_lamaran' => $cancelled->getKey(),
            'status_pekerjaan' => 'dibatalkan',
        ]);
    }

    public function test_job_seeker_cannot_access_work_status_endpoints(): void
    {
        ['worker' => $worker, 'lamaran' => $lamaran] = $this->makeApplication('diterima', 'berlangsung');

        $this->actingAs($worker)
            ->post(route('provider.applications.work.start', $lamaran))
            ->assertForbidden();

        $this->actingAs($worker)
            ->post(route('provider.applications.work.complete', $lamaran))
            ->assertForbidden();

        $this->assertDatabaseHas('lamaran', [
            'id_lamaran' => $lamaran->getKey(),
            'status_pekerjaan' => 'berlangsung',
        ]);
    }

    public function test_another_provider_cannot_update_work_status_for_foreign_vacancy(): void
    {
        ['lamaran' => $foreignApplication] = $this->makeApplication('diterima', 'berlangsung');
        $otherProvider = User::factory()->employer()->create();

        $this->actingAs($otherProvider)
            ->post(route('provider.applications.work.start', $foreignApplication))
            ->assertForbidden();

        $this->actingAs($otherProvider)
            ->post(route('provider.applications.work.complete', $foreignApplication))
            ->assertForbidden();

        $this->assertDatabaseHas('lamaran', [
            'id_lamaran' => $foreignApplication->getKey(),
            'status_pekerjaan' => 'berlangsung',
        ]);
    }

    public function test_guest_cannot_update_work_status(): void
    {
        ['lamaran' => $lamaran] = $this->makeApplication('diterima', 'berlangsung');

        $this->post(route('provider.applications.work.start', $lamaran))
            ->assertRedirectToRoute('login');

        $this->post(route('provider.applications.work.complete', $lamaran))
            ->assertRedirectToRoute('login');

        $this->assertDatabaseHas('lamaran', [
            'id_lamaran' => $lamaran->getKey(),
            'status_pekerjaan' => 'berlangsung',
        ]);
    }

    public function test_completed_work_via_us11_unlocks_us09_review_submission(): void
    {
        ['provider' => $provider, 'worker' => $worker, 'lamaran' => $lamaran] = $this->makeApplication('diterima', 'belum_mulai');

        // Sebelum selesai: US-09 belum mengizinkan ulasan
        $this->actingAs($provider)
            ->get(route('ulasan.create', ['lamaran' => $lamaran->getKey()]))
            ->assertRedirect(route('ulasan.index'))
            ->assertSessionHas('error');

        // Mulai lalu selesaikan pekerjaan via US-11
        $this->actingAs($provider)->post(route('provider.applications.work.start', $lamaran))->assertRedirect();
        $this->actingAs($provider)->post(route('provider.applications.work.complete', $lamaran))->assertRedirect();

        // Sekarang lamaran memenuhi syarat US-09 dan muncul pada form ulasan
        $this->actingAs($provider)
            ->get(route('ulasan.create', ['lamaran' => $lamaran->getKey()]))
            ->assertOk()
            ->assertViewIs('ulasan.create')
            ->assertSee($worker->nama);

        $this->actingAs($provider)
            ->post(route('ulasan.store'), [
                'id_lamaran' => $lamaran->getKey(),
                'rating' => 5,
                'komentar' => 'Tugas jastip selesai tepat waktu dan memuaskan.',
            ])
            ->assertRedirect(route('ulasan.index'))
            ->assertSessionHas('status', 'Ulasan pekerja berhasil disimpan.');

        $this->assertDatabaseHas('ulasan', [
            'id_lamaran' => $lamaran->getKey(),
            'id_pemberi_ulasan' => $provider->getKey(),
            'id_penerima_ulasan' => $worker->getKey(),
            'rating' => 5,
        ]);
        $this->assertSame(1, Ulasan::count());
    }
}

