<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('photos', function (Blueprint $table) {
            $table->string('tempat', 80)->nullable()->after('tab');
        });

        // Foto asli yang sudah ada: label tempatnya selama ini disimpan di date_label
        $peta = [
            'Manggasang' => 'Manggasang',
            'Kota Cinema Mall' => 'Kota Cinema Mall',
            'RM Paliat, Tanjung' => 'RM Paliat',
            'Garassi Kopi' => 'Garassi Kopi',
        ];
        foreach ($peta as $label => $tempat) {
            DB::table('photos')->where('image', 'like', 'galeri/%')->where('date_label', $label)->update(['tempat' => $tempat]);
        }
    }

    public function down(): void
    {
        Schema::table('photos', function (Blueprint $table) {
            $table->dropColumn('tempat');
        });
    }
};
