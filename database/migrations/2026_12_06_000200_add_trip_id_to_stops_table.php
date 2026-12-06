<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // trip_id kosong = tempat yang sudah dikunjungi (peta jejak di landing page)
    // trip_id terisi = rencana tujuan trip itu (peta di halaman next trip)
    public function up(): void
    {
        Schema::table('stops', function (Blueprint $table) {
            $table->foreignId('trip_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('stops', function (Blueprint $table) {
            $table->dropConstrainedForeignId('trip_id');
        });
    }
};
