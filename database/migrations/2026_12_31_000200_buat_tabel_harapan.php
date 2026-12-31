<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Papan harapan di Malam Tahun Baru: nggak ikut kehapus bareng room, biar bisa dibaca lagi tahun depan.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('harapan', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun')->index();
            $table->string('nama', 60);
            $table->string('karakter', 60)->index();
            $table->string('isi', 160);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('harapan');
    }
};
