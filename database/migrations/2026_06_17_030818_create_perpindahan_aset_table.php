<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('perpindahan_aset', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('assignments')->onDelete('cascade');
            $table->foreignId('aset_id')->constrained('aset')->onDelete('cascade');
            $table->foreignId('kurir_id')->constrained('users')->onDelete('cascade');

            // Data penerima — diisi Tim saat input data penerima (BPMN: step 1 Tim)
            $table->string('nama_penerima');
            $table->string('departemen');
            $table->string('sub_departemen');
            $table->string('lokasi_ruang');
            $table->text('keterangan_lapangan')->nullable();

            // Foto serah terima awal — diisi Tim saat input penerima (BPMN: dokumentasi lokasi & kondisi)
            $table->string('url_foto_bukti');

            // BAST — diisi Tim setelah Supervisor ACC distribusi awal (BPMN: Berita Acara dibuat tim)
            $table->string('url_foto_bast')->nullable();
            $table->string('url_dokumen_bast_pdf')->nullable();

            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('perpindahan_aset');
    }
};