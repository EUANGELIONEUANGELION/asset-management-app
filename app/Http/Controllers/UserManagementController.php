<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{


    public function index(Request $request)
    {
        $query = User::query();

        if ($request->filled('search')) {
            $search = '%' . trim($request->search) . '%';
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', $search)
                  ->orWhere('email', 'like', $search)
                  ->orWhere('no_telepon', 'like', $search);
            });
        }

        if ($request->filled('filter_role')) {
            $query->where('role', $request->filter_role);
        }

        $users = $query->latest()->get();

        return view('user_management.index', compact('users'));
    }

    /**
     * Store dengan Pengiriman Kredensial Otomatis via WA Fonnte bjiir!
     */
    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'no_telepon' => 'required|string|max:20',
            'role' => ['required', Rule::in(['admin', 'supervisor', 'tim'])],
            'password' => 'required|string|min:6|confirmed', // Ditambahkan 'confirmed' untuk mencocokkan password_confirmation
        ]);

        // 1. Buat User baru di database MySQL
        $user = User::create([
            'nama' => $request->nama,
            'email' => $request->email,
            'no_telepon' => $request->no_telepon,
            'role' => $request->role,
            'password' => Hash::make($request->password),
        ]);

        // 2. Rancang Draf Pesan Sakral Notifikasi WhatsApp Kredensial
        $pesanWa = "*PEMBERITAHUAN KREDENSIAL AKUN — TS ASSET WISMILAK*\n\n";
        $pesanWa .= "Halo *" . $user->nama . "*,\n";
        $pesanWa .= "Akun Anda telah resmi didaftarkan oleh Super Admin ke dalam sistem manajemen logistik inventaris.\n\n";
        $pesanWa .= "Berikut rincian hak akses login Anda:\n";
        $pesanWa .= "👉 *URL Platform:* " . url('/login') . "\n";
        $pesanWa .= "👉 *Username / Email:* " . $user->email . "\n";
        $pesanWa .= "👉 *Password Akses:* " . $request->password . "\n";
        $pesanWa .= "👉 *Otoritas Hak Akses:* " . strtoupper($user->role) . "\n\n";
        $pesanWa .= "ℹ️ _Mohon simpan data kredensial ini dengan baik dan segera lakukan penyesuaian jika diperlukan._\n";
        $pesanWa .= "Copyright © 2026 TS Framework Logistik.";

        // 3. Tembak API Fonnte menggunakan Hardcoded Key Mas bjiir!
        try {
            Http::withHeaders([
                'Authorization' => 'YsS1rkxGMiUDSs9jefno'
            ])->asForm()->post('https://api.fonnte.com/send', [
                'target' => $user->no_telepon,
                'message' => $pesanWa,
                'delay' => '2',
            ]);
        } catch (\Exception $e) {
            // Jika API Fonnte rewel atau jaringan putus, user tetap terbuat tapi melempar warning manis
            return redirect()->route('user_management.index')
                ->with('toast_warning', 'User berhasil dibuat, namun notifikasi WhatsApp gagal terkirim.');
        }

        return redirect()->route('user_management.index')
            ->with('toast_success', 'Personil baru berhasil didaftarkan & kredensial otomatis meluncur via WhatsApp!');
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'nama' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'no_telepon' => 'required|string|max:20',
            'role' => ['required', Rule::in(['admin', 'supervisor', 'tim'])],
            'password' => 'nullable|string|min:6|confirmed', // Berlaku juga saat update password kustom
        ]);

        $user->nama = $request->nama;
        $user->email = $request->email;
        $user->no_telepon = $request->no_telepon;
        $user->role = $request->role;

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->save();

        return redirect()->route('user_management.index')->with('toast_success', 'Data profil personil berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if ($user->id === Auth::user()->id) {
            return redirect()->back()->with('toast_error', '⚠️ Tindakan ilegal! Anda tidak bisa menghapus akun Admin Anda sendiri yang sedang aktif.');
        }

        $user->delete();

        return redirect()->route('user_management.index')->with('toast_success', 'Akun pengguna telah berhasil dihapus secara permanen.');
    }
}