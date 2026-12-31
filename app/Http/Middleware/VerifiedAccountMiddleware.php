<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifiedAccountMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'message' => 'Silakan login terlebih dahulu.',
            ], 401);
        }

        if ($user->status_akun !== 'aktif') {
            $message = $this->inactiveAccountMessage($user->status_akun);
            $expectsJson = $request->expectsJson() || $request->is('api/*');

            if (! $expectsJson) {
                return redirect()
                    ->route('employer.vacancies.index')
                    ->with('error', $message);
            }

            return response()->json([
                'message' => $message,
                'status_akun' => $user->status_akun,
            ], 403);
        }

        return $next($request);
    }

    private function inactiveAccountMessage(string $status): string
    {
        return match ($status) {
            'belum_lengkap' => 'Lengkapi biodata Anda sebelum mengelola lowongan pekerjaan.',
            'menunggu_verifikasi' => 'Akun Anda masih menunggu verifikasi Admin. Pengelolaan lowongan tersedia setelah akun aktif.',
            'ditolak' => 'Akun Anda ditolak oleh Admin. Hubungi Admin sebelum mengelola lowongan.',
            'ditangguhkan' => 'Akun Anda sedang ditangguhkan dan tidak dapat mengelola lowongan.',
            default => 'Hanya akun Penyedia Pekerjaan yang aktif yang dapat mengelola lowongan.',
        };
    }
}
