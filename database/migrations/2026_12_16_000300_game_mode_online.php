<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Mode online untuk game (dipakai Penyusup): main tanpa ketemu, petunjuk diketik & ada obrolan di room.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('game_room', function (Blueprint $table) {
            $table->boolean('online')->default(false)->after('jenis');
        });

        Schema::create('game_obrolan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('game_room')->cascadeOnDelete();
            $table->foreignId('pemain_id')->constrained('game_pemain')->cascadeOnDelete();
            $table->string('isi', 200);
            $table->timestamps();
            $table->index(['room_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_obrolan');
        Schema::table('game_room', function (Blueprint $table) {
            $table->dropColumn('online');
        });
    }
};
