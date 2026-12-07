<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Chat di dalam room Latihan SKD. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skd_obrolan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('skd_room')->cascadeOnDelete();
            $table->foreignId('pemain_id')->constrained('skd_pemain')->cascadeOnDelete();
            $table->string('isi', 200);
            $table->timestamps();
            $table->index(['room_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skd_obrolan');
    }
};
