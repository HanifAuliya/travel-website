<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    public $timestamps = false;
    public $incrementing = false;
    protected $primaryKey = 'key';
    protected $keyType = 'string';
    protected $guarded = [];

    /** Semua teks situs yang bisa diubah di admin: key => [nama di admin, isi bawaan]. */
    public const DAFTAR = [
        'gang_name' => ['Nama geng', '8 KEPALA, 1 ARAH'],
        'gang_tagline' => ['Tagline (di bawah nama)', 'bukan wacana lagi!'],
        'hero_desc' => ['Hero: paragraf pembuka', ''],
        'hero_quote' => ['Hero: kutipan', ''],
        'hero_video' => ['Hero: video (path di public/, mis. video/landing.mp4)', 'video/landing.mov'],
        'hero_foto_kiri' => ['Hero: foto polaroid kiri (path di public/ atau URL)', 'images/kenangan/geng-1.jpg'],
        'hero_foto_kiri_teks' => ['Hero: tulisan di bawah foto kiri', 'Formasi lengkap sebelum tepar!'],
        'hero_foto_kanan' => ['Hero: foto polaroid kanan (path di public/ atau URL)', 'images/kenangan/geng-2.jpg'],
        'hero_foto_kanan_teks' => ['Hero: tulisan di bawah foto kanan', 'Ketawa bareng, kerja belakangan'],
        'hero_stat3_angka' => ['Hero: angka statistik ke-3', '100+'],
        'hero_stat3_label' => ['Hero: label statistik ke-3', 'Drama Nyasar'],
        'hero_stat4_angka' => ['Hero: angka statistik ke-4', '∞'],
        'hero_stat4_label' => ['Hero: label statistik ke-4', 'Gelas Kopi'],
        'struk_intro' => ['Struk Trip: kata pengantar', 'Ini dia catatan perjalanan terakhir kita bareng-bareng. Dari bensin, tiket, sampai jajan yang nggak penting, semua tercatat di sini. Plus hitungan patungannya, biar nggak ada yang ngutang diam-diam.'],
        'footer_quote' => ['Footer: kutipan penutup', ''],
    ];

    /** Nama yang mudah dibaca untuk tabel admin. */
    public function getNamaAttribute(): string
    {
        return self::DAFTAR[$this->key][0] ?? $this->key;
    }

    /** Ambil satu pengaturan, atau nilai bawaan kalau belum ada. */
    public static function get(string $key, ?string $default = null): ?string
    {
        return static::query()->whereKey($key)->value('value') ?? $default;
    }
}
