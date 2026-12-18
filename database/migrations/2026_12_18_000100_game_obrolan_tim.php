<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Chat per tim (Sandi Kata): null = chat semua orang, 1/2 = cuma kebaca tim itu.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('game_obrolan', function (Blueprint $table) {
            $table->unsignedTinyInteger('tim')->nullable()->after('pemain_id');
            $table->index(['room_id', 'tim', 'id']);
        });
    }

    public function down(): void
    {
        Schema::table('game_obrolan', function (Blueprint $table) {
            $table->dropIndex(['room_id', 'tim', 'id']);
            $table->dropColumn('tim');
        });
    }
};
