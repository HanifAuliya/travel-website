<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Subtes baru "TOEFL" butuh kolom lebih dari 3 huruf
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skd_soal', function (Blueprint $table) {
            $table->string('subtes', 10)->change();
        });
    }

    public function down(): void
    {
        Schema::table('skd_soal', function (Blueprint $table) {
            $table->string('subtes', 3)->change();
        });
    }
};
