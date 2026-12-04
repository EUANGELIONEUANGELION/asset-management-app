<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityLogController extends Controller
{
    private function formatNilaiProperti($nilai): string
    {
        if ($nilai === null) {
            return '';
        }
        if (is_bool($nilai)) {
            return $nilai ? 'Ya' : 'Tidak';
        }
        if (is_array($nilai) || is_object($nilai)) {
            return json_encode($nilai, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        return trim((string) $nilai);
    }

    private function parsePropertiesDiff(?string $propertiesJson): array
    {
        if (empty($propertiesJson)) {
            return [];
        }

        $props = is_array($propertiesJson) ? $propertiesJson : json_decode($propertiesJson, true);
        if (!is_array($props)) {
            return [];
        }

        $old = isset($props['old']) && is_array($props['old']) ? $props['old'] : [];
        $new = isset($props['attributes']) && is_array($props['attributes']) ? $props['attributes'] : [];

        if (empty($old) && empty($new)) {
            $new = $props;
        }

        $ignoredKeys = [
            'id', 'created_at', 'updated_at', 'deleted_at', 'remember_token',
            'password', 'is_siap_distribusi', 'batch_uuid'
        ];

        $diffs = [];

        // 1. Kasus Created
        if (empty($old) && !empty($new)) {
            foreach ($new as $key => $val) {
                if (in_array($key, $ignoredKeys, true)) continue;

                $valStr = $this->formatNilaiProperti($val);
                if ($valStr !== '' && $valStr !== '—' && $valStr !== '-') {
                    $diffs[] = [
                        'field'   => ucwords(str_replace('_', ' ', $key)),
                        'sebelum' => '— (Baru Dibuat)',
                        'sesudah' => $valStr,
                    ];
                }
            }
            return $diffs;
        }

        // 2. Kasus Updated: HANYA jika nilai lama != nilai baru
        if (!empty($old) || !empty($new)) {
            $allKeys = array_unique(array_merge(array_keys($old), array_keys($new)));

            foreach ($allKeys as $key) {
                if (in_array($key, $ignoredKeys, true)) continue;

                $valOld = $this->formatNilaiProperti($old[$key] ?? null);
                $valNew = $this->formatNilaiProperti($new[$key] ?? null);

                $normOld = mb_strtolower(trim($valOld));
                $normNew = mb_strtolower(trim($valNew));

                if ($normOld !== $normNew) {
                    $diffs[] = [
                        'field'   => ucwords(str_replace('_', ' ', $key)),
                        'sebelum' => $valOld !== '' ? $valOld : '—',
                        'sesudah' => $valNew !== '' ? $valNew : '—',
                    ];
                }
            }
        }

        return $diffs;
    }

    /**
     * Endpoint detail satuan activity log (GET /activity-logs/{id})
     */
    public function show(int $id): \Illuminate\Http\JsonResponse
    {
        $log = DB::table('activity_log')
            ->leftJoin('users', 'activity_log.causer_id', '=', 'users.id')
            ->select(
                'activity_log.*',
                DB::raw('COALESCE(users.nama, "Sistem") as actor_nama')
            )
            ->where('activity_log.id', $id)
            ->first();

        if (!$log) {
            return response()->json(['success' => false, 'message' => 'Data log tidak ditemukan.'], 404);
        }

        $diffs = $this->parsePropertiesDiff($log->properties);
        $targetModel = class_basename($log->subject_type ?? '');

        return response()->json([
            'success' => true,
            'data'    => [
                'id'           => $log->id,
                'waktu'        => date('d/m/Y H:i:s', strtotime($log->created_at)) . ' WIB',
                'actor_nama'   => $log->actor_nama,
                'log_name'     => strtoupper(str_replace('_', ' ', $log->log_name ?? 'Sistem')),
                'event'        => strtoupper($log->event ?: 'ACTION'),
                'description'  => $log->description,
                'target'       => $targetModel ? "{$targetModel} #{$log->subject_id}" : "ID #{$log->subject_id}",
                'diffs'        => $diffs,
            ]
        ]);
    }

    public function index(Request $request)
    {
        $firstUser = DB::table('users')->where('id', 9)->first(['id', 'nama', 'created_at']);
        $minLogId  = null;

        if ($firstUser) {
            $logUserPertama = DB::table('activity_log')
                ->where('causer_id', 9)
                ->orderBy('id', 'asc')
                ->first(['id', 'created_at']);

            if ($logUserPertama) {
                $minLogId = $logUserPertama->id;
            } elseif (!empty($firstUser->created_at)) {
                $minLogId = DB::table('activity_log')
                    ->where('created_at', '>=', $firstUser->created_at)
                    ->orderBy('id', 'asc')
                    ->value('id');
            }
        }

        $query = DB::table('activity_log')
            ->leftJoin('users', 'activity_log.causer_id', '=', 'users.id')
            ->select(
                'activity_log.*',
                DB::raw('COALESCE(users.nama, "Sistem") as actor_nama')
            );

        if ($minLogId) {
            $query->where('activity_log.id', '>=', $minLogId);
        }

        // ── FILTER AKTOR (CAUSER) ──
        if ($request->filled('causer_id')) {
            if ($request->causer_id === 'system') {
                $query->whereNull('activity_log.causer_id');
            } else {
                $query->where('activity_log.causer_id', $request->causer_id);
            }
        }

        if ($request->filled('event')) {
            $query->where('activity_log.event', $request->event);
        }
        if ($request->filled('log_name')) {
            $query->where('activity_log.log_name', $request->log_name);
        }
        if ($request->filled('start_date')) {
            $query->whereDate('activity_log.created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('activity_log.created_at', '<=', $request->end_date);
        }
        if ($request->filled('search')) {
            $search = '%' . trim($request->search) . '%';
            $query->where(function ($q) use ($search) {
                $q->where('activity_log.description', 'like', $search)
                  ->orWhere('activity_log.subject_type', 'like', $search)
                  ->orWhere('activity_log.properties', 'like', $search)
                  ->orWhere('users.nama', 'like', $search);
            });
        }

        $rawLogs = $query->orderByDesc('activity_log.id')->get();

        if ($rawLogs->isEmpty() && !request()->hasAny(['search', 'start_date', 'end_date', 'event', 'log_name', 'causer_id'])) {
            $rawLogs = DB::table('activity_log')
                ->leftJoin('users', 'activity_log.causer_id', '=', 'users.id')
                ->select(
                    'activity_log.*',
                    DB::raw('COALESCE(users.nama, "Sistem") as actor_nama')
                )
                ->orderByDesc('activity_log.id')
                ->limit(1000)
                ->get();
        }

        // ── PENGELOMPOKAN (COMPACT PER MENIT + PER AKTOR + PER MODUL) ──
        $grouped = [];
        foreach ($rawLogs as $log) {
            $timeKey  = date('Y-m-d H:i', strtotime($log->created_at));
            $actorId  = $log->causer_id ?? 0;
            $groupKey = $timeKey . '_' . ($log->log_name ?? 'default') . '_' . ($log->event ?? 'action') . '_' . $actorId;

            $diffs = $this->parsePropertiesDiff($log->properties);
            $targetModel = class_basename($log->subject_type ?? '');

            if (!isset($grouped[$groupKey])) {
                $grouped[$groupKey] = (object) [
                    'id'           => $log->id,
                    'created_at'   => $log->created_at,
                    'actor_nama'   => $log->actor_nama,
                    'causer_id'    => $log->causer_id,
                    'log_name'     => $log->log_name,
                    'event'        => $log->event,
                    'description'  => $log->description,
                    'target_model' => $targetModel,
                    'total_items'  => 1,
                    'is_compact'   => false,
                    'items'        => [
                        [
                            'subject_id'  => $log->subject_id,
                            'target'      => $targetModel ? "{$targetModel} #{$log->subject_id}" : "ID #{$log->subject_id}",
                            'description' => $log->description,
                            'diffs'       => $diffs,
                        ]
                    ]
                ];
            } else {
                $grouped[$groupKey]->total_items++;
                $grouped[$groupKey]->is_compact = true;
                $grouped[$groupKey]->items[] = [
                    'subject_id'  => $log->subject_id,
                    'target'      => $targetModel ? "{$targetModel} #{$log->subject_id}" : "ID #{$log->subject_id}",
                    'description' => $log->description,
                    'diffs'       => $diffs,
                ];
            }
        }

        $page = (int) $request->input('page', 1);
        $perPage = 20;
        $totalItems = count($grouped);
        $offset = ($page - 1) * $perPage;
        $itemsForCurrentPage = array_slice($grouped, $offset, $perPage);

        $activities = new LengthAwarePaginator(
            $itemsForCurrentPage,
            $totalItems,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $dropdownQuery = DB::table('activity_log');
        if ($minLogId) {
            $dropdownQuery->where('id', '>=', $minLogId);
        }

        $availableLogNames = (clone $dropdownQuery)->select('log_name')->distinct()->whereNotNull('log_name')->pluck('log_name');
        $availableEvents   = (clone $dropdownQuery)->select('event')->distinct()->whereNotNull('event')->pluck('event');

        // Daftar Aktor yang pernah beraktivitas
        $availableActors = DB::table('activity_log')
            ->join('users', 'activity_log.causer_id', '=', 'users.id')
            ->when($minLogId, fn($q) => $q->where('activity_log.id', '>=', $minLogId))
            ->select('users.id', 'users.nama')
            ->distinct()
            ->orderBy('users.nama')
            ->get();

        return view('activity-logs.index', compact(
            'activities',
            'availableLogNames',
            'availableEvents',
            'availableActors',
            'firstUser'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $fileName = 'Activity_Log_' . date('Ymd_His') . '.csv';

        $firstUser = DB::table('users')->where('id', 9)->first(['id', 'created_at']);
        $minLogId = null;
        if ($firstUser) {
            $logUserPertama = DB::table('activity_log')
                ->where('causer_id', 9)
                ->orderBy('id', 'asc')
                ->first(['id']);
            $minLogId = $logUserPertama ? $logUserPertama->id : null;
        }

        $query = DB::table('activity_log')
            ->leftJoin('users', 'activity_log.causer_id', '=', 'users.id')
            ->select(
                'activity_log.id',
                'activity_log.created_at',
                DB::raw('COALESCE(users.nama, "Sistem") as actor_nama'),
                'activity_log.log_name',
                'activity_log.event',
                'activity_log.description',
                'activity_log.subject_type',
                'activity_log.subject_id',
                'activity_log.properties'
            );

        if ($minLogId) {
            $query->where('activity_log.id', '>=', $minLogId);
        }
        if ($request->filled('causer_id')) {
            if ($request->causer_id === 'system') {
                $query->whereNull('activity_log.causer_id');
            } else {
                $query->where('activity_log.causer_id', $request->causer_id);
            }
        }
        if ($request->filled('log_name')) $query->where('activity_log.log_name', $request->log_name);
        if ($request->filled('event')) $query->where('activity_log.event', $request->event);
        if ($request->filled('start_date')) $query->whereDate('activity_log.created_at', '>=', $request->start_date);
        if ($request->filled('end_date')) $query->whereDate('activity_log.created_at', '<=', $request->end_date);

        $logs = $query->orderByDesc('activity_log.id')->get();

        return response()->streamDownload(function () use ($logs) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'WAKTU', 'AKTOR', 'MODUL', 'EVENT', 'DESKRIPSI', 'MODEL TARGET', 'ID TARGET', 'PROPERTI']);

            foreach ($logs as $row) {
                fputcsv($handle, [
                    $row->id,
                    $row->created_at,
                    $row->actor_nama,
                    $row->log_name,
                    $row->event,
                    $row->description,
                    $row->subject_type,
                    $row->subject_id,
                    $row->properties,
                ]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }
    public function liveSearch(Request $request): \Illuminate\Http\JsonResponse
    {
        $firstUser = DB::table('users')->where('id', 9)->first(['id', 'created_at']);
        $minLogId  = null;

        if ($firstUser) {
            $logUserPertama = DB::table('activity_log')
                ->where('causer_id', 9)
                ->orderBy('id', 'asc')
                ->first(['id', 'created_at']);

            if ($logUserPertama) {
                $minLogId = $logUserPertama->id;
            } elseif (!empty($firstUser->created_at)) {
                $minLogId = DB::table('activity_log')
                    ->where('created_at', '>=', $firstUser->created_at)
                    ->orderBy('id', 'asc')
                    ->value('id');
            }
        }

        $query = DB::table('activity_log')
            ->leftJoin('users', 'activity_log.causer_id', '=', 'users.id')
            ->select(
                'activity_log.*',
                DB::raw('COALESCE(users.nama, "Sistem") as actor_nama')
            );

        if ($minLogId) {
            $query->where('activity_log.id', '>=', $minLogId);
        }

        if ($request->filled('causer_id')) {
            if ($request->causer_id === 'system') {
                $query->whereNull('activity_log.causer_id');
            } else {
                $query->where('activity_log.causer_id', $request->causer_id);
            }
        }
        if ($request->filled('event')) {
            $query->where('activity_log.event', $request->event);
        }
        if ($request->filled('log_name')) {
            $query->where('activity_log.log_name', $request->log_name);
        }
        if ($request->filled('start_date')) {
            $query->whereDate('activity_log.created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('activity_log.created_at', '<=', $request->end_date);
        }
        if ($request->filled('search')) {
            $search = '%' . trim($request->search) . '%';
            $query->where(function ($q) use ($search) {
                $q->where('activity_log.description', 'like', $search)
                  ->orWhere('activity_log.subject_type', 'like', $search)
                  ->orWhere('activity_log.properties', 'like', $search)
                  ->orWhere('users.nama', 'like', $search);
            });
        }

        $rawLogs = $query->orderByDesc('activity_log.id')->get();

        $grouped = [];
        foreach ($rawLogs as $log) {
            $timeKey  = date('Y-m-d H:i', strtotime($log->created_at));
            $actorId  = $log->causer_id ?? 0;
            $groupKey = $timeKey . '_' . ($log->log_name ?? 'default') . '_' . ($log->event ?? 'action') . '_' . $actorId;

            $diffs = $this->parsePropertiesDiff($log->properties);
            $targetModel = class_basename($log->subject_type ?? '');

            if (!isset($grouped[$groupKey])) {
                $grouped[$groupKey] = [
                    'id'           => $log->id,
                    'created_at'   => $log->created_at,
                    'waktu_tgl'    => date('d/m/Y', strtotime($log->created_at)),
                    'waktu_jam'    => date('H:i:s', strtotime($log->created_at)) . ' WIB',
                    'actor_nama'   => $log->actor_nama,
                    'causer_id'    => $log->causer_id,
                    'log_name'     => $log->log_name,
                    'event'        => $log->event,
                    'description'  => $log->description,
                    'target_model' => $targetModel,
                    'total_items'  => 1,
                    'items'        => [
                        [
                            'subject_id'  => $log->subject_id,
                            'target'      => $targetModel ? "{$targetModel} #{$log->subject_id}" : "ID #{$log->subject_id}",
                            'description' => $log->description,
                            'diffs'       => $diffs,
                        ]
                    ]
                ];
            } else {
                $grouped[$groupKey]['total_items']++;
                $grouped[$groupKey]['items'][] = [
                    'subject_id'  => $log->subject_id,
                    'target'      => $targetModel ? "{$targetModel} #{$log->subject_id}" : "ID #{$log->subject_id}",
                    'description' => $log->description,
                    'diffs'       => $diffs,
                ];
            }
        }

        $grouped = array_values($grouped);
        $page = (int) $request->input('page', 1);
        $perPage = 20;
        $totalItems = count($grouped);
        $offset = ($page - 1) * $perPage;
        $itemsForCurrentPage = array_slice($grouped, $offset, $perPage);

        return response()->json([
            'success'      => true,
            'data'         => $itemsForCurrentPage,
            'current_page' => $page,
            'last_page'    => (int) ceil($totalItems / $perPage),
            'total'        => $totalItems,
            'from'         => $totalItems > 0 ? $offset + 1 : 0,
            'to'           => min($offset + $perPage, $totalItems),
        ]);
    }
}