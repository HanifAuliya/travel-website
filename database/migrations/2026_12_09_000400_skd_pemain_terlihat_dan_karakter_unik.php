<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * terlihat_at : detak terakhir dari HP pemain (tiap polling). Karakter yang pemainnya masih "online"
 *               nggak bisa dipilih orang lain; kalau sudah lama nggak ada detak (putus jaringan) boleh masuk lagi.
 * sesi        : sesi browser pemilik karakter; kalau karakternya diambil alih (masuk lagi dari HP lain),
 *               HP lama otomatis lepas, jadi satu karakter nggak dimainkan dua orang.
 * unik        : satu karakter cuma sekali per room, juga kalau dua orang pencet "masuk" barengan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skd_pemain', function (Blueprint $t) {
            $t->timestamp('terlihat_at')->nullable()->after('siap_di');
            $t->string('sesi', 100)->nullable()->after('terlihat_at');
            $t->unique(['room_id', 'karakter']);
        });
    }

    public function down(): void
    {
        $adaIndeks = Schema::hasIndex('skd_pemain', 'skd_pemain_room_id_index');
        Schema::table('skd_pemain', function (Blueprint $t) use ($adaIndeks) {
            // foreign key room_id menumpang di indeks unik ini, jadi kasih indeks biasa dulu
            if (! $adaIndeks) {
                $t->index('room_id');
            }
            $t->dropUnique(['room_id', 'karakter']);
            $t->dropColumn(['terlihat_at', 'sesi']);
        });
    }
};
