<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // trip_id kosong = struk trip yang sudah lewat (landing page)
    // trip_id terisi = struk estimasi biaya trip itu (halaman next trip)
    public function up(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->foreignId('trip_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('receipts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('trip_id');
        });
    }
};
