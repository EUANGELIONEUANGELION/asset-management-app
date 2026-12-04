<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    /**
     * Endpoint Login Mobile (Return API Token Sanctum)
     * Route: POST /api/login
     */
    public function login(Request $request)
    {
        // 1. Validasi input
        $validator = Validator::make($request->all(), [
            'email'       => ['required', 'email'],
            'password'    => ['required'],
            'device_name' => ['nullable', 'string'],
        ], [
            'email.required'    => 'Email wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        // 2. Ambil data user berdasarkan email
        $user = User::where('email', $request->email)->first();

        // 3. Verifikasi user dan kecocokan password
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses Ditolak! Email atau password salah.',
            ], 401);
        }

        // 4. Generate Bearer Token menggunakan Laravel Sanctum
        $deviceName = $request->input('device_name', 'mobile_app');
        $token = $user->createToken($deviceName)->plainTextToken;

        // 5. Normalisasi nama (mengantisipasi kolom 'nama' vs 'name' pada database)
        $namaUser = $user->nama ?? $user->name ?? 'Pengguna';

        return response()->json([
            'success' => true,
            'message' => 'Selamat Datang Kembali! Otentikasi Berhasil.',
            'data' => [
                'user' => [
                    'id'    => $user->id,
                    'nama'  => $namaUser,
                    'name'  => $namaUser,
                    'email' => $user->email,
                    'role'  => $user->role ?? null,
                ],
                'token'      => $token,
                'token_type' => 'Bearer',
            ],
        ], 200);
    }

    /**
     * Ambil data profil user yang sedang login
     * Route: GET /api/profile
     */
    public function profile(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated / Sesi telah kedaluwarsa.',
            ], 401);
        }

        $namaUser = $user->nama ?? $user->name ?? 'Pengguna';

        return response()->json([
            'success' => true,
            'data' => [
                'id'    => $user->id,
                'nama'  => $namaUser,
                'name'  => $namaUser,
                'email' => $user->email,
                'role'  => $user->role ?? null,
            ],
        ], 200);
    }

    /**
     * Endpoint Logout Mobile (Revoke Token Aktif)
     * Route: POST /api/logout
     */
    public function logout(Request $request)
    {
        $user = $request->user();

        // Hapus token yang sedang aktif pada gawai ini
        if ($user && $user->currentAccessToken()) {
            $user->currentAccessToken()->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Anda telah keluar dari sistem manajemen aset.',
        ], 200);
    }

    /**
     * Endpoint Ping / Health Check (Untuk fitur tombol "Check Server Connection" di Flutter)
     * Route: GET /api atau GET /api/check-status
     */
    public function checkStatus()
    {
        return response()->json([
            'success' => true,
            'message' => 'Backend API & Ngrok Tunnel aktif.',
            'timestamp' => now()->toIso8601String(),
        ], 200);
    }
}