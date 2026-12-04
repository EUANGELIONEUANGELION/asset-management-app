<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MasterPreventiveController extends Controller
{
    /**
     * Daftar 5 kategori task pakem standar SOP
     */
    private array $taskPakem = [
        'Antivirus Installed',
        'Clearance',
        'Browser/Proxy Settings',
        'Verify the following:',
        'Dust Removed',
    ];

    /**
     * Helper wajib perekaman log aktivitas sistem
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
     * Tampilkan halaman master checklist yang dikelompokkan per task
     */
    public function index()
    {
        $rawItems = DB::table('master_preventive_table')
            ->where('is_active', true)
            ->orderBy('urutan', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $groupedItems = $rawItems->groupBy('task');

        $tasksData = [];
        foreach ($this->taskPakem as $taskName) {
            $tasksData[$taskName] = $groupedItems->get($taskName, collect());
        }

        return view('master_preventive.index', [
            'tasksData' => $tasksData,
            'taskPakem' => $this->taskPakem,
        ]);
    }

    /**
     * Simpan butir deskripsi baru ke salah satu task pakem
     */
    public function storeItem(Request $request)
    {
        $request->validate([
            'task'      => 'required|string|in:' . implode(',', $this->taskPakem),
            'deskripsi' => 'required|string|max:255',
        ], [
            'task.required'      => 'Kategori task harus dipilih.',
            'task.in'            => 'Kategori task tidak valid atau di luar SOP.',
            'deskripsi.required' => 'Deskripsi butir checklist wajib diisi.',
            'deskripsi.max'      => 'Deskripsi maksimal 255 karakter.',
        ]);

        $itemData = DB::transaction(function () use ($request) {
            $maxUrutan = DB::table('master_preventive_table')
                ->where('task', $request->task)
                ->max('urutan') ?? 0;

            $newUrutan = $maxUrutan + 1;
            $deskripsi = trim($request->deskripsi);
            $task      = trim($request->task);

            $id = DB::table('master_preventive_table')->insertGetId([
                'task'       => $task,
                'deskripsi'  => $deskripsi,
                'urutan'     => $newUrutan,
                'is_active'  => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $actorNama = Auth::user()->nama ?? Auth::user()->name ?? 'Sistem';
            $catatan   = "Master Checklist Tambah: \"{$task}\" - \"{$deskripsi}\" | Status: Aktif | Oleh: {$actorNama}.";

            $this->rekamLog('tambah_preventive_item', $catatan, null, null);

            return [
                'id'        => $id,
                'task'      => $task,
                'deskripsi' => $deskripsi,
                'urutan'    => $newUrutan,
            ];
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'Butir checklist berhasil ditambahkan.',
            'data'    => $itemData,
        ]);
    }

    /**
     * Edit teks deskripsi checklist
     */
    public function updateItem(Request $request, $id)
    {
        $request->validate([
            'deskripsi' => 'required|string|max:255',
        ], [
            'deskripsi.required' => 'Deskripsi tidak boleh kosong.',
            'deskripsi.max'      => 'Deskripsi maksimal 255 karakter.',
        ]);

        $item = DB::table('master_preventive_table')->where('id', $id)->first();
        if (!$item) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Data checklist tidak ditemukan.',
            ], 404);
        }

        DB::transaction(function () use ($request, $item, $id) {
            $deskripsiLama = $item->deskripsi;
            $deskripsiBaru = trim($request->deskripsi);

            DB::table('master_preventive_table')
                ->where('id', $id)
                ->update([
                    'deskripsi'  => $deskripsiBaru,
                    'updated_at' => now(),
                ]);

            $actorNama = Auth::user()->nama ?? Auth::user()->name ?? 'Sistem';
            $catatan   = "Master Checklist Update: \"{$deskripsiLama}\" → \"{$deskripsiBaru}\" | Kategori: {$item->task} | Status: Aktif | Oleh: {$actorNama}.";

            $this->rekamLog('update_preventive_item', $catatan, null, null);
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'Deskripsi checklist berhasil diperbarui.',
        ]);
    }

    /**
     * Hapus butir checklist (rekam log SEBELUM data dihapus)
     */
    public function destroyItem($id)
    {
        $item = DB::table('master_preventive_table')->where('id', $id)->first();
        if (!$item) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Data checklist tidak ditemukan.',
            ], 404);
        }

        DB::transaction(function () use ($item, $id) {
            $actorNama = Auth::user()->nama ?? Auth::user()->name ?? 'Sistem';
            $catatan   = "Master Checklist Hapus: \"{$item->task}\" - \"{$item->deskripsi}\" | Status: Dihapus | Oleh: {$actorNama}.";

            // Rekam log SEBELUM data dihapus dari database
            $this->rekamLog('hapus_preventive_item', $catatan, null, null);

            DB::table('master_preventive_table')->where('id', $id)->delete();
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'Butir checklist berhasil dihapus.',
        ]);
    }

    /**
     * Ubah urutan butir checklist
     */
    public function updateOrder(Request $request)
    {
        $request->validate([
            'ordered_ids'   => 'required|array',
            'ordered_ids.*' => 'integer|exists:master_preventive_table,id',
        ]);

        DB::transaction(function () use ($request) {
            foreach ($request->ordered_ids as $index => $id) {
                DB::table('master_preventive_table')
                    ->where('id', $id)
                    ->update([
                        'urutan'     => $index + 1,
                        'updated_at' => now(),
                    ]);
            }

            $actorNama = Auth::user()->nama ?? Auth::user()->name ?? 'Sistem';
            $totalItem = count($request->ordered_ids);
            $catatan   = "Master Checklist Update Urutan: {$totalItem} butir checklist telah diatur ulang urutannya | Oleh: {$actorNama}.";

            $this->rekamLog('update_order_preventive', $catatan, null, null);
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'Urutan checklist berhasil disimpan.',
        ]);
    }

    /**
     * API JSON template checklist untuk form pengerjaan fisik teknisi
     */
    public function getTemplateChecklist()
    {
        $items = DB::table('master_preventive_table')
            ->where('is_active', true)
            ->orderBy('urutan', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $grouped = [];
        foreach ($this->taskPakem as $index => $taskName) {
            $filtered = $items->where('task', $taskName)->values()->map(function ($it, $subIdx) {
                return [
                    'id'             => $it->id,
                    'item_num'       => $subIdx + 1,
                    'deskripsi'      => $it->deskripsi,
                    'status_default' => 'ok',
                ];
            });

            $grouped[] = [
                'task_index' => $index + 1,
                'task_name'  => $taskName,
                'items'      => $filtered,
            ];
        }

        return response()->json($grouped);
    }
}