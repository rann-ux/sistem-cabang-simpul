<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSimpulRole
{
    public function handle(Request $request, Closure $next, string ...$allowedRoles): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'message' => 'Unauthorized: Token atau sesi autentikasi tidak ditemukan.',
            ], 401);
        }

        // Ambil role dari relasi karyawan atau kolom role pada user
        $role = strtolower((string) (
            $user->karyawan->peran
            ?? $user->karyawan->role
            ?? $user->peran
            ?? $user->role
            ?? ''
        ));

        if (!in_array($role, array_map('strtolower', $allowedRoles), true)) {
            return response()->json([
                'message' => 'Forbidden: Peran Anda tidak memiliki hak akses untuk operasi ini.',
                'current_role' => $role,
            ], 403);
        }

        return $next($request);
    }
}