<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class RequireAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        // Cek Daftar Hitam (Redis) Terlebih Dahulu!
        if ($token && Cache::has('bl_' . $token)) {
            return response()->json([
                'message' => 'Akses ditolak. Token ini telah masuk daftar hitam (Blacklisted).',
                'error' => 'Unauthorized'
            ], 401);
        }

        // Cek Database MySQL (Sanctum)
        // Kita paksa Laravel menggunakan Sanctum untuk request ini
        auth()->shouldUse('sanctum'); 

        if (!auth()->check()) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return $next($request);
    }
}