<?php

namespace App\Support\Skd;

use App\Models\SkdSoal;
use Illuminate\Support\Facades\DB;

/**
 * Impor bank soal dari .xlsx: satu sheet per subtes (TWK, TIU, TKP, TOEFL).
 * Kolom: id_soal, kategori, pertanyaan, naskah (Listening), opsi_a..opsi_e, kunci_jawaban | opsi_skor_5,
 *        bobot_benar | pemetaan_skor, pembahasan, trik_cepat.
 * Room tidak akan mengambil dua soal yang isinya sama (lihat SkdRoom::pilihSoal).
 */
class ImporSoal
{
    /**
     * Semua baris disimpan (termasuk yang isinya kembar), dikenali lewat kode soal.
     * Kode yang sudah ada diperbarui, jadi aman diimpor ulang. Baris tanpa kode
     * dikenali lewat isinya (sidik).
     *
     * @return array{baru: int, diperbarui: int, dilewati: int, kembar: int, per_subtes: array<string, int>}
     */
    public static function dariFile(string $path): array
    {
        $sheets = BacaXlsx::baca($path);
        $hasil = ['baru' => 0, 'diperbarui' => 0, 'dilewati' => 0, 'kembar' => 0, 'per_subtes' => []];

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
                    $kembar = SkdSoal::query()->where('sidik', $data['sidik'])
                        ->when($data['kode'], fn ($q) => $q->where('kode', '!=', $data['kode']))->exists();
                    $soal = $data['kode']
                        ? SkdSoal::query()->updateOrCreate(['kode' => $data['kode']], $data)
                        : SkdSoal::query()->firstOrCreate(['sidik' => $data['sidik']], $data);

                    if ($soal->wasRecentlyCreated) {
                        $hasil['baru']++;
                        $hasil['per_subtes'][$subtes] = ($hasil['per_subtes'][$subtes] ?? 0) + 1;
                        $hasil['kembar'] += $kembar ? 1 : 0;
                    } else {
                        $hasil['diperbarui']++;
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
        // TOEFL cukup 3–4 opsi (yang kosong di belakang); subtes lain wajib lima
        $terisi = array_values(array_filter($opsi, fn ($o) => $o !== ''));
        $urut = array_slice(array_values($opsi), 0, count($terisi)) === $terisi;
        if ($pertanyaan === '' || ($subtes === 'TOEFL' ? (count($terisi) < 3 || ! $urut) : count($terisi) < 5)) {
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
            if (! in_array($kunci, SkdSoal::HURUF, true) || $opsi[$kunci] === '') {
                return null;
            }
            // Sebagian baris di file bergeser satu kolom: bobot kosong, pembahasan ada di kolom bobot
            $bobot = $ambil('bobot_benar');
            if ($bobot !== '' && ! is_numeric($bobot)) {
                [$pembahasan, $trik] = [$bobot, $pembahasan !== '' ? $pembahasan : $trik];
            }
        }

        [$pertanyaan, $pembahasan] = self::betulkanJarak($pertanyaan, $pembahasan);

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
            // Naskah Listening yang dibacakan suara (opsional, hanya TOEFL)
            'naskah' => $ambil('naskah') ?: null,
            'sidik' => SkdSoal::sidikDari($subtes, $pertanyaan, $terisi, $ambil('naskah') ?: null),
            // Varian dari satu kasus yang sama (kolom opsional); satu room hanya mengambil satu per kelompok
            'kelompok' => $ambil('kelompok') ?: null,
        ];
    }

    /**
     * Di file, jarak berkoma terpotong (mis. 202,5 km tertulis 202 km), jadi 202 / 45 ≠ 4 jam 30 menit
     * dan kuncinya meleset semenit. Jarak dikembalikan dari waktu tempuh di pembahasan.
     */
    private static function betulkanJarak(string $pertanyaan, string $pembahasan): array
    {
        if (! preg_match('/adalah (\d+) km\b.*rata-rata (\d+) km\/jam/', $pertanyaan, $p)
            || ! preg_match('/= (\d+) jam (\d+) menit/', $pembahasan, $w)) {
            return [$pertanyaan, $pembahasan];
        }
        $jarak = $p[2] * ($w[1] + $w[2] / 60);
        if (abs($jarak - $p[1]) < 0.01 || abs($jarak - $p[1]) >= 1) {
            return [$pertanyaan, $pembahasan];
        }
        $tulis = rtrim(rtrim(number_format($jarak, 2, ',', ''), '0'), ',');

        return [
            str_replace("adalah {$p[1]} km", "adalah {$tulis} km", $pertanyaan),
            str_replace("= {$p[1]} / {$p[2]}", "= {$tulis} / {$p[2]}", $pembahasan),
        ];
    }
}
