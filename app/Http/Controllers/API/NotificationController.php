<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        if (!Schema::hasTable('notifications')) {
            return response()->json([
                'success'      => true,
                'unread_count' => 0,
                'data'         => [],
            ]);
        }

        $user = $request->user();

        $rows = DB::table('notifications')
            ->where('notifiable_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(function ($row) {
                $data = json_decode($row->data, true) ?: [];
                return [
                    'id'         => $row->id,
                    'modul'      => $data['modul'] ?? 'sistem',
                    'judul'      => $data['judul'] ?? 'Notifikasi',
                    'pesan'      => $data['pesan'] ?? '',
                    'payload'    => $data['payload'] ?? [],
                    'is_read'    => $row->read_at !== null,
                    'created_at' => Carbon::parse($row->created_at)->diffForHumans(),
                ];
            });

        $unreadCount = DB::table('notifications')
            ->where('notifiable_id', $user->id)
            ->whereNull('read_at')
            ->count();

        return response()->json([
            'success'      => true,
            'unread_count' => $unreadCount,
            'data'         => $rows,
        ]);
    }

    public function markAsRead(Request $request, string $id): JsonResponse
    {
        if (Schema::hasTable('notifications')) {
            DB::table('notifications')
                ->where('id', $id)
                ->where('notifiable_id', $request->user()->id)
                ->update(['read_at' => now(), 'updated_at' => now()]);
        }

        return response()->json(['success' => true]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        if (Schema::hasTable('notifications')) {
            DB::table('notifications')
                ->where('notifiable_id', $request->user()->id)
                ->whereNull('read_at')
                ->update(['read_at' => now(), 'updated_at' => now()]);
        }

        return response()->json(['success' => true]);
    }
}