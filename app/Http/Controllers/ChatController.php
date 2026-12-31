<?php

namespace App\Http\Controllers;

use App\Models\JobVacancy;
use App\Models\Percakapan;
use App\Models\Pesan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ChatController extends Controller
{
    /**
     * Menampilkan daftar percakapan pengguna dan ruang obrolan aktif (AC-01).
     */
    public function index(Request $request): View|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $userId = (int) $user->getKey();
        $search = trim((string) $request->query('search', ''));

        $query = Percakapan::query()
            ->with([
                'lowongan:id_lowongan,id_penyedia,judul,lokasi,upah,waktu_pekerjaan,status_lowongan',
                'pencari:id_pengguna,nama,username,foto_profil,role',
                'penyedia:id_pengguna,nama,username,foto_profil,role',
                'pesanTerakhir',
            ])
            ->where(function ($q) use ($userId): void {
                $q->where('id_pencari', $userId)
                    ->orWhere('id_penyedia', $userId);
            });

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->whereHas('lowongan', function ($lq) use ($search): void {
                    $lq->where('judul', 'like', "%{$search}%");
                })->orWhereHas('pencari', function ($pq) use ($search): void {
                    $pq->where('nama', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%");
                })->orWhereHas('penyedia', function ($pq) use ($search): void {
                    $pq->where('nama', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%");
                });
            });
        }

        $conversations = $query->get()
            ->sortByDesc(function (Percakapan $percakapan): int {
                $lastTime = $percakapan->pesanTerakhir?->waktu_kirim ?? $percakapan->dibuat_pada;

                return $lastTime ? $lastTime->getTimestamp() : 0;
            })
            ->values();

        $activeConversation = null;
        $requestedId = $request->query('percakapan');

        if ($requestedId !== null && $requestedId !== '') {
            $candidate = Percakapan::with([
                'lowongan:id_lowongan,id_penyedia,judul,lokasi,upah,waktu_pekerjaan,status_lowongan',
                'pencari:id_pengguna,nama,username,foto_profil,role',
                'penyedia:id_pengguna,nama,username,foto_profil,role',
            ])->find((int) $requestedId);

            if (! $candidate) {
                abort(404, 'Percakapan tidak ditemukan.');
            }

            if (! $candidate->melibatkanPengguna($user)) {
                abort(403, 'Anda tidak memiliki akses ke percakapan ini.');
            }

            $activeConversation = $candidate;
        } else {
            $activeConversation = $conversations->first();
        }

        $messages = collect();
        if ($activeConversation instanceof Percakapan) {
            $messages = $this->visibleMessagesQuery($activeConversation, $user)
                ->with('pengirim:id_pengguna,nama,username')
                ->get();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'conversations' => $conversations,
                'active_conversation' => $activeConversation,
                'messages' => $messages,
            ]);
        }

        return view('chat.index', [
            'user' => $user,
            'conversations' => $conversations,
            'activeConversation' => $activeConversation,
            'messages' => $messages,
            'search' => $search,
        ]);
    }

    /**
     * Memulai percakapan baru atau membuka percakapan yang sudah ada (AC-02).
     */
    public function start(Request $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'id_lowongan' => ['required', 'integer', 'exists:lowongan,id_lowongan'],
            'id_pencari' => ['nullable', 'integer', 'exists:pengguna,id_pengguna'],
        ]);

        $lowongan = JobVacancy::findOrFail((int) $validated['id_lowongan']);
        $idPenyedia = (int) $lowongan->id_penyedia;

        if ($user->role === 'pencari_kerja') {
            $idPencari = (int) $user->getKey();
        } elseif ($user->role === 'penyedia_pekerjaan') {
            if ((int) $user->getKey() !== $idPenyedia) {
                abort(403, 'Anda hanya dapat memulai percakapan untuk lowongan Anda sendiri.');
            }

            if (empty($validated['id_pencari'])) {
                return back()->with('error', 'Pelamar tujuan wajib dipilih.');
            }

            $idPencari = (int) $validated['id_pencari'];
        } else {
            abort(403, 'Peran Anda tidak diizinkan memulai percakapan.');
        }

        if ($idPencari === $idPenyedia) {
            abort(422, 'Tidak dapat memulai percakapan dengan diri sendiri.');
        }

        $percakapan = Percakapan::firstOrCreate([
            'id_lowongan' => (int) $lowongan->id_lowongan,
            'id_pencari' => $idPencari,
            'id_penyedia' => $idPenyedia,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $percakapan->wasRecentlyCreated
                    ? 'Percakapan baru berhasil dibuat.'
                    : 'Membuka percakapan yang sudah ada.',
                'data' => $percakapan,
            ], $percakapan->wasRecentlyCreated ? 201 : 200);
        }

        return redirect()->route('chat.index', [
            'percakapan' => $percakapan->id_percakapan,
        ]);
    }

    /**
     * Mengambil daftar pesan dalam percakapan secara berurutan (AC-03).
     */
    public function messages(Request $request, Percakapan $percakapan): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $percakapan->melibatkanPengguna($user)) {
            abort(403, 'Anda tidak memiliki akses ke percakapan ini.');
        }

        $messages = $this->visibleMessagesQuery($percakapan, $user)
            ->with('pengirim:id_pengguna,nama,username')
            ->get()
            ->map(fn (Pesan $pesan): array => $this->formatMessage($pesan, $user));

        return response()->json([
            'data' => $messages,
        ]);
    }

    /**
     * Mengirim pesan baru dalam percakapan (AC-03).
     */
    public function storeMessage(Request $request, Percakapan $percakapan): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $percakapan->melibatkanPengguna($user)) {
            abort(403, 'Anda tidak memiliki akses ke percakapan ini.');
        }

        $validated = $request->validate([
            'isi_pesan' => ['required', 'string', 'max:2000'],
        ], [
            'isi_pesan.required' => 'Pesan tidak boleh kosong.',
            'isi_pesan.max' => 'Pesan maksimal 2000 karakter.',
        ]);

        $isiPesan = trim($validated['isi_pesan']);
        if ($isiPesan === '') {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Pesan tidak boleh kosong.',
                ], 422);
            }

            return back()->withErrors(['isi_pesan' => 'Pesan tidak boleh kosong.']);
        }

        $pesan = $percakapan->pesan()->create([
            'id_pengirim' => (int) $user->getKey(),
            'isi_pesan' => $isiPesan,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Pesan berhasil dikirim.',
                'data' => $this->formatMessage($pesan, $user),
            ], 201);
        }

        return redirect()->route('chat.index', [
            'percakapan' => $percakapan->id_percakapan,
        ]);
    }

    /**
     * Mengedit pesan milik pengirim di dalam percakapan.
     */
    public function updateMessage(Request $request, Percakapan $percakapan, Pesan $pesan): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $percakapan->melibatkanPengguna($user) || (int) $pesan->id_percakapan !== (int) $percakapan->id_percakapan) {
            abort(403, 'Anda tidak memiliki akses ke pesan ini.');
        }

        if ((int) $pesan->id_pengirim !== (int) $user->getKey()) {
            abort(403, 'Anda hanya dapat mengedit pesan yang Anda kirim sendiri.');
        }

        if ($pesan->dihapus_semua) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Pesan yang sudah dihapus untuk semua orang tidak dapat diedit.',
                ], 422);
            }

            return back()->with('error', 'Pesan yang sudah dihapus untuk semua orang tidak dapat diedit.');
        }

        $validated = $request->validate([
            'isi_pesan' => ['required', 'string', 'max:2000'],
        ], [
            'isi_pesan.required' => 'Pesan tidak boleh kosong.',
            'isi_pesan.max' => 'Pesan maksimal 2000 karakter.',
        ]);

        $isiPesan = trim($validated['isi_pesan']);
        if ($isiPesan === '') {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Pesan tidak boleh kosong.',
                ], 422);
            }

            return back()->withErrors(['isi_pesan' => 'Pesan tidak boleh kosong.']);
        }

        $pesan->update([
            'isi_pesan' => $isiPesan,
            'diedit_pada' => now(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Pesan berhasil diperbarui.',
                'data' => $this->formatMessage($pesan->fresh(), $user),
            ]);
        }

        return redirect()->route('chat.index', [
            'percakapan' => $percakapan->id_percakapan,
        ]);
    }

    /**
     * Menghapus pesan untuk pengguna sendiri atau untuk semua orang.
     */
    public function destroyMessage(Request $request, Percakapan $percakapan, Pesan $pesan): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $percakapan->melibatkanPengguna($user) || (int) $pesan->id_percakapan !== (int) $percakapan->id_percakapan) {
            abort(403, 'Anda tidak memiliki akses ke pesan ini.');
        }

        $validated = $request->validate([
            'mode' => ['required', Rule::in(['me', 'everyone'])],
        ]);

        if ($validated['mode'] === 'everyone') {
            if ((int) $pesan->id_pengirim !== (int) $user->getKey()) {
                abort(403, 'Hanya pengirim yang dapat menghapus pesan untuk semua orang.');
            }

            $pesan->update([
                'dihapus_semua' => true,
                'isi_pesan' => 'Pesan ini telah dihapus',
            ]);
        } else {
            if ((int) $user->getKey() === (int) $percakapan->id_pencari) {
                $pesan->update(['dihapus_untuk_pencari' => true]);
            } else {
                $pesan->update(['dihapus_untuk_penyedia' => true]);
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $validated['mode'] === 'everyone'
                    ? 'Pesan dihapus untuk semua orang.'
                    : 'Pesan dihapus untuk Anda.',
                'mode' => $validated['mode'],
                'data' => $this->formatMessage($pesan->fresh(), $user),
            ]);
        }

        return redirect()->route('chat.index', [
            'percakapan' => $percakapan->id_percakapan,
        ]);
    }

    /**
     * Query pesan yang tidak disembunyikan oleh pengguna saat ini.
     */
    private function visibleMessagesQuery(Percakapan $percakapan, User $user): Builder
    {
        $query = $percakapan->pesan()->getQuery();

        if ((int) $user->getKey() === (int) $percakapan->id_pencari) {
            return $query->where('dihapus_untuk_pencari', false);
        }

        return $query->where('dihapus_untuk_penyedia', false);
    }

    /**
     * Format data pesan untuk respons JSON.
     *
     * @return array<string, mixed>
     */
    private function formatMessage(Pesan $pesan, User $user): array
    {
        $userId = (int) $user->getKey();

        return [
            'id_pesan' => $pesan->id_pesan,
            'id_percakapan' => $pesan->id_percakapan,
            'id_pengirim' => $pesan->id_pengirim,
            'nama_pengirim' => $pesan->pengirim?->nama ?? $pesan->pengirim?->username ?? 'Pengguna',
            'isi_pesan' => $pesan->isi_pesan,
            'waktu_kirim' => $pesan->waktu_kirim?->toIso8601String(),
            'waktu_format' => $pesan->waktu_kirim?->format('H.i') ?? now()->format('H.i'),
            'tanggal_label' => $pesan->waktu_kirim?->translatedFormat('d F Y') ?? now()->translatedFormat('d F Y'),
            'diedit' => $pesan->diedit_pada !== null && ! $pesan->dihapus_semua,
            'dihapus_semua' => (bool) $pesan->dihapus_semua,
            'is_mine' => (int) $pesan->id_pengirim === $userId,
        ];
    }
}
