<?php

namespace App\Support\Game;

use App\Models\GameRoom;
use Illuminate\Support\Collection;

/**
 * Rebut Galon: curi galon di markas lawan, bawa pulang. Yang lagi bawa galon nggak bisa ditangkap, tapi galonnya bisa direbut;
 * galon yang sudah di rak bisa dicuri balik. Nyelonong tanpa galon & ketangkap = dikurung sampai dibebasin teman. Menang = galon lawan habis; waktu habis = galon terbanyak.
 */
class Galon extends Arena
{
    public const KUNCI = 'galon';

    public const WAKTU = 300;

    public const UKURAN = [32, 18];

    public const TIM = [1 => 'Merah', 2 => 'Biru'];

    public const JUMLAH = 3;

    /** Tempat galon & kurungan di sisi tim 1; tim 2 dicerminkan. Kurungan ada di wilayah tim yang nangkep. */
    public const RAK = [2.6, 9];

    public const KURUNGAN = [3, 3];

    /** Yang jaga nggak boleh nongkrong sedekat ini dari galonnya sendiri */
    public const ZONA = 2.4;

    public const TANGKAP = 1.7;

    /** Habis ngerebut: sekian detik nggak bisa direbut balik */
    public const KEBAL = 1.6;

    public const LAMA_KURUNG = 25;

    public const BALIK = 8;

    public const NGEBUT = 1.2;

    public const JEDA_NGEBUT = 8;

    public const HALANGAN = [
        [6.5, 5, 7.6, 8, 'rak', 1], [6.5, 10.5, 7.6, 13.5, 'rak', 1], [10.5, 2.5, 13, 3.6, 'sofa', 0], [10.5, 8, 11.9, 10, 'server', 1], [10.5, 14.4, 13, 15.5, 'sofa', 2],
        [15, 5.4, 17, 7, 'mejabulat', 0], [15, 11, 17, 12.6, 'mejabulat', 0],
        [19, 2.5, 21.5, 3.6, 'sofa', 0], [20.1, 8, 21.5, 10, 'server', 1], [19, 14.4, 21.5, 15.5, 'sofa', 2], [24.4, 5, 25.5, 8, 'rak', 1], [24.4, 10.5, 25.5, 13.5, 'rak', 1],
    ];

    /** Titik [x, z] punya tim $tim */
    public static function sisi(array $titik, int $tim): array
    {
        return ['x' => $tim === 1 ? $titik[0] : self::UKURAN[0] - $titik[0], 'z' => $titik[1]];
    }

    private static function rak(int $tim, int $ke): array
    {
        // 0–2 baris depan, 3–5 baris belakang (hasil curian)
        return self::sisi([self::RAK[0] - 1.05 * intdiv($ke, 3), self::RAK[1] + ($ke % 3 - 1) * 1.0], $tim);
    }

    /** Jumlah galon tiap tim (yang lagi dibawa / jatuh masih punya pemilik terakhirnya) */
    private static function skor(array $s): array
    {
        $tim = array_count_values(array_column($s['galon'], 'tim'));

        return [1 => $tim[1] ?? 0, 2 => $tim[2] ?? 0];
    }

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $tim = $awal = [];
        foreach ($pemain->shuffle()->values() as $i => $p) {
            $p->update(['tim' => $tim[$p->id] = $i % 2 + 1]);
            $q = self::sisi([5, 5 + intdiv($i, 2) * 2.4], $tim[$p->id]);
            $awal[$p->id] = [$q['x'], $q['z'], $tim[$p->id] === 1 ? M_PI / 2 : -M_PI / 2];
        }
        $galon = [];
        foreach ([1, 2] as $t) {
            for ($i = 0; $i < self::JUMLAH; $i++) {
                $galon[] = ['tim' => $t, 'ke' => $i, ...self::rak($t, $i), 'bawa' => null, 'jatuh' => null];
            }
        }
        $this->buka($room, $awal, [
            'tim' => $tim, 'galon' => $galon, 'kurung' => [], 'kebal' => [],
            'catatan' => array_fill_keys(array_keys($tim), ['curi' => 0, 'rebut' => 0, 'tangkap' => 0, 'bebas' => 0]),
        ], ['tim' => $tim]);

