<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bank soal SKD (TWK, TIU, TKP)
        Schema::create('skd_soal', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->nullable()->index();
            $table->string('subtes', 3)->index();               // TWK | TIU | TKP
            $table->string('kategori', 80)->index();
            $table->text('pertanyaan');
            $table->text('opsi_a');
            $table->text('opsi_b');
            $table->text('opsi_c');
            $table->text('opsi_d');
            $table->text('opsi_e');
            $table->char('kunci', 1)->nullable();              // TWK/TIU: jawaban benar
            $table->string('skor_tkp', 60)->nullable();        // TKP: "A:3, B:1, C:5, D:4, E:2"
            $table->text('pembahasan')->nullable();
            $table->text('trik')->nullable();
            $table->string('sidik', 40)->unique();             // sha1 isi soal, cegah duplikat saat impor
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('skd_room', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 6)->unique();
            $table->unsignedBigInteger('host_id')->nullable();
            $table->json('pengaturan');
            $table->json('soal_ids')->nullable();
            $table->string('status', 10)->default('lobi');     // lobi | main | selesai
            $table->unsignedSmallInteger('nomor')->default(0); // indeks soal sekarang (0-based)
            $table->string('fase', 10)->default('soal');       // soal | bahas | klasemen
            $table->timestamp('fase_at')->nullable();
            $table->timestamps();
        });

        Schema::create('skd_pemain', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('skd_room')->cascadeOnDelete();
            $table->string('nama', 30);
            $table->string('karakter', 30);
            $table->unsignedInteger('skor')->default(0);
            $table->unsignedInteger('waktu_ms')->default(0);
            $table->unsignedSmallInteger('beruntun')->default(0);
            $table->timestamps();
        });

        Schema::create('skd_jawaban', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('skd_room')->cascadeOnDelete();
            $table->foreignId('pemain_id')->constrained('skd_pemain')->cascadeOnDelete();
            $table->foreignId('soal_id')->constrained('skd_soal')->cascadeOnDelete();
            $table->unsignedSmallInteger('nomor');
            $table->char('pilihan', 1)->nullable();            // null = waktu habis
            $table->unsignedTinyInteger('skor')->default(0);
            $table->unsignedInteger('waktu_ms')->default(0);
            $table->timestamps();
            $table->unique(['pemain_id', 'nomor']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skd_jawaban');
        Schema::dropIfExists('skd_pemain');
        Schema::dropIfExists('skd_room');
        Schema::dropIfExists('skd_soal');
    }
};
