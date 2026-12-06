<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    public function up(): void
    {
        // Cerita foto boleh kosong (foto yang ditambah dari admin / upload HP)
        Schema::table('photos', function (Blueprint $table) {
            $table->text('story')->nullable()->change();
        });

        // Pastikan semua teks situs ada barisnya, supaya muncul & bisa diubah di admin
        foreach (Setting::DAFTAR as $key => [, $bawaan]) {
            DB::table('settings')->insertOrIgnore(['key' => $key, 'value' => $bawaan]);
        }
    }

    public function down(): void
    {
        Schema::table('photos', function (Blueprint $table) {
            $table->text('story')->nullable(false)->change();
        });
    }
};
