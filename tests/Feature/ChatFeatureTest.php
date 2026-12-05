<?php

namespace Tests\Feature;

use App\Models\JobVacancy;
use App\Models\Percakapan;
use App\Models\Pesan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_ac01_menampilkan_daftar_percakapan_pengguna_dengan_pesan_terakhir(): void
    {
        $pencari = User::factory()->create(['role' => 'pencari_kerja', 'nama' => 'Ahmad Fauzi']);
        $penyedia = User::factory()->employer()->create(['nama' => 'Budi Santoso']);
        $penggunaLain = User::factory()->create(['role' => 'pencari_kerja', 'nama' => 'Pengguna Lain']);

        $lowongan = JobVacancy::factory()->create([
            'id_penyedia' => $penyedia->id_pengguna,
            'judul' => 'Bersihkan halaman',
        ]);

        $percakapanMilikUser = Percakapan::create([
            'id_lowongan' => $lowongan->id_lowongan,
            'id_pencari' => $pencari->id_pengguna,
            'id_penyedia' => $penyedia->id_pengguna,
        ]);

        Pesan::create([
            'id_percakapan' => $percakapanMilikUser->id_percakapan,
            'id_pengirim' => $penyedia->id_pengguna,
            'isi_pesan' => 'Halo, besok bisa mulai jam 8 pagi?',
        ]);

        $percakapanOrangLain = Percakapan::create([
            'id_lowongan' => $lowongan->id_lowongan,
            'id_pencari' => $penggunaLain->id_pengguna,
            'id_penyedia' => $penyedia->id_pengguna,
        ]);

        Pesan::create([
            'id_percakapan' => $percakapanOrangLain->id_percakapan,
            'id_pengirim' => $penggunaLain->id_pengguna,
            'isi_pesan' => 'Pesan rahasia orang lain',
        ]);

        $response = $this->actingAs($pencari)->get(route('chat.index'));

        $response->assertOk();
        $response->assertSee('Budi Santoso');
        $response->assertSee('Bersihkan halaman');
        $response->assertSee('Halo, besok bisa mulai jam 8 pagi?');
        $response->assertDontSee('Pesan rahasia orang lain');
    }

    public function test_ac02_memulai_percakapan_baru_dan_membuka_percakapan_yang_sudah_ada_tanpa_duplikat(): void
    {
        $pencari = User::factory()->create(['role' => 'pencari_kerja']);
        $penyedia = User::factory()->employer()->create();
        $lowongan = JobVacancy::factory()->create(['id_penyedia' => $penyedia->id_pengguna]);

        // Pertama kali memulai percakapan -> membuat record baru
        $firstResponse = $this->actingAs($pencari)->post(route('chat.start'), [
            'id_lowongan' => $lowongan->id_lowongan,
        ]);

        $percakapan = Percakapan::first();
        $this->assertNotNull($percakapan);
        $firstResponse->assertRedirect(route('chat.index', ['percakapan' => $percakapan->id_percakapan]));
        $this->assertDatabaseCount('percakapan', 1);

        // Kedua kali memulai percakapan dengan pengguna dan lowongan yang sama -> membuka yang sudah ada
        $secondResponse = $this->actingAs($pencari)->post(route('chat.start'), [
            'id_lowongan' => $lowongan->id_lowongan,
        ]);

        $secondResponse->assertRedirect(route('chat.index', ['percakapan' => $percakapan->id_percakapan]));
        $this->assertDatabaseCount('percakapan', 1);
    }

    public function test_ac03_mengirim_dan_menampilkan_pesan_sesuai_urutan_waktu(): void
    {
        $pencari = User::factory()->create(['role' => 'pencari_kerja']);
        $penyedia = User::factory()->employer()->create();
        $pihakKetiga = User::factory()->create(['role' => 'pencari_kerja']);
        $lowongan = JobVacancy::factory()->create(['id_penyedia' => $penyedia->id_pengguna]);

        $percakapan = Percakapan::create([
            'id_lowongan' => $lowongan->id_lowongan,
            'id_pencari' => $pencari->id_pengguna,
            'id_penyedia' => $penyedia->id_pengguna,
        ]);

        $this->actingAs($pencari)
            ->post(route('chat.messages.store', $percakapan->id_percakapan), [
                'isi_pesan' => 'Pesan pertama dari pencari kerja',
            ])
            ->assertRedirect(route('chat.index', ['percakapan' => $percakapan->id_percakapan]));

        $this->actingAs($penyedia)
            ->postJson(route('chat.messages.store', $percakapan->id_percakapan), [
                'isi_pesan' => 'Balasan kedua dari pemberi kerja',
            ])
            ->assertCreated()
            ->assertJsonPath('data.isi_pesan', 'Balasan kedua dari pemberi kerja');

        $this->assertDatabaseCount('pesan', 2);

        $messagesResponse = $this->actingAs($pencari)
            ->getJson(route('chat.messages', $percakapan->id_percakapan))
            ->assertOk();

        $messagesResponse->assertJsonPath('data.0.isi_pesan', 'Pesan pertama dari pencari kerja');
        $messagesResponse->assertJsonPath('data.1.isi_pesan', 'Balasan kedua dari pemberi kerja');

        // Pengguna yang bukan peserta percakapan ditolak
        $this->actingAs($pihakKetiga)
            ->post(route('chat.messages.store', $percakapan->id_percakapan), [
                'isi_pesan' => 'Penyusup',
            ])
            ->assertForbidden();
    }

    public function test_pengirim_dapat_mengedit_pesan_dan_penerima_tidak_boleh(): void
    {
        $pencari = User::factory()->create(['role' => 'pencari_kerja']);
        $penyedia = User::factory()->employer()->create();
        $lowongan = JobVacancy::factory()->create(['id_penyedia' => $penyedia->id_pengguna]);

        $percakapan = Percakapan::create([
            'id_lowongan' => $lowongan->id_lowongan,
            'id_pencari' => $pencari->id_pengguna,
            'id_penyedia' => $penyedia->id_pengguna,
        ]);

        $pesan = Pesan::create([
            'id_percakapan' => $percakapan->id_percakapan,
            'id_pengirim' => $pencari->id_pengguna,
            'isi_pesan' => 'Pesan awal sebelum diedit',
        ]);

        $this->actingAs($pencari)
            ->patchJson(route('chat.messages.update', [$percakapan->id_percakapan, $pesan->id_pesan]), [
                'isi_pesan' => 'Pesan sudah diperbaiki',
            ])
            ->assertOk()
            ->assertJsonPath('data.isi_pesan', 'Pesan sudah diperbaiki')
            ->assertJsonPath('data.diedit', true);

        $this->assertNotNull($pesan->fresh()->diedit_pada);

        $this->actingAs($penyedia)
            ->patchJson(route('chat.messages.update', [$percakapan->id_percakapan, $pesan->id_pesan]), [
                'isi_pesan' => 'Edit paksa dari penerima',
            ])
            ->assertForbidden();
    }

    public function test_hapus_pesan_untuk_saya_dan_hapus_untuk_semua_orang(): void
    {
        $pencari = User::factory()->create(['role' => 'pencari_kerja']);
        $penyedia = User::factory()->employer()->create();
        $lowongan = JobVacancy::factory()->create(['id_penyedia' => $penyedia->id_pengguna]);

        $percakapan = Percakapan::create([
            'id_lowongan' => $lowongan->id_lowongan,
            'id_pencari' => $pencari->id_pengguna,
            'id_penyedia' => $penyedia->id_pengguna,
        ]);

        $pesanUntukSaya = Pesan::create([
            'id_percakapan' => $percakapan->id_percakapan,
            'id_pengirim' => $pencari->id_pengguna,
            'isi_pesan' => 'Hapus untuk saya saja',
        ]);

        $pesanUntukSemua = Pesan::create([
            'id_percakapan' => $percakapan->id_percakapan,
            'id_pengirim' => $pencari->id_pengguna,
            'isi_pesan' => 'Hapus untuk semua orang',
        ]);

        // 1. Hapus untuk saya oleh pencari -> hilang di pencari, tetap ada di penyedia
        $this->actingAs($pencari)
            ->deleteJson(route('chat.messages.destroy', [$percakapan->id_percakapan, $pesanUntukSaya->id_pesan]), [
                'mode' => 'me',
            ])
            ->assertOk();

        $this->actingAs($pencari)
            ->getJson(route('chat.messages', $percakapan->id_percakapan))
            ->assertOk()
            ->assertJsonMissing(['isi_pesan' => 'Hapus untuk saya saja']);

        $this->actingAs($penyedia)
            ->getJson(route('chat.messages', $percakapan->id_percakapan))
            ->assertOk()
            ->assertJsonFragment(['isi_pesan' => 'Hapus untuk saya saja']);

        // 2. Penerima tidak boleh menghapus untuk semua orang
        $this->actingAs($penyedia)
            ->deleteJson(route('chat.messages.destroy', [$percakapan->id_percakapan, $pesanUntukSemua->id_pesan]), [
                'mode' => 'everyone',
            ])
            ->assertForbidden();

        // 3. Pengirim menghapus untuk semua orang -> berubah menjadi "Pesan ini telah dihapus" bagi kedua pihak
        $this->actingAs($pencari)
            ->deleteJson(route('chat.messages.destroy', [$percakapan->id_percakapan, $pesanUntukSemua->id_pesan]), [
                'mode' => 'everyone',
            ])
            ->assertOk()
            ->assertJsonPath('data.dihapus_semua', true)
            ->assertJsonPath('data.isi_pesan', 'Pesan ini telah dihapus');

        $this->actingAs($penyedia)
            ->getJson(route('chat.messages', $percakapan->id_percakapan))
            ->assertOk()
            ->assertJsonFragment(['isi_pesan' => 'Pesan ini telah dihapus']);
    }
}
