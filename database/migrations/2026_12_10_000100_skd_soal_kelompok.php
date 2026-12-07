<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** kelompok: soal-soal varian dari satu kasus yang sama; satu room hanya mengambil satu soal per kelompok. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skd_soal', function (Blueprint $t) {
            $t->string('kelompok', 40)->nullable()->after('sidik')->index();
        });
    }

    public function down(): void
    {
        Schema::table('skd_soal', function (Blueprint $t) {
            $t->dropIndex(['kelompok']);
            $t->dropColumn('kelompok');
        });
    }
};
