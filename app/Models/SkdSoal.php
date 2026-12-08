<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Satu soal latihan. TWK/TIU/TOEFL punya satu kunci (benar = 5), TKP tiap opsi bernilai 1–5. Soal TOEFL cukup 3–4 opsi. */
class SkdSoal extends Model
{
    protected $table = 'skd_soal';

    protected $guarded = [];

    protected $casts = ['aktif' => 'boolean'];

    public const SUBTES = [
        'TWK' => ['Tes Wawasan Kebangsaan', '🏛️', 65],
        'TIU' => ['Tes Intelegensi Umum', '🧠', 80],
        'TKP' => ['Tes Karakteristik Pribadi', '🤝', 166],
        // Bukan bagian SKD: tanpa passing grade, nilainya diperkirakan ke skala TOEFL ITP
        'TOEFL' => ['TOEFL ITP (Listening, Structure & Reading)', '📘', null],
    ];

    /** Subtes yang memang bagian SKD (punya passing grade). */
    public static function subtesSkd(): array
    {
        return array_filter(self::SUBTES, fn ($s) => $s[2] !== null);
    }

    public const HURUF = ['A', 'B', 'C', 'D', 'E'];

    /** Jumlah soal tiap subtes di SKD asli (untuk estimasi nilai). */
    public const SOAL_SKD = ['TWK' => 30, 'TIU' => 35, 'TKP' => 45];

    protected static function booted(): void
    {
        // Sidik (cegah soal ganda) selalu mengikuti isi soal; TKP tidak punya kunci tunggal
        static::saving(function (SkdSoal $soal) {
            $soal->kunci = $soal->subtes === 'TKP' ? null : ($soal->kunci ?: null);
            // Kolom opsi tidak boleh null; opsi yang tidak dipakai (soal TOEFL 4 opsi) disimpan kosong
            foreach (self::HURUF as $h) {
                $soal->{'opsi_' . strtolower($h)} ??= '';
            }
            $soal->naskah = trim((string) $soal->naskah) ?: null;
            $soal->sidik = self::sidikDari($soal->subtes, $soal->pertanyaan, $soal->opsi(), $soal->naskah);
        });
    }

    /** Naskah ikut dihitung: soal Listening perintahnya sama semua, pembedanya ada di percakapan. */
    public static function sidikDari(string $subtes, string $pertanyaan, array $opsi, ?string $naskah = null): string
    {
        return sha1($subtes . '|' . trim($pertanyaan) . ($naskah ? '|' . trim($naskah) : '') . '|' . implode('|', array_map('trim', $opsi)));
    }

    /**
     * Naskah Listening dipecah per baris pembicara. Format tiap baris "M: …" (pria), "W: …" (wanita),
     * "N: …" (narator, mis. pertanyaannya). Baris tanpa label ikut pembicara sebelumnya.
     *
     * @return list<array{0: string, 1: string}> [pembicara, teks]
     */
    public static function barisNaskah(?string $naskah): array
    {
        $hasil = [];
        foreach (preg_split('/\R/', (string) $naskah) as $baris) {
            $baris = trim($baris);
            if ($baris === '') {
                continue;
            }
            if (preg_match('/^(M|W|N|Q)\s*:\s*(.+)$/i', $baris, $m)) {
                $hasil[] = [strtoupper($m[1]) === 'Q' ? 'N' : strtoupper($m[1]), $m[2]];
            } elseif ($hasil) {
                $hasil[array_key_last($hasil)][1] .= ' ' . $baris;
            } else {
                $hasil[] = ['N', $baris];
            }
        }

        return $hasil;
    }

    /** Kunci pengelompokan Listening: percakapan tanpa baris pertanyaan narator (Part B/C berbagi satu percakapan). */
    public function kunciPercakapan(): string
    {
        $isi = array_filter(self::barisNaskah($this->naskah), fn ($b) => $b[0] !== 'N' || ! str_ends_with($b[1], '?'));

        return md5(json_encode(array_values($isi)));
    }

    /** @return array<string, string> huruf asli => teks opsi (opsi kosong dilewati, mis. soal TOEFL yang hanya 4 opsi) */
    public function opsi(): array
    {
        $hasil = [];
        foreach (self::HURUF as $h) {
            $isi = (string) $this->{'opsi_' . strtolower($h)};
            if (trim($isi) !== '') {
                $hasil[$h] = $isi;
            }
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
        $huruf = array_keys($this->opsi());
        mt_srand(crc32($benih . '#' . $this->id));
        shuffle($huruf);
        mt_srand();

        return $huruf;
    }
}
