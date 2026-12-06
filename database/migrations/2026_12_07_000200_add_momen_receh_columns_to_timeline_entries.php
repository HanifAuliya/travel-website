<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Tabel timeline_entries sekarang dipakai untuk "Momen Receh":
    // tiap momen punya emoji & (opsional) tersangka utamanya.
    public function up(): void
    {
        Schema::table('timeline_entries', function (Blueprint $table) {
            $table->string('ikon', 16)->default('🤣')->after('urutan');
            $table->foreignId('member_id')->nullable()->after('ikon')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('timeline_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('member_id');
            $table->dropColumn('ikon');
        });
    }
};
