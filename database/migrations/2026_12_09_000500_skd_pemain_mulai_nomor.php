<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** mulai_nomor: soal pertama (0-based) yang diikuti pemain; > 0 = nyusul masuk waktu room sudah jalan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skd_pemain', function (Blueprint $t) {
            $t->unsignedSmallInteger('mulai_nomor')->default(0)->after('siap_di');
        });
    }

    public function down(): void
    {
        Schema::table('skd_pemain', function (Blueprint $t) {
            $t->dropColumn('mulai_nomor');
        });
    }
};
