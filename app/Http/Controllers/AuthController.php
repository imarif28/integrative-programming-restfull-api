<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;


class AuthController extends Controller
{
    /**
     * Memproses Login dan menerbitkan Token JWT
     */
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required'
        ]);

        $credentials = $request->only('email', 'password');

        // Gunakan JWTAuth facade langsung — tidak ada ambiguitas type untuk IDE
        $token = JWTAuth::attempt($credentials);

        if (!$token) {
            return response()->json(['message' => 'Kredensial tidak valid atau salah'], 401);
        }

        return response()->json([
            'message' => 'Login berhasil',
            'token'   => $token,
            'user_id' => JWTAuth::user()->id,
        ]);
    }

    /**
     * Memproses Logout: blacklist JWT ke Cache, lalu invalidate
     */
    public function logout(Request $request)
    {
        if ($request->user()) {
            $token = $request->bearerToken();

            if ($token) {
                // Ambil TTL dari config JWT (menit), cast ke int karena config() return string
                $ttlMinutes = (int) config('jwt.ttl', 1440);
                Cache::put('bl_' . $token, true, now()->addMinutes($ttlMinutes));
            }

            // Invalidate token di sisi JWT (tambah ke blacklist internal JWT juga)
            try {
                JWTAuth::invalidate(JWTAuth::getToken());
            } catch (JWTException $e) {
                // Token sudah tidak valid, lanjutkan saja
            }
        }

        return response()->json([
            'message' => 'Logout berhasil. Token telah ditarik dan dimasukkan ke dalam daftar hitam (Blacklisted).'
        ]);
    }
}
