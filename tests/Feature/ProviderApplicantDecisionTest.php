<?php

namespace Tests\Feature;

use App\Models\JobVacancy;
use App\Models\Lamaran;
use App\Models\Ulasan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProviderApplicantDecisionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Create an application belonging to a specific provider.
     *
     * @return array{provider: User, worker: User, vacancy: JobVacancy, lamaran: Lamaran}
     */
    private function makeJobApplication(string $statusLamaran = 'menunggu', ?User $provider = null): array
    {
        $provider ??= User::factory()->employer()->create();
        $worker = User::factory()->create(['role' => 'pencari_kerja']);
        $vacancy = JobVacancy::factory()->create([
            'id_penyedia' => $provider->getKey(),
        ]);
        $lamaran = Lamaran::factory()->create([
            'id_lowongan' => $vacancy->getKey(),
            'id_pencari' => $worker->getKey(),
            'status_lamaran' => $statusLamaran,
            'status_pekerjaan' => 'belum_mulai',
        ]);

        return compact('provider', 'worker', 'vacancy', 'lamaran');
    }

    public function test_provider_can_open_pelamar_saya_page(): void
    {
        $provider = User::factory()->employer()->create();

        $response = $this->actingAs($provider)->get(route('home', ['view' => 'pelamar-saya']));

        $response->assertOk()
            ->assertViewIs('provider.applicants')
            ->assertSee('Pelamar Saya')
            ->assertSee('applicants-accept')
            ->assertSee('applicants-reject');
    }

    public function test_provider_can_open_applicant_detail_page_and_api_detail(): void
    {
        ['provider' => $provider, 'worker' => $worker, 'vacancy' => $vacancy, 'lamaran' => $lamaran] = $this->makeJobApplication();

        $this->actingAs($provider)
            ->get(route('provider.applications.show', $lamaran))
            ->assertOk()
            ->assertViewIs('provider.applicant-detail')
            ->assertSee($worker->nama)
            ->assertSee($vacancy->judul);

        Sanctum::actingAs($provider);
        $this->getJson('/api/penyedia/pelamar-saya/'.$lamaran->getKey())
            ->assertOk()
            ->assertJsonPath('data.id', $lamaran->getKey())
            ->assertJsonPath('data.status', 'menunggu');
    }

    public function test_pending_application_displays_accept_and_reject_buttons_while_processed_hides_them(): void
    {
        ['provider' => $provider, 'lamaran' => $pending] = $this->makeJobApplication('menunggu');
        ['lamaran' => $accepted] = $this->makeJobApplication('diterima', $provider);
        ['lamaran' => $rejected] = $this->makeJobApplication('ditolak', $provider);

        $this->actingAs($provider)
            ->get(route('provider.applications.show', $pending))
            ->assertOk()
            ->assertSee('Terima Pelamar')
            ->assertSee('Tolak Pelamar');

        $this->actingAs($provider)
            ->get(route('provider.applications.show', $accepted))
            ->assertOk()
            ->assertDontSee('Terima Pelamar')
            ->assertDontSee('Tolak Pelamar')
            ->assertSee('tidak dapat diproses ulang');

        $this->actingAs($provider)
            ->get(route('provider.applications.show', $rejected))
            ->assertOk()
            ->assertDontSee('Terima Pelamar')
            ->assertDontSee('Tolak Pelamar');
    }

    public function test_provider_can_accept_pending_applicant_and_persist_diterima_without_completing_work(): void
    {
        ['provider' => $provider, 'lamaran' => $lamaran] = $this->makeJobApplication('menunggu');

        $response = $this->actingAs($provider)
            ->post(route('provider.applications.accept', $lamaran));

        $response->assertRedirect(route('provider.applications.show', $lamaran))
            ->assertSessionHas('status', 'Lamaran pelamar berhasil diterima.');

        $this->assertDatabaseHas('lamaran', [
            'id_lamaran' => $lamaran->getKey(),
            'status_lamaran' => 'diterima',
            'status_pekerjaan' => 'belum_mulai',
        ]);
    }

    public function test_provider_can_reject_pending_applicant_and_persist_ditolak(): void
    {
        ['provider' => $provider, 'lamaran' => $lamaran] = $this->makeJobApplication('menunggu');

        $response = $this->actingAs($provider)
            ->postJson(route('provider.applications.reject', $lamaran));

        $response->assertOk()
            ->assertJsonPath('message', 'Lamaran pelamar berhasil ditolak.')
            ->assertJsonPath('data.status', 'ditolak')
            ->assertJsonPath('data.status_label', 'Ditolak');

        $this->assertDatabaseHas('lamaran', [
            'id_lamaran' => $lamaran->getKey(),
            'status_lamaran' => 'ditolak',
            'status_pekerjaan' => 'belum_mulai',
        ]);
    }

    public function test_summary_counts_update_accurately_after_accept_and_reject(): void
    {
        $provider = User::factory()->employer()->create();
        ['lamaran' => $app1] = $this->makeJobApplication('menunggu', $provider);
        ['lamaran' => $app2] = $this->makeJobApplication('menunggu', $provider);
        $this->makeJobApplication('menunggu', $provider);

        Sanctum::actingAs($provider);
        $this->getJson('/api/penyedia/pelamar-saya')
            ->assertOk()
            ->assertJsonPath('summary', [
                'total' => 3,
                'menunggu' => 3,
                'diterima' => 0,
                'ditolak' => 0,
            ]);

        $this->actingAs($provider, 'web')->postJson(route('provider.applications.accept', $app1))->assertOk();
        $this->actingAs($provider, 'web')->postJson(route('provider.applications.reject', $app2))->assertOk();

        Sanctum::actingAs($provider);
        $this->getJson('/api/penyedia/pelamar-saya')
            ->assertOk()
            ->assertJsonPath('summary', [
                'total' => 3,
                'menunggu' => 1,
                'diterima' => 1,
                'ditolak' => 1,
            ]);
    }

    public function test_already_accepted_or_rejected_applications_cannot_be_reprocessed(): void
    {
        ['provider' => $provider, 'lamaran' => $accepted] = $this->makeJobApplication('diterima');
        ['lamaran' => $rejected] = $this->makeJobApplication('ditolak', $provider);

        $this->actingAs($provider)
            ->post(route('provider.applications.accept', $accepted))
            ->assertSessionHas('error');

        $this->actingAs($provider)
            ->postJson(route('provider.applications.reject', $accepted))
            ->assertUnprocessable();

        $this->actingAs($provider)
            ->post(route('provider.applications.reject', $rejected))
            ->assertSessionHas('error');

        $this->actingAs($provider)
            ->postJson(route('provider.applications.accept', $rejected))
            ->assertUnprocessable();

        $this->assertDatabaseHas('lamaran', [
            'id_lamaran' => $accepted->getKey(),
            'status_lamaran' => 'diterima',
        ]);
        $this->assertDatabaseHas('lamaran', [
            'id_lamaran' => $rejected->getKey(),
            'status_lamaran' => 'ditolak',
        ]);
    }

    public function test_job_seeker_cannot_access_provider_decision_routes(): void
    {
        ['worker' => $worker, 'lamaran' => $lamaran] = $this->makeJobApplication('menunggu');

        $this->actingAs($worker)->get(route('provider.applications.show', $lamaran))->assertForbidden();
        $this->actingAs($worker)->post(route('provider.applications.accept', $lamaran))->assertForbidden();
        $this->actingAs($worker)->post(route('provider.applications.reject', $lamaran))->assertForbidden();

        $this->assertDatabaseHas('lamaran', [
            'id_lamaran' => $lamaran->getKey(),
            'status_lamaran' => 'menunggu',
        ]);
    }

    public function test_provider_cannot_view_or_decide_another_providers_application(): void
    {
        ['lamaran' => $foreignApplication] = $this->makeJobApplication('menunggu');
        $otherProvider = User::factory()->employer()->create();

        $this->actingAs($otherProvider)->get(route('provider.applications.show', $foreignApplication))->assertForbidden();
        $this->actingAs($otherProvider)->post(route('provider.applications.accept', $foreignApplication))->assertForbidden();
        $this->actingAs($otherProvider)->post(route('provider.applications.reject', $foreignApplication))->assertForbidden();

        $this->assertDatabaseHas('lamaran', [
            'id_lamaran' => $foreignApplication->getKey(),
            'status_lamaran' => 'menunggu',
        ]);
    }

    public function test_guest_cannot_access_or_execute_decision_actions(): void
    {
        ['lamaran' => $lamaran] = $this->makeJobApplication('menunggu');

        $this->get(route('provider.applications.show', $lamaran))->assertRedirectToRoute('login');
        $this->post(route('provider.applications.accept', $lamaran))->assertRedirectToRoute('login');
        $this->post(route('provider.applications.reject', $lamaran))->assertRedirectToRoute('login');

        $this->assertDatabaseHas('lamaran', [
            'id_lamaran' => $lamaran->getKey(),
            'status_lamaran' => 'menunggu',
        ]);
    }

    public function test_search_and_status_filter_continue_working_after_decisions(): void
    {
        $provider = User::factory()->employer()->create();
        $workerAccepted = User::factory()->create(['nama' => 'Sari Diterima']);
        $workerRejected = User::factory()->create(['nama' => 'Budi Ditolak']);
        $vacancy = JobVacancy::factory()->create(['id_penyedia' => $provider->getKey(), 'judul' => 'Jaga Toko']);

        $appAccepted = Lamaran::factory()->create([
            'id_lowongan' => $vacancy->getKey(),
            'id_pencari' => $workerAccepted->getKey(),
            'status_lamaran' => 'menunggu',
        ]);
        $appRejected = Lamaran::factory()->create([
            'id_lowongan' => $vacancy->getKey(),
            'id_pencari' => $workerRejected->getKey(),
            'status_lamaran' => 'menunggu',
        ]);

        $this->actingAs($provider)->postJson(route('provider.applications.accept', $appAccepted))->assertOk();
        $this->actingAs($provider)->postJson(route('provider.applications.reject', $appRejected))->assertOk();

        Sanctum::actingAs($provider);
        $this->getJson('/api/penyedia/pelamar-saya?status=diterima&search=Sari')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $appAccepted->getKey())
            ->assertJsonPath('data.0.status', 'diterima');

        $this->getJson('/api/penyedia/pelamar-saya?status=ditolak&search=Budi')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $appRejected->getKey())
            ->assertJsonPath('data.0.status', 'ditolak');
    }

    public function test_us09_review_feature_remains_unaffected_and_integrates_with_accepted_completed_work(): void
    {
        ['provider' => $provider, 'worker' => $worker, 'lamaran' => $lamaran] = $this->makeJobApplication('menunggu');

        // 1. Terima pelamar -> status_pekerjaan masih belum_mulai, sehingga belum bisa diulas
        $this->actingAs($provider)->post(route('provider.applications.accept', $lamaran));

        $this->actingAs($provider)->post(route('ulasan.store'), [
            'id_lamaran' => $lamaran->getKey(),
            'rating' => 5,
            'komentar' => 'Belum selesai tidak boleh masuk ulasan.',
        ])->assertSessionHas('error');

        // 2. Setelah pekerjaan selesai, US-09 dapat membuat ulasan tanpa perubahan apapun
        $lamaran->update(['status_pekerjaan' => 'selesai']);

        $this->actingAs($provider)->post(route('ulasan.store'), [
            'id_lamaran' => $lamaran->getKey(),
            'rating' => 5,
            'komentar' => 'Pekerjaan selesai dengan sangat baik.',
        ])->assertRedirect(route('ulasan.index'));

        $this->assertDatabaseHas('ulasan', [
            'id_lamaran' => $lamaran->getKey(),
            'id_pemberi_ulasan' => $provider->getKey(),
            'id_penerima_ulasan' => $worker->getKey(),
            'rating' => 5,
        ]);
        $this->assertSame(1, Ulasan::count());
    }
}
