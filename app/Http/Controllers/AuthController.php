<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Cache;

class AuthController extends Controller
{
    /**
     * Memproses Login dan menerbitkan Token Sanctum
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        $user = User::where('email', $request->email)->first();

        // Verifikasi keberadaan pengguna dan kecocokan kata sandi
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Kredensial tidak valid atau salah'], 401);
        }

        // Menerbitkan token baru
        $token = $user->createToken('API Token')->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil',
            'token' => $token,
            'user_id' => $user->id
        ]);
    }

    /**
     * Memproses Logout dan menghancurkan Token
     */
    public function logout(Request $request)
    {
        // Pastikan token hanya dimasukkan blacklist jika request valid dan user sah
        if ($request->user()) {
            $token = $request->bearerToken();
            if ($token) {
                $expirationMinutes = config('sanctum.expiration', 1440);
                Cache::put('bl_' . $token, true, now()->addMinutes($expirationMinutes));
            }

            $request->user()->currentAccessToken()->delete();
        }

        return response()->json([
            'message' => 'Logout berhasil. Token telah ditarik dan dimasukkan ke dalam daftar hitam (Blacklisted).'
        ]);
    }
}