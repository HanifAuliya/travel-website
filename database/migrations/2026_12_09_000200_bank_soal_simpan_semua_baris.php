<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bank soal menyimpan semua baris dari file (kunci = kode soal, mis. TIU-0001),
 * termasuk yang isinya kembar. Sidik tetap disimpan supaya satu room tidak
 * pernah dapat dua soal yang isinya sama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skd_soal', function (Blueprint $table) {
            $table->dropUnique(['sidik']);
            $table->index('sidik');
            $table->dropIndex(['kode']);
            $table->unique('kode');
        });
    }

    public function down(): void
    {
        Schema::table('skd_soal', function (Blueprint $table) {
            $table->dropUnique(['kode']);
            $table->index('kode');
            $table->dropIndex(['sidik']);
            $table->unique('sidik');
        });
    }
};
