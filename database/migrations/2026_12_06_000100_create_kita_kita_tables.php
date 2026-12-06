<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pengaturan umum situs (nama geng, deskripsi hero, dll.)
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
        });

        // 8 anggota squad
        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('urutan')->default(0);
            $table->string('name');
            $table->string('nickname');
            $table->string('habit');
            $table->text('bio');
            $table->string('quote');
            $table->string('fun_fact');
            $table->string('avatar');                     // path di public/ atau URL
            $table->string('avatar_fallback')->nullable(); // foto cadangan kalau avatar belum ada
            $table->timestamps();
        });

        // Galeri polaroid
        Schema::create('photos', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->string('title');
            $table->string('tab');
            $table->string('image');
            $table->string('handnote');
            $table->string('credit');
            $table->string('date_label');
            $table->text('story');
            $table->timestamps();
        });

        // Timeline & momen receh
        Schema::create('timeline_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->string('day_label');
            $table->string('title');
            $table->text('description');
            $table->timestamps();
        });

        // Peta jejak perjalanan
        Schema::create('stops', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->string('nama');
            $table->string('daerah');
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->string('tanggal_label');
            $table->text('catatan');
            $table->string('foto')->nullable();
            $table->boolean('titik_awal')->default(false);
            $table->timestamps();
        });

        // Malam penghargaan
        Schema::create('awards', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->string('ikon', 16);
            $table->string('kategori');
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->text('alasan');
            $table->timestamps();
        });

        // Trip berikutnya (hitung mundur)
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('maskapai')->default('8 KEPALA AIR');
            $table->string('asal');
            $table->string('kode_asal', 4);
            $table->string('tujuan');
            $table->string('kode_tujuan', 4);
            $table->dateTime('berangkat_at');   // disimpan dalam zona waktu aplikasi
            $table->dateTime('hitung_dari');
            $table->string('gate')->nullable();
            $table->text('catatan')->nullable();
            $table->boolean('is_next')->default(false);
            $table->timestamps();
        });

        // Checklist persiapan (dibagi bersama, bukan per browser lagi)
        Schema::create('checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->string('label');
            $table->boolean('done')->default(false);
            $table->timestamps();
        });

        // Struk trip
        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->string('judul')->default('Jilid 1');
            $table->string('toko');
            $table->string('alamat');
            $table->string('nomor');
            $table->string('periode');
            $table->string('kasir');
            $table->unsignedTinyInteger('jumlah_orang')->default(8);
            $table->unsignedBigInteger('kas_terkumpul')->default(0);
            $table->text('pesan')->nullable();
            $table->json('anotasi')->nullable(); // [{teks, sisi, baris}]
            $table->timestamps();
        });

        Schema::create('receipt_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('receipt_id')->constrained()->cascadeOnDelete();
            $table->enum('jenis', ['statistik', 'pengeluaran']);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->string('item');
            $table->string('qty')->nullable();
            $table->string('satuan')->nullable();
            $table->unsignedBigInteger('harga')->nullable();
            $table->timestamps();
        });

        // Buku tamu / drop kenangan (tersimpan bersama untuk semua pengunjung)
        Schema::create('guestbook_notes', function (Blueprint $table) {
            $table->id();
            $table->string('author', 60);
            $table->string('title', 80);
            $table->text('message');
            $table->string('color', 40)->default('bg-white');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['guestbook_notes', 'receipt_lines', 'receipts', 'checklist_items', 'trips', 'awards', 'stops', 'timeline_entries', 'photos', 'members', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
