<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Satu soal SKD. TWK/TIU punya satu kunci (benar = 5), TKP tiap opsi bernilai 1–5. */
class SkdSoal extends Model
{
    protected $table = 'skd_soal';

    protected $guarded = [];

    protected $casts = ['aktif' => 'boolean'];

    public const SUBTES = [
        'TWK' => ['Tes Wawasan Kebangsaan', '🏛️', 65],
        'TIU' => ['Tes Intelegensi Umum', '🧠', 80],
        'TKP' => ['Tes Karakteristik Pribadi', '🤝', 166],
    ];

    public const HURUF = ['A', 'B', 'C', 'D', 'E'];

    /** Jumlah soal tiap subtes di SKD asli (untuk estimasi nilai). */
    public const SOAL_SKD = ['TWK' => 30, 'TIU' => 35, 'TKP' => 45];

    protected static function booted(): void
    {
        // Sidik (cegah soal ganda) selalu mengikuti isi soal; TKP tidak punya kunci tunggal
        static::saving(function (SkdSoal $soal) {
            $soal->kunci = $soal->subtes === 'TKP' ? null : ($soal->kunci ?: null);
            $soal->sidik = self::sidikDari($soal->subtes, $soal->pertanyaan, $soal->opsi());
        });
    }

    public static function sidikDari(string $subtes, string $pertanyaan, array $opsi): string
    {
        return sha1($subtes . '|' . trim($pertanyaan) . '|' . implode('|', array_map('trim', $opsi)));
    }

    /** @return array<string, string> huruf asli => teks opsi */
    public function opsi(): array
    {
        $hasil = [];
        foreach (self::HURUF as $h) {
            $hasil[$h] = (string) $this->{'opsi_' . strtolower($h)};
        }

        return $hasil;
    }

    /** @return array<string, int> huruf => skor */
    public function petaSkor(): array
    {
        if ($this->subtes === 'TKP') {
            preg_match_all('/([A-E])\s*:\s*([1-5])/i', (string) $this->skor_tkp, $m, PREG_SET_ORDER);
            $peta = array_fill_keys(self::HURUF, 0);
            foreach ($m as [, $h, $s]) {
                $peta[strtoupper($h)] = (int) $s;
            }

            return $peta;
        }

        return array_map(fn ($h) => $h === $this->kunci ? 5 : 0, array_combine(self::HURUF, self::HURUF));
    }

    public function skorUntuk(?string $pilihan): int
    {
        return $pilihan ? ($this->petaSkor()[$pilihan] ?? 0) : 0;
    }

    /** Jawaban terbaik (kunci, atau opsi bernilai 5 untuk TKP). */
    public function jawabanTerbaik(): string
    {
        $peta = $this->petaSkor();
        arsort($peta);

        return (string) array_key_first($peta);
    }

    /** Urutan opsi diacak tetap per room supaya kunci nggak selalu di huruf yang sama. */
    public function urutanOpsi(string $benih): array
    {
        $huruf = self::HURUF;
        mt_srand(crc32($benih . '#' . $this->id));
        shuffle($huruf);
        mt_srand();

        return $huruf;
    }
}