        return null;
    }

    /** Lagi di wilayah tim lawannya? */
    private static function nyelonong(array $p, int $tim): bool
    {
        return $tim === 1 ? $p['x'] > self::UKURAN[0] / 2 : $p['x'] < self::UKURAN[0] / 2;
    }

    protected static function langkah(array &$s, float $kini, ?int $id = null, ?string $aksi = null): void
    {
        foreach ($s['galon'] as &$g) {
            if ($g['bawa'] && $kini - $s['p'][$g['bawa']]['lihat'] > 10) { // pembawanya ngilang (HP mati / keluar)
                $q = $s['p'][$g['bawa']];
                $g = [...$g, 'x' => $q['x'], 'z' => $q['z'], 'bawa' => null, 'jatuh' => $kini];
            }
            if ($g['jatuh'] && $kini - $g['jatuh'] > self::BALIK) {
                $g = [...$g, ...self::rak($g['tim'], $g['ke']), 'jatuh' => null];
                self::catat($s, ['j' => 'balik', 't' => $g['tim']]);
            }
        }
        unset($g);
        foreach ($s['kurung'] as $k => $sampai) {
            if ($kini >= $sampai) {
                self::bebaskan($s, $k, null, $kini);
            }
        }
        if (! $id || isset($s['kurung'][$id])) {
            return;
        }
        $tim = $s['tim'][$id];
        $lawan = 3 - $tim;
        $p = $s['p'][$id];
        $bawa = collect($s['galon'])->search(fn ($g) => $g['bawa'] === $id);
        if ($aksi === 'ngebut' && $bawa === false) {
            self::pakai($s, $id, 'ngebut', $kini, self::NGEBUT + self::JEDA_NGEBUT);
        }
        // Lawan bawa galon: rebut galonnya (di mana pun). Nggak bawa & nyelonong ke wilayah kita: tangkap
        if ($aksi === 'tangkap' && $bawa === false && self::pakai($s, $id, 'tangkap', $kini, 1.2)) {
            $rak = self::sisi(self::RAK, $tim);
            $dekat = collect($s['p'])->filter(fn ($q, $k) => $s['tim'][$k] === $lawan && ! isset($s['kurung'][$k])
                && self::jarak($p, $q) < self::TANGKAP && self::jarak($q, $rak) > self::ZONA)->sortBy(fn ($q) => self::jarak($p, $q));
            $pembawa = array_column($s['galon'], 'bawa');
            $kena = self::nyelonong($p, $tim) ? null : $dekat->keys()->first(fn ($k) => self::nyelonong($s['p'][$k], $lawan) && ! in_array($k, $pembawa, true));
            $korban = $dekat->keys()->first(fn ($k) => in_array($k, $pembawa, true) && $kini >= ($s['kebal'][$k] ?? 0));
            if ($korban) {
                $bawa = array_search($korban, $pembawa, true);
                $s['galon'][$bawa]['bawa'] = $id;
                $s['kebal'][$id] = $kini + self::KEBAL;
                $s['catatan'][$id]['rebut'] = ($s['catatan'][$id]['rebut'] ?? 0) + 1;
                self::catat($s, ['j' => 'rebut', 'p' => $id, 'k' => $korban]);
            } elseif ($kena) {
                $q = self::sisi(self::KURUNGAN, $tim);
                self::pindah($s, $kena, $q['x'], $q['z'], $kini);
                $s['kurung'][$kena] = $kini + self::LAMA_KURUNG;
                $s['catatan'][$id]['tangkap']++;
                self::catat($s, ['j' => 'tangkap', 'p' => $id, 'k' => $kena]);
            } else {
                self::catat($s, ['j' => 'luput', 'p' => $id]);
            }
        }
        // Bebasin teman: sentuh kurungan di wilayah lawan
        if (self::jarak($p, self::sisi(self::KURUNGAN, $lawan)) < 2.6) {
            foreach (array_keys($s['kurung']) as $k) {
                if ($s['tim'][$k] === $tim) {
                    self::bebaskan($s, $k, $id, $kini);
                    $s['catatan'][$id]['bebas']++;
                }
            }
        }
        foreach ($s['galon'] as $i => &$g) {
            if ($g['bawa'] === $id) {
                [$g['x'], $g['z']] = [$p['x'], $p['z']];
                if (self::jarak($p, self::sisi(self::RAK, $tim)) < 2.8) {
                    if ($g['tim'] === $tim) { // galon sendiri yang berhasil direbut balik
                        $g = [...$g, ...self::rak($tim, $g['ke']), 'bawa' => null];
                        self::catat($s, ['j' => 'balik', 't' => $tim, 'p' => $id]);
                    } else {
                        $isi = array_column(array_filter($s['galon'], fn ($q) => $q['tim'] === $tim), 'ke');
                        $ke = min(array_diff(range(0, 2 * self::JUMLAH - 1), $isi));
                        $g = [...$g, ...self::rak($tim, $ke), 'tim' => $tim, 'ke' => $ke, 'bawa' => null];
                        $s['catatan'][$id]['curi']++;
                        self::catat($s, ['j' => 'dapat', 'p' => $id, 'k' => $i]);
                    }
                }
            } elseif (! $g['bawa'] && self::jarak($p, $g) < 1.2) {
                if ($g['tim'] === $tim && $g['jatuh'] && $kini - $g['jatuh'] > 1) { // galon sendiri yang jatuh: balikin (sedetik dulu, biar sempat direbut)
                    $g = [...$g, ...self::rak($tim, $g['ke']), 'jatuh' => null];
                    self::catat($s, ['j' => 'balik', 't' => $tim, 'p' => $id]);
                } elseif ($g['tim'] === $lawan && $bawa === false) {
                    $g = [...$g, 'bawa' => $id, 'jatuh' => null];
                    $bawa = $i;
                    self::catat($s, ['j' => 'curi', 'p' => $id]);
                }
            }
        }
        unset($g);
        if (min(self::skor($s)) === 0) {
            $s['tamat'] = $kini;
        }
    }

    private static function bebaskan(array &$s, int $id, ?int $oleh, float $kini): void
    {
        unset($s['kurung'][$id]);
        $q = self::sisi([5, 9], $s['tim'][$id]);
        if ($oleh) { // keluar di samping kurungan, bareng penolongnya
            $q = ['x' => $s['p'][$oleh]['x'], 'z' => $s['p'][$oleh]['z']];
        }
        self::pindah($s, $id, $q['x'], $q['z'], $kini);
        self::catat($s, ['j' => 'bebas', 'p' => $id, 'd' => $oleh]);
    }

    protected static function tampil(array $s, float $kini, int $id): array
    {
        return [
            ['skor' => self::skor($s), 'galon' => array_map(fn ($g) => [$g['tim'], round($g['x'], 2), round($g['z'], 2), $g['bawa'] ?? 0, $g['jatuh'] ? 1 : 0], $s['galon'])],
            // [dikurung sampai, bawa galon?, kebal direbut sampai]
            collect($s['p'])->map(fn ($p, $k) => [round($s['kurung'][$k] ?? 0, 3), in_array($k, array_column($s['galon'], 'bawa'), true) ? 1 : 0, round($s['kebal'][$k] ?? 0, 3)])->all(),
        ];
    }

    protected static function hasil(array $s): array
    {
        $skor = self::skor($s);
        $b = $skor[1] <=> $skor[2];
        $juara = $b ? ($b > 0 ? 1 : 2) : null;

        return [$juara ? (string) $juara : 'seri', $juara ? array_keys($s['tim'], $juara, true) : [], ['skor' => $skor, 'catatan' => $s['catatan']]];
    }
}
