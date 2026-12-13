<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyM7ServiceToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expectedToken = config('services.simpul_m7.token');
        $providedToken = $request->header('X-Service-Token') ?? $request->bearerToken();

        if (!$providedToken || !hash_equals((string) $expectedToken, (string) $providedToken)) {
            return response()->json([
                'message' => 'Akses ditolak: Token layanan M7 tidak valid atau tidak disertakan.',
            ], 401);
        }

        // Tolak jika request membawa identitas/sesi pengguna cabang biasa
        if ($request->user()) {
            return response()->json([
                'message' => 'Endpoint ini hanya dapat dipanggil menggunakan token layanan M7, bukan token pengguna cabang.',
            ], 403);
        }

        return $next($request);
    }
}