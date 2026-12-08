<?php

use App\Models\SkdSoal;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Soal TOEFL Listening: naskah percakapan yang dibacakan suara (pemain tidak melihatnya sebelum menjawab).
// Sekalian perintah soal TOEFL yang masih berbahasa Indonesia diganti ke bahasa Inggris.
return new class extends Migration
{
    private const PERINTAH = [
        'Bagian bergaris bawah mana yang SALAH?' => 'Which underlined word or phrase must be changed for the sentence to be correct?',
        'Apakah kalimat ini sudah benar?' => 'Is this sentence correct?',
        'Arti phrasal verb yang bergaris bawah adalah ...' => 'What does the underlined phrasal verb mean?',
        'Kata yang bergaris bawah termasuk part of speech apa?' => 'What part of speech is the underlined word?',
    ];

    public function up(): void
    {
        Schema::table('skd_soal', function (Blueprint $table) {
            $table->text('naskah')->nullable()->after('pertanyaan');
        });

        foreach (self::PERINTAH as $lama => $baru) {
            // Lewat model supaya sidik (pencegah soal kembar) ikut diperbarui
            SkdSoal::query()->where('subtes', 'TOEFL')->where('pertanyaan', 'like', $lama . '%')->each(function (SkdSoal $s) use ($lama, $baru) {
                $s->update(['pertanyaan' => $baru . substr($s->pertanyaan, strlen($lama))]);
            });
        }
        SkdSoal::query()->where('subtes', 'TOEFL')->where('kategori', 'Grammar Dasar')->update(['kategori' => 'Basic Grammar']);
    }

    public function down(): void
    {
        Schema::table('skd_soal', function (Blueprint $table) {
            $table->dropColumn('naskah');
        });
    }
};
