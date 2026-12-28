<?php

namespace Tests\Feature;

use App\Models\JobVacancy;
use App\Models\Lamaran;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SeekerWorkTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_for_reading_and_writing(): void
    {
        $this->get(route('seeker.work.index'))->assertRedirectToRoute('login');
        $this->patch(route('seeker.work.update', 1), ['status_pekerjaan' => 'berlangsung'])
            ->assertRedirectToRoute('login');
    }

    #[TestWith(['penyedia_pekerjaan'])]
    #[TestWith(['admin'])]
    public function test_other_roles_cannot_read_or_update_work(string $role): void
    {
        $application = Lamaran::factory()->create(['status_lamaran' => 'diterima']);
        $this->actingAs(User::factory()->create(['role' => $role]));

        $this->get(route('seeker.work.index'))->assertForbidden();
        $this->patch(route('seeker.work.update', $application), ['status_pekerjaan' => 'berlangsung'])->assertForbidden();
        $this->assertDatabaseHas('lamaran', ['id_lamaran' => $application->getKey(), 'status_pekerjaan' => 'belum_mulai']);
    }

    public function test_suspended_sessions_cannot_read_or_update_work(): void
    {
        $user = User::factory()->create(['status_akun' => 'ditangguhkan']);
        $application = Lamaran::factory()->for($user, 'pencari')->create(['status_lamaran' => 'diterima']);
        $this->actingAs($user);

        $this->get(route('seeker.work.index'))->assertForbidden();
        $this->patch(route('seeker.work.update', $application), ['status_pekerjaan' => 'berlangsung'])->assertForbidden();
        $this->assertDatabaseHas('lamaran', ['id_lamaran' => $application->getKey(), 'status_pekerjaan' => 'belum_mulai']);
    }

    public function test_seeker_can_open_empty_page_and_reach_it_from_existing_navigation(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('jobs.index'))->assertOk()->assertSee(route('seeker.work.index'));
        $this->get(route('seeker.applications'))->assertOk()->assertSee(route('seeker.work.index'));
        $this->get(route('seeker.work.index'))->assertOk()->assertViewIs('seeker.work')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('Belum ada pekerjaan aktif.')->assertSee('Belum ada riwayat pekerjaan.')
            ->assertSeeInOrder(['href="'.route('seeker.work.index').'"', 'aria-current="page"', 'Pekerjaan Saya'], false);
    }

    public function test_only_accepted_applications_owned_by_the_seeker_are_shown(): void
    {
        $user = User::factory()->create();
        $provider = User::factory()->employer()->create(['nama' => 'Penyedia Rumah Bersih']);
        $vacancy = JobVacancy::factory()->for($provider, 'employer')->create([
            'judul' => 'Rapikan Ruang Tamu', 'lokasi' => 'Bandung', 'upah' => '80000.50',
            'waktu_pekerjaan' => '2026-12-12 08:00:00',
        ]);
        $own = Lamaran::factory()->for($user, 'pencari')->for($vacancy, 'lowongan')->create(['status_lamaran' => 'diterima']);
        $hidden = [];
        foreach (['menunggu', 'ditolak', 'ditarik'] as $status) {
            $hidden[] = Lamaran::factory()->for($user, 'pencari')->create(['status_lamaran' => $status]);
        }
        foreach ([null, 'belum_mulai', 'selesai'] as $status) {
            $hidden[] = Lamaran::factory()->create(['status_lamaran' => 'diterima', 'status_pekerjaan' => $status]);
        }

        $response = $this->actingAs($user)->get(route('seeker.work.index', ['id_pencari' => $hidden[0]->id_pencari]))
            ->assertOk()->assertSee('Rapikan Ruang Tamu')->assertSee('Penyedia Rumah Bersih')
            ->assertSee('Bandung')->assertSee('Rp 80.000,50')->assertSee('12/12/2026 08:00')
            ->assertViewHas('active', fn (LengthAwarePaginator $items): bool => $items->modelKeys() === [$own->getKey()])
            ->assertViewHas('history', fn (LengthAwarePaginator $items): bool => $items->isEmpty());

        foreach ($hidden as $application) {
            $response->assertDontSee('id="work-row-'.$application->getKey().'"', false);
        }
    }

    public function test_terminal_work_is_retained_in_history_and_unknown_status_is_read_only(): void
    {
        $user = User::factory()->create();
        $completed = Lamaran::factory()->for($user, 'pencari')->create(['status_lamaran' => 'diterima', 'status_pekerjaan' => 'selesai']);
        $cancelled = Lamaran::factory()->for($user, 'pencari')->create(['status_lamaran' => 'diterima', 'status_pekerjaan' => 'dibatalkan']);
        $unknown = Lamaran::factory()->for($user, 'pencari')->create(['status_lamaran' => 'diterima', 'status_pekerjaan' => 'status_lama']);

        $this->actingAs($user)->get(route('seeker.work.index'))->assertOk()
            ->assertViewHas('active', fn (LengthAwarePaginator $items): bool => $items->modelKeys() === [$unknown->getKey()])
            ->assertViewHas('history', fn (LengthAwarePaginator $items): bool => $items->total() === 2)
            ->assertSee('Selesai')->assertSee('Dibatalkan')->assertSee('Status belum dikenali')
            ->assertDontSee('action="'.route('seeker.work.update', $completed).'"', false)
            ->assertDontSee('action="'.route('seeker.work.update', $cancelled).'"', false)
            ->assertDontSee('action="'.route('seeker.work.update', $unknown).'"', false);
        $this->assertDatabaseCount('lamaran', 3);
    }

    #[TestWith(['belum_mulai'])]
    #[TestWith([null])]
    public function test_starting_work_persists_timestamps_and_ignores_untrusted_fields(?string $initialStatus): void
    {
        $this->travelTo(now()->setDate(2026, 12, 10)->setTime(9, 0));
        $application = Lamaran::factory()->create(['status_lamaran' => 'diterima', 'status_pekerjaan' => $initialStatus]);
        $this->actingAs($application->pencari);

        $this->patch(route('seeker.work.update', $application), [
            'status_pekerjaan' => 'berlangsung', 'status_lamaran' => 'ditolak',
            'id_pencari' => 999, 'id_lowongan' => 999, 'tanggal_mulai' => '2000-01-01', 'tanggal_selesai' => '2000-01-01',
        ])->assertRedirectToRoute('seeker.work.index')->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Status pekerjaan berhasil diperbarui.');

        $this->assertDatabaseHas('lamaran', [
            'id_lamaran' => $application->getKey(), 'id_pencari' => $application->id_pencari,
            'id_lowongan' => $application->id_lowongan, 'status_lamaran' => 'diterima',
            'status_pekerjaan' => 'berlangsung', 'tanggal_mulai' => '2026-12-10 09:00:00', 'tanggal_selesai' => null,
        ]);
        $this->get(route('seeker.work.index'))->assertOk()->assertSee('Sedang Dikerjakan')->assertSee('Tandai Selesai');
        $this->get(route('seeker.work.index'))->assertOk()->assertSee('Sedang Dikerjakan');
    }

    public function test_confirmed_completion_moves_work_to_history_without_changing_the_application_or_vacancy(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 10)->setTime(11, 0));
        $application = Lamaran::factory()->create([
            'status_lamaran' => 'diterima', 'status_pekerjaan' => 'berlangsung', 'tanggal_mulai' => '2026-12-10 09:00:00',
        ]);
        $this->actingAs($application->pencari);

        $this->patch(route('seeker.work.update', $application), ['status_pekerjaan' => 'selesai', 'konfirmasi_selesai' => '1'])
            ->assertRedirectToRoute('seeker.work.index')->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertDatabaseHas('lamaran', [
            'id_lamaran' => $application->getKey(), 'status_lamaran' => 'diterima', 'status_pekerjaan' => 'selesai',
            'tanggal_mulai' => '2026-12-10 09:00:00', 'tanggal_selesai' => '2026-12-10 11:00:00',
        ]);
        $this->assertDatabaseHas('lowongan', ['id_lowongan' => $application->id_lowongan, 'status_lowongan' => 'aktif']);
        $this->get(route('seeker.work.index'))->assertOk()
            ->assertViewHas('active', fn (LengthAwarePaginator $items): bool => $items->isEmpty())
            ->assertViewHas('history', fn (LengthAwarePaginator $items): bool => $items->modelKeys() === [$application->getKey()])
            ->assertSee('Pekerjaan selesai')->assertDontSee('Tandai Selesai');
        $this->getJson('/api/pencari/lamaran-saya')->assertOk()
            ->assertJsonPath('history.data.0.status_pekerjaan', 'selesai')
            ->assertJsonPath('history.data.0.status_lamaran', 'diterima');
    }

    #[TestWith([null])]
    #[TestWith(['0'])]
    public function test_completion_requires_explicit_confirmation(?string $confirmation): void
    {
        $application = Lamaran::factory()->create(['status_lamaran' => 'diterima', 'status_pekerjaan' => 'berlangsung']);

        $this->actingAs($application->pencari)->from(route('seeker.work.index'))
            ->patch(route('seeker.work.update', $application), ['status_pekerjaan' => 'selesai', 'konfirmasi_selesai' => $confirmation])
            ->assertRedirectToRoute('seeker.work.index')
            ->assertSessionHasErrors(['konfirmasi_selesai' => 'Konfirmasikan bahwa pekerjaan sudah selesai.']);

        $this->assertDatabaseHas('lamaran', ['id_lamaran' => $application->getKey(), 'status_pekerjaan' => 'berlangsung', 'tanggal_selesai' => null]);
    }

    #[TestWith(['belum_mulai', 'selesai'])]
    #[TestWith(['berlangsung', 'berlangsung'])]
    #[TestWith(['selesai', 'berlangsung'])]
    #[TestWith(['dibatalkan', 'berlangsung'])]
    #[TestWith(['status_lama', 'berlangsung'])]
    public function test_invalid_transitions_are_rejected_without_changing_stored_status(string $current, string $target): void
    {
        $application = Lamaran::factory()->create(['status_lamaran' => 'diterima', 'status_pekerjaan' => $current]);

        $this->actingAs($application->pencari)->patchJson(route('seeker.work.update', $application), [
            'status_pekerjaan' => $target, 'konfirmasi_selesai' => '1',
        ])->assertUnprocessable()->assertJsonValidationErrors('status_pekerjaan')
            ->assertJsonPath('errors.status_pekerjaan.0', 'Perubahan status tidak diizinkan. Muat ulang halaman dan ikuti urutan pengerjaan.');

        $this->assertDatabaseHas('lamaran', ['id_lamaran' => $application->getKey(), 'status_pekerjaan' => $current, 'tanggal_mulai' => null, 'tanggal_selesai' => null]);
    }

    /** @param array{status_pekerjaan?: string|list<string>} $payload */
    #[TestWith([[], 'Pilih status pekerjaan yang ingin diperbarui.'])]
    #[TestWith([['status_pekerjaan' => 'diterima'], 'Status pekerjaan tidak valid.'])]
    #[TestWith([['status_pekerjaan' => 'belum_mulai'], 'Status pekerjaan tidak valid.'])]
    #[TestWith([['status_pekerjaan' => ['berlangsung']], 'Status pekerjaan tidak valid.'])]
    public function test_invalid_status_input_returns_422(array $payload, string $message): void
    {
        $application = Lamaran::factory()->create(['status_lamaran' => 'diterima']);

        $this->actingAs($application->pencari)->patchJson(route('seeker.work.update', $application), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('status_pekerjaan')
            ->assertJsonPath('errors.status_pekerjaan.0', $message);

        $this->assertDatabaseHas('lamaran', ['id_lamaran' => $application->getKey(), 'status_pekerjaan' => 'belum_mulai']);
    }

    public function test_another_seekers_work_cannot_be_updated_even_with_a_spoofed_owner(): void
    {
        $application = Lamaran::factory()->create(['status_lamaran' => 'diterima']);

        $this->actingAs(User::factory()->create())->patchJson(route('seeker.work.update', $application), [
            'status_pekerjaan' => 'berlangsung', 'id_pencari' => $application->id_pencari,
        ])->assertNotFound();

        $this->assertDatabaseHas('lamaran', ['id_lamaran' => $application->getKey(), 'status_pekerjaan' => 'belum_mulai']);
    }

    #[TestWith(['menunggu'])]
    #[TestWith(['ditolak'])]
    #[TestWith(['ditarik'])]
    public function test_unaccepted_applications_cannot_be_started(string $status): void
    {
        $application = Lamaran::factory()->create(['status_lamaran' => $status]);

        $this->actingAs($application->pencari)->patchJson(route('seeker.work.update', $application), ['status_pekerjaan' => 'berlangsung'])->assertNotFound();

        $this->assertDatabaseHas('lamaran', ['id_lamaran' => $application->getKey(), 'status_lamaran' => $status, 'status_pekerjaan' => 'belum_mulai']);
    }

    public function test_pagination_is_independent_and_clamps_to_the_last_page(): void
    {
        $user = User::factory()->create();
        Lamaran::factory()->count(16)->for($user, 'pencari')->create(['status_lamaran' => 'diterima']);
        Lamaran::factory()->count(16)->for($user, 'pencari')->create(['status_lamaran' => 'diterima', 'status_pekerjaan' => 'selesai']);

        $this->actingAs($user)->get(route('seeker.work.index', ['active_page' => 2]))->assertOk()
            ->assertViewHas('active', fn (LengthAwarePaginator $items): bool => $items->count() === 1 && $items->currentPage() === 2)
            ->assertViewHas('history', fn (LengthAwarePaginator $items): bool => $items->count() === 15 && $items->currentPage() === 1);
        $this->get(route('seeker.work.index', ['active_page' => 999, 'history_page' => 2]))->assertOk()
            ->assertViewHas('active', fn (LengthAwarePaginator $items): bool => $items->count() === 1 && $items->currentPage() === 2)
            ->assertViewHas('history', fn (LengthAwarePaginator $items): bool => $items->count() === 1 && $items->currentPage() === 2);
    }

    #[TestWith(['active_page', '0'])]
    #[TestWith(['history_page', 'abc'])]
    public function test_invalid_pagination_returns_422(string $field, string $value): void
    {
        $this->actingAs(User::factory()->create())->getJson(route('seeker.work.index', [$field => $value]))
            ->assertUnprocessable()->assertJsonValidationErrors($field);
    }

    public function test_optional_fields_and_user_content_render_safely(): void
    {
        $provider = User::factory()->employer()->create(['nama' => '<script>provider()</script>', 'nama_usaha' => null]);
        $vacancy = JobVacancy::factory()->for($provider, 'employer')->create([
            'judul' => '<script>job()</script>', 'lokasi' => '<script>location()</script>', 'upah' => 0, 'waktu_pekerjaan' => null,
        ]);
        $application = Lamaran::factory()->for($vacancy, 'lowongan')->create(['status_lamaran' => 'diterima', 'status_pekerjaan' => null]);

        $this->actingAs($application->pencari)->get(route('seeker.work.index'))->assertOk()
            ->assertSee('<script>provider()</script>')->assertDontSee('<script>provider()</script>', false)
            ->assertSee('<script>job()</script>')->assertDontSee('<script>job()</script>', false)
            ->assertSee('<script>location()</script>')->assertDontSee('<script>location()</script>', false)
            ->assertSee('Rp 0,00')->assertSee('Jadwal belum tersedia')->assertSee('Belum Dimulai');
    }

    public function test_a_database_read_failure_shows_a_retry_message_instead_of_an_empty_list(): void
    {
        $user = User::factory()->create();
        Schema::drop('lamaran');

        $this->actingAs($user)->get(route('seeker.work.index'))->assertServiceUnavailable()
            ->assertSee('Data pekerjaan belum dapat dimuat. Silakan coba lagi.')->assertSee('Coba lagi')
            ->assertDontSee('Belum ada pekerjaan aktif.');
    }

    public function test_a_concurrent_status_change_is_not_overwritten(): void
    {
        $application = Lamaran::factory()->create(['status_lamaran' => 'diterima']);
        $changed = false;
        DB::listen(function (QueryExecuted $query) use ($application, &$changed): void {
            if (! $changed && str_starts_with($query->sql, 'select') && str_contains($query->sql, 'from "lamaran"')) {
                $changed = true;
                DB::table('lamaran')->where('id_lamaran', $application->getKey())->update(['status_pekerjaan' => 'dibatalkan']);
            }
        });

        $this->actingAs($application->pencari)->patch(route('seeker.work.update', $application), ['status_pekerjaan' => 'berlangsung'])
            ->assertRedirectToRoute('seeker.work.index')
            ->assertSessionHas('error', 'Data pekerjaan telah berubah. Periksa status terbaru sebelum mencoba lagi.');

        $this->assertDatabaseHas('lamaran', ['id_lamaran' => $application->getKey(), 'status_pekerjaan' => 'dibatalkan', 'tanggal_mulai' => null]);
    }

    public function test_a_database_write_failure_shows_a_safe_error_and_preserves_work(): void
    {
        $application = Lamaran::factory()->create(['status_lamaran' => 'diterima']);
        DB::unprepared('CREATE TRIGGER reject_work_update BEFORE UPDATE ON lamaran BEGIN SELECT RAISE(ABORT, "simulated write failure"); END');

        $this->actingAs($application->pencari)->patch(route('seeker.work.update', $application), ['status_pekerjaan' => 'berlangsung'])
            ->assertRedirectToRoute('seeker.work.index')
            ->assertSessionHas('error', 'Status pekerjaan gagal disimpan. Silakan coba lagi.');

        $this->assertDatabaseHas('lamaran', ['id_lamaran' => $application->getKey(), 'status_pekerjaan' => 'belum_mulai', 'tanggal_mulai' => null]);
    }
}
