<?php

namespace App\Support\Skd;

use App\Models\SkdSoal;
use Illuminate\Support\Facades\DB;

/**
 * Impor bank soal dari .xlsx: satu sheet per subtes (TWK, TIU, TKP).
 * Kolom: id_soal, kategori, pertanyaan, opsi_a..opsi_e, kunci_jawaban | opsi_skor_5,
 *        bobot_benar | pemetaan_skor, pembahasan, trik_cepat.
 * Soal yang isinya sama persis (soal + opsi) hanya disimpan sekali.
 */
class ImporSoal
{
    /** @return array{baru: int, ganda: int, dilewati: int, per_subtes: array<string, int>} */
    public static function dariFile(string $path): array
    {
        $sheets = BacaXlsx::baca($path);
        $hasil = ['baru' => 0, 'ganda' => 0, 'dilewati' => 0, 'per_subtes' => []];

        DB::transaction(function () use ($sheets, &$hasil) {
            foreach ($sheets as $nama => $baris) {
                $subtes = strtoupper(trim($nama));
                if (! isset(SkdSoal::SUBTES[$subtes]) || count($baris) < 2) {
                    continue;
                }
                $judul = array_map(fn ($j) => strtolower(trim($j)), array_shift($baris));
                foreach ($baris as $b) {
                    $data = self::rapikan($subtes, $judul, $b);
                    if (! $data) {
                        $hasil['dilewati']++;

                        continue;
                    }
                    $soal = SkdSoal::query()->firstOrCreate(['sidik' => $data['sidik']], $data);
                    if ($soal->wasRecentlyCreated) {
                        $hasil['baru']++;
                        $hasil['per_subtes'][$subtes] = ($hasil['per_subtes'][$subtes] ?? 0) + 1;
                    } else {
                        $hasil['ganda']++;
                    }
                }
            }
        });

        return $hasil;
    }

    private static function rapikan(string $subtes, array $judul, array $b): ?array
    {
        $ambil = function (string $kolom) use ($judul, $b): string {
            $i = array_search($kolom, $judul, true);

            return $i === false ? '' : trim((string) ($b[$i] ?? ''));
        };

        $pertanyaan = $ambil('pertanyaan');
        $opsi = [];
        foreach (SkdSoal::HURUF as $h) {
            $opsi[$h] = $ambil('opsi_' . strtolower($h));
        }
        if ($pertanyaan === '' || in_array('', $opsi, true)) {
            return null;
        }

        $pembahasan = $ambil('pembahasan');
        $trik = $ambil('trik_cepat');
        $kunci = null;
        $skorTkp = null;

        if ($subtes === 'TKP') {
            $skorTkp = $ambil('pemetaan_skor');
            if (preg_match_all('/[A-E]\s*:\s*[1-5]/i', $skorTkp) !== 5) {
                return null;
            }
        } else {
            $kunci = strtoupper($ambil('kunci_jawaban'));
            if (! in_array($kunci, SkdSoal::HURUF, true)) {
                return null;
            }
            // Sebagian baris di file bergeser satu kolom: bobot kosong, pembahasan ada di kolom bobot
            $bobot = $ambil('bobot_benar');
            if ($bobot !== '' && ! is_numeric($bobot)) {
                [$pembahasan, $trik] = [$bobot, $pembahasan !== '' ? $pembahasan : $trik];
            }
        }

        return [
            'kode' => $ambil('id_soal') ?: null,
            'subtes' => $subtes,
            'kategori' => $ambil('kategori') ?: 'Umum',
            'pertanyaan' => $pertanyaan,
            'opsi_a' => $opsi['A'], 'opsi_b' => $opsi['B'], 'opsi_c' => $opsi['C'], 'opsi_d' => $opsi['D'], 'opsi_e' => $opsi['E'],
            'kunci' => $kunci,
            'skor_tkp' => $skorTkp,
            'pembahasan' => $pembahasan ?: null,
            'trik' => $trik ?: null,
            'sidik' => SkdSoal::sidikDari($subtes, $pertanyaan, $opsi),
        ];
    }
}
