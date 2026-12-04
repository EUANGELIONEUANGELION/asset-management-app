<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('preventif_records', function (Blueprint $table) {
            if (!Schema::hasColumn('preventif_records', 'status')) {
                // selesai (default aktif), menunggu_batal, dibatalkan
                $table->string('status', 30)->default('selesai')->after('catatan_kondisi');
            }
            if (!Schema::hasColumn('preventif_records', 'alasan_batal')) {
                $table->text('alasan_batal')->nullable()->after('status');
            }
            if (!Schema::hasColumn('preventif_records', 'requested_batal_by')) {
                $table->unsignedBigInteger('requested_batal_by')->nullable()->after('alasan_batal');
                $table->string('requested_batal_nama', 255)->nullable()->after('requested_batal_by');
                $table->timestamp('requested_batal_at')->nullable()->after('requested_batal_nama');
            }
            if (!Schema::hasColumn('preventif_records', 'approved_batal_by')) {
                $table->unsignedBigInteger('approved_batal_by')->nullable()->after('requested_batal_at');
                $table->string('approved_batal_nama', 255)->nullable()->after('approved_batal_by');
                $table->timestamp('approved_batal_at')->nullable()->after('approved_batal_nama');
                $table->text('catatan_approval_batal')->nullable()->after('approved_batal_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('preventif_records', function (Blueprint $table) {
            $table->dropColumn([
                'status',
                'alasan_batal',
                'requested_batal_by',
                'requested_batal_nama',
                'requested_batal_at',
                'approved_batal_by',
                'approved_batal_nama',
                'approved_batal_at',
                'catatan_approval_batal',
            ]);
        });
    }
};