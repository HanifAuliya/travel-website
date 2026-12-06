<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Tambahkan baris teks situs yang belum ada (foto & tulisan polaroid hero). */
    public function up(): void
    {
        foreach (Setting::DAFTAR as $key => [, $bawaan]) {
            DB::table('settings')->insertOrIgnore(['key' => $key, 'value' => $bawaan]);
        }
    }

    public function down(): void
    {
        //
    }
};
