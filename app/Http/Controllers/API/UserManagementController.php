<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    private function rekamLog(string $action_type, string $catatan, $aset_id = null): void
    {
        if (Schema::hasTable('assignment_revision_logs')) {
            DB::table('assignment_revision_logs')->insert([
                'assignment_id'    => null,
                'aset_id'          => $aset_id,
                'action_type'      => $action_type,
                'actor_id'         => Auth::id(),
                'actor_nama'       => Auth::user()->nama ?? Auth::user()->name ?? 'Sistem',
                'progress_percent' => 100,
                'catatan'          => $catatan,
                'created_at'       => now(),
            ]);
        }
    }

    private function rekamActivityLogUser(string $event, string $description, ?int $targetUserId, array $properties = []): void
    {
        if (Schema::hasTable('activity_log')) {
            DB::table('activity_log')->insert([
                'log_name'     => 'user_management',
                'description'  => $description,
                'subject_type' => 'App\\Models\\User',
                'subject_id'   => $targetUserId,
                'causer_type'  => 'App\\Models\\User',
                'causer_id'    => Auth::id(),
                'properties'   => json_encode($properties, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'event'        => $event,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);
        }
    }

    public function index(Request $request): JsonResponse
    {
        $currentUser = Auth::user();

        if ($currentUser->role !== 'admin') {
            return response()->json([
                'success' => true,
                'is_admin' => false,
                'data' => [
                    [
                        'id' => $currentUser->id,
                        'nama' => $currentUser->nama ?? $currentUser->name,
                        'email' => $currentUser->email,
                        'no_telepon' => $currentUser->no_telepon,
                        'role' => $currentUser->role,
                    ]
                ],
            ], 200);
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

        if ($request->filled('filter_role') && $request->filter_role !== '') {
            $query->where('role', $request->filter_role);
        }

        $users = $query->latest('id')->get()->map(fn($u) => [
            'id' => $u->id,
            'nama' => $u->nama ?? $u->name,
            'email' => $u->email,
            'no_telepon' => $u->no_telepon,
            'role' => $u->role,
        ]);

        return response()->json([
            'success' => true,
            'is_admin' => true,
            'data' => $users,
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        if (Auth::user()->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak! Anda tidak memiliki otoritas mendaftarkan user baru.',
            ], 403);
        }

        $request->validate([
            'nama'       => 'required|string|max:255',
            'email'      => 'required|string|email|max:255|unique:users',
            'no_telepon' => 'required|string|max:20',
            'role'       => ['required', Rule::in(['admin', 'supervisor', 'officer', 'tim'])],
            'password'   => 'required|string|min:6',
        ]);

        DB::transaction(function () use ($request) {
            $newUser = User::create([
                'nama'       => trim($request->nama),
                'email'      => trim($request->email),
                'no_telepon' => trim($request->no_telepon),
                'role'       => $request->role,
                'password'   => Hash::make($request->password),
            ]);

            $actorNama  = Auth::user()->nama ?? Auth::user()->name ?? 'Admin';
            $catatanLog = "User tambah: \"{$newUser->nama}\" ({$newUser->email}) | Role: " . strtoupper($newUser->role) . " | Status: Aktif | Oleh: {$actorNama}.";

            $this->rekamLog('tambah_user', $catatanLog);
            $this->rekamActivityLogUser(
                'created',
                "Pendaftaran pengguna baru [{$newUser->nama}] dengan role " . strtoupper($newUser->role) . " via Mobile",
                (int) $newUser->id,
                [
                    'attributes' => [
                        'nama'       => $newUser->nama,
                        'email'      => $newUser->email,
                        'no_telepon' => $newUser->no_telepon,
                        'role'       => strtoupper($newUser->role),
                    ],
                ]
            );
        });

        return response()->json([
            'success' => true,
            'message' => 'Pengguna baru berhasil didaftarkan!',
        ], 201);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $currentUser = Auth::user();
        $user        = User::findOrFail($id);

        if ($currentUser->role !== 'admin' && (int)$user->id !== (int)$currentUser->id) {
            return response()->json([
                'success' => false,
                'message' => 'Akses Ditolak! Anda hanya diizinkan memperbarui profil Anda sendiri.',
            ], 403);
        }

        $rules = [
            'nama'       => 'required|string|max:255',
            'email'      => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'no_telepon' => 'required|string|max:20',
            'password'   => 'nullable|string|min:6',
        ];

        if ($currentUser->role === 'admin') {
            $rules['role'] = ['required', Rule::in(['admin', 'supervisor', 'officer', 'tim'])];
        }

        $request->validate($rules);

        DB::transaction(function () use ($request, $user, $currentUser) {
            $namaLama  = $user->nama;
            $emailLama = $user->email;
            $telpLama  = $user->no_telepon;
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

            if ($namaLama !== $user->nama) $rincianPerubahan[] = "Nama: \"{$namaLama}\" → \"{$user->nama}\"";
            if ($emailLama !== $user->email) $rincianPerubahan[] = "Email: \"{$emailLama}\" → \"{$user->email}\"";
            if ($roleLama !== $user->role) $rincianPerubahan[] = "Role: " . strtoupper($roleLama) . " → " . strtoupper($user->role);
            if ($passwordChanged) $rincianPerubahan[] = "Password diperbarui";

            $deskripsiUbah = count($rincianPerubahan) > 0 ? implode(' | ', $rincianPerubahan) : 'Profil diperbarui';
            $this->rekamLog('update_user', "User update: \"{$user->nama}\" | {$deskripsiUbah} | Status: Aktif | Oleh: {$actorNama}.");

            $oldDiff = [];
            $newDiff = [];
            if ($namaLama !== $user->nama) {
                $oldDiff['nama'] = $namaLama;
                $newDiff['nama'] = $user->nama;
            }
            if ($emailLama !== $user->email) {
                $oldDiff['email'] = $emailLama;
                $newDiff['email'] = $user->email;
            }
            if ($telpLama !== $user->no_telepon) {
                $oldDiff['no_telepon'] = $telpLama;
                $newDiff['no_telepon'] = $user->no_telepon;
            }
            if ($roleLama !== $user->role) {
                $oldDiff['role'] = strtoupper($roleLama);
                $newDiff['role'] = strtoupper($user->role);
            }
            if ($passwordChanged) {
                $oldDiff['password'] = '••••••••';
                $newDiff['password'] = 'Diperbarui';
            }

            $this->rekamActivityLogUser(
                'updated',
                "Pembaruan data pengguna [{$user->nama}] via Mobile oleh {$actorNama}",
                (int) $user->id,
                [
                    'old'        => $oldDiff,
                    'attributes' => $newDiff,
                ]
            );
        });

        return response()->json([
            'success' => true,
            'message' => 'Data profil berhasil diperbarui!',
        ], 200);
    }

    public function destroy($id): JsonResponse
    {
        if (Auth::user()->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki otoritas untuk menghapus pengguna.',
            ], 403);
        }

        $user = User::findOrFail($id);

        if ((int)$user->id === (int)Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Tindakan ilegal! Anda tidak bisa menghapus akun Admin Anda sendiri yang sedang aktif.',
            ], 422);
        }

        DB::transaction(function () use ($user) {
            $actorNama = Auth::user()->nama ?? Auth::user()->name ?? 'Admin';
            $this->rekamLog('hapus_user', "User hapus: \"{$user->nama}\" ({$user->email}) | Role: " . strtoupper($user->role) . " | Oleh: {$actorNama}.");

            $this->rekamActivityLogUser(
                'deleted',
                "Penghapusan akun pengguna [{$user->nama}] ({$user->email}) via Mobile oleh {$actorNama}",
                (int) $user->id,
                [
                    'old' => [
                        'nama'       => $user->nama,
                        'email'      => $user->email,
                        'no_telepon' => $user->no_telepon,
                        'role'       => strtoupper($user->role),
                    ],
                ]
            );

            $user->delete();
        });

        return response()->json([
            'success' => true,
            'message' => 'Akun pengguna telah berhasil dihapus secara permanen.',
        ], 200);
    }
}