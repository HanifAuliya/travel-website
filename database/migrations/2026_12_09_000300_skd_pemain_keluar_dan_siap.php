<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * keluar  : pemain pencet "Keluar" saat main (datanya tetap, bisa masuk lagi pakai karakter yang sama).
 * siap_di : penanda jeda yang sudah dia "siap"-in (mis. "3-bahas"); semua yang aktif siap → otomatis lanjut.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skd_pemain', function (Blueprint $t) {
            $t->boolean('keluar')->default(false)->after('beruntun');
            $t->string('siap_di', 30)->nullable()->after('keluar');
        });
    }

    public function down(): void
    {
        Schema::table('skd_pemain', function (Blueprint $t) {
            $t->dropColumn(['keluar', 'siap_di']);
        });
    }
};
