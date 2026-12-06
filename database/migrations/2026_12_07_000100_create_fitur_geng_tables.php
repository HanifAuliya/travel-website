<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tanggal pulang (dipakai prakiraan cuaca & itinerary)
        Schema::table('trips', function (Blueprint $table) {
            $table->dateTime('pulang_at')->nullable()->after('berangkat_at');
            // Zona waktu jam di itinerary (mis. Asia/Makassar = WITA untuk Lombok)
            $table->string('zona_waktu', 40)->default('Asia/Jakarta')->after('pulang_at');
        });

        // Voting & polling
        Schema::create('polls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->nullable()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->string('pertanyaan', 160);
            $table->string('deskripsi', 255)->nullable();
            $table->boolean('ditutup')->default(false);
            $table->timestamps();
        });

        Schema::create('poll_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->string('label', 120);
            $table->string('keterangan', 160)->nullable();
            $table->timestamps();
        });

        // Satu anggota = satu suara per voting (bisa diganti)
        Schema::create('poll_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poll_id')->constrained()->cascadeOnDelete();
            $table->foreignId('poll_option_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['poll_id', 'member_id']);
        });

        // Itinerary per jam
        Schema::create('itinerary_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->dateTime('mulai_at');
            $table->dateTime('selesai_at')->nullable();
            $table->string('ikon', 16)->default('📍');
            $table->string('judul', 120);
            $table->string('lokasi', 120)->nullable();
            $table->string('catatan', 255)->nullable();
            $table->timestamps();
        });

        // Papan skor kuis "Seberapa kenal kamu sama squad?"
        Schema::create('quiz_scores', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 40);
            $table->unsignedTinyInteger('skor');
            $table->unsignedTinyInteger('total');
            $table->unsignedInteger('durasi_detik');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['quiz_scores', 'itinerary_items', 'poll_votes', 'poll_options', 'polls'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('trips', fn (Blueprint $table) => $table->dropColumn(['pulang_at', 'zona_waktu']));
    }
};
