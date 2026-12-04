<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    /**
     * Helper wajib perekaman log aktivitas sistem ke assignment_revision_logs
     */
    private function rekamLog(string $action_type, string $catatan, $aset_id = null, $assignment_id = null): void
    {
        DB::table('assignment_revision_logs')->insert([
            'assignment_id'    => $assignment_id,
            'aset_id'          => $aset_id,
            'action_type'      => $action_type,
            'actor_id'         => Auth::id(),
            'actor_nama'       => Auth::user()->nama ?? Auth::user()->name ?? 'Sistem',
            'progress_percent' => 100,
            'catatan'          => $catatan,
            'created_at'       => now(),
        ]);
    }

    /**
     * Helper pengiriman WhatsApp terpusat menggunakan API BMS Wismilak
     */
    private function kirimWa(string $nomorTarget, string $pesan): bool
    {
        $nomorTarget = preg_replace('/[^0-9]/', '', $nomorTarget);
        if (empty($nomorTarget)) {
            Log::warning('WA Gateway: Nomor tujuan kosong.');
            return false;
        }

        if (str_starts_with($nomorTarget, '62')) {
            $nomorTarget = '0' . substr($nomorTarget, 2);
        }

        $waConfig = config('services.whatsapp');

        if (empty($waConfig['url'])) {
            Log::warning('WA Gateway: Endpoint URL belum diatur di file .env atau config.');
            return false;
        }

        try {
            $response = Http::withOptions([
                'verify'          => false,
                'timeout'         => (int) ($waConfig['timeout'] ?? 30),
                'connect_timeout' => (int) ($waConfig['connect_timeout'] ?? 15),
            ])->asJson()->post($waConfig['url'], [
                'account' => $waConfig['account'] ?? 'wismilak',
                'to'      => $nomorTarget,
                'message' => $pesan,
            ]);

            if ($response->successful()) {
                Log::info("WA Sukses Terkirim: {$nomorTarget}");
                return true;
            }

            Log::error("WA Gagal: {$response->status()} | {$response->body()}");
            return false;
        } catch (\Throwable $e) {
            Log::error("WA Gateway Exception: {$e->getMessage()}");
            return false;
        }
    }

    public function index(Request $request)
    {
        $currentUser = Auth::user();

        if ($currentUser->role !== 'admin') {
            $users = User::where('id', $currentUser->id)->get();
            return view('user_management.index', compact('users'));
        }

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

    public function store(Request $request)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Akses ditolak! Anda tidak memiliki otoritas mendaftarkan user baru.');
        }

        $request->validate([
            'nama'       => 'required|string|max:255',
            'email'      => 'required|string|email|max:255|unique:users',
            'no_telepon' => 'required|string|max:20',
            'role'       => ['required', Rule::in(['admin', 'supervisor', 'officer', 'tim'])],
            'password'   => 'required|string|min:6|confirmed',
        ]);

        DB::transaction(function () use ($request) {
            $newUser = User::create([
                'nama'       => trim($request->nama),
                'email'      => trim($request->email),
                'no_telepon' => trim($request->no_telepon),
                'role'       => $request->role,
                'password'   => Hash::make($request->password),
            ]);

            $actorNama = Auth::user()->nama ?? Auth::user()->name ?? 'Admin';
            $catatanLog = "User tambah: \"{$newUser->nama}\" ({$newUser->email}) | Role: " . strtoupper($newUser->role) . " | Status: Aktif | Oleh: {$actorNama}.";

            $this->rekamLog('tambah_user', $catatanLog, null, null);
        });

        return redirect()->route('user_management.index')
            ->with('toast_success', 'Pengguna baru berhasil didaftarkan!');
    }

    public function update(Request $request, $id)
    {
        $currentUser = Auth::user();
        $user        = User::findOrFail($id);

        if ($currentUser->role !== 'admin' && $user->id !== $currentUser->id) {
            return redirect()->back()
                ->with('toast_error', '⚠️ Akses Ditolak! Anda hanya diizinkan memperbarui profil Anda sendiri.');
        }

        $rules = [
            'nama'       => 'required|string|max:255',
            'email'      => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'no_telepon' => 'required|string|max:20',
            'password'   => 'nullable|string|min:6|confirmed',
        ];

        if ($currentUser->role === 'admin') {
            $rules['role'] = ['required', Rule::in(['admin', 'supervisor', 'officer', 'tim'])];
        }

        $request->validate($rules);

        DB::transaction(function () use ($request, $user, $currentUser) {
            $namaLama  = $user->nama;
            $emailLama = $user->email;
            $roleLama  = $user->role;

            $user->nama       = trim($request->nama);
            $user->email      = trim($request->email);
            $user->no_telepon = trim($request->no_telepon);

            if ($currentUser->role === 'admin') {
                $user->role = $request->role;
            }

            $passwordChanged = false;
            if ($request->filled('password')) {
                $user->password = Hash::make($request->password);
                $passwordChanged = true;
            }

            $user->save();

            $actorNama = $currentUser->nama ?? $currentUser->name ?? 'Sistem';
            $rincianPerubahan = [];

            if ($namaLama !== $user->nama) {
                $rincianPerubahan[] = "Nama: \"{$namaLama}\" → \"{$user->nama}\"";
            }
            if ($emailLama !== $user->email) {
                $rincianPerubahan[] = "Email: \"{$emailLama}\" → \"{$user->email}\"";
            }
            if ($roleLama !== $user->role) {
                $rincianPerubahan[] = "Role: " . strtoupper($roleLama) . " → " . strtoupper($user->role);
            }
            if ($passwordChanged) {
                $rincianPerubahan[] = "Password diperbarui";
            }

            $deskripsiUbah = count($rincianPerubahan) > 0 ? implode(' | ', $rincianPerubahan) : 'Profil diperbarui';
            $catatanLog = "User update: \"{$user->nama}\" | {$deskripsiUbah} | Status: Aktif | Oleh: {$actorNama}.";

            $this->rekamLog('update_user', $catatanLog, null, null);
        });

        return redirect()->route('user_management.index')
            ->with('toast_success', 'Data profil berhasil diperbarui!');
    }

    public function destroy($id)
    {
        if (Auth::user()->role !== 'admin') {
            return redirect()->back()
                ->with('toast_error', '⚠️ Anda tidak memiliki otoritas untuk menghapus pengguna.');
        }

        $user = User::findOrFail($id);

        if ($user->id === Auth::user()->id) {
            return redirect()->back()
                ->with('toast_error', '⚠️ Tindakan ilegal! Anda tidak bisa menghapus akun Admin Anda sendiri yang sedang aktif.');
        }

        DB::transaction(function () use ($user) {
            $actorNama = Auth::user()->nama ?? Auth::user()->name ?? 'Admin';
            $catatanLog = "User hapus: \"{$user->nama}\" ({$user->email}) | Role: " . strtoupper($user->role) . " | Status: Dihapus | Oleh: {$actorNama}.";

            $this->rekamLog('hapus_user', $catatanLog, null, null);

            $user->delete();
        });

        return redirect()->route('user_management.index')
            ->with('toast_success', 'Akun pengguna telah berhasil dihapus secara permanen.');
    }
}