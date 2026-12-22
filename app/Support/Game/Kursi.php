<?php

namespace App\Support\Game;

use App\Models\GameRoom;
use Illuminate\Support\Collection;

/** Rebutan Kursi: semua muter, lampu merah nyala → rebutan duduk. Kursinya beroda, bisa ditendang. Kursi selalu kurang satu. */
class Kursi extends Arena
{
    public const KUNCI = 'kursi';

    public const WAKTU = 600;

    public const UKURAN = [18, 18];

    public const TENGAH = 9;

    /** Jari-jari lintasan muter, batas luar arena, kecepatan sudut */
    public const LINTAS = 5.6;

    public const LUAR = 7.4;

    public const PUTAR = 0.85;

    public const LAMA_REBUT = 15;

    public const JEDA_BABAK = 4;

    public const JEDA_TENDANG = 1.6;

    private const DORONG = 13;

    private const REM = 3;

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $ids = $pemain->pluck('id')->shuffle()->values();
        $awal = $ids->mapWithKeys(fn ($id, $i) => [$id => [...self::titikPutar($i, $ids->count(), 0), 0]])->all();
        $this->buka($room, $awal, [
            'babak' => 0, 'mode' => 'jeda', 'sejak' => 0, 'sampai' => 0, 'hidup' => $ids->all(), 'kursi' => [], 'gugur' => [],
            'catatan' => $ids->mapWithKeys(fn ($id) => [$id => ['tendang' => 0, 'duduk' => 0, 'cepat' => null]])->all(),
        ], []);

        return null;
    }

    public static function titikPutar(int $i, int $n, float $lama): array
    {
        $a = 2 * M_PI * $i / max(1, $n) + $lama * self::PUTAR;

        return [self::TENGAH + sin($a) * self::LINTAS, self::TENGAH + cos($a) * self::LINTAS];
    }

    /** Posisi kursi sekarang: meluncur lalu melambat, mentok di pinggir arena. */
    public static function posisi(array $k, float $kini): array
    {
        $f = (1 - exp(-self::REM * max(0, $kini - $k['t']))) / self::REM;
        $x = $k['x'] + $k['vx'] * $f - self::TENGAH;
        $z = $k['z'] + $k['vz'] * $f - self::TENGAH;
        $r = max(1, hypot($x, $z) / (self::LUAR - 0.5));

        return ['x' => self::TENGAH + $x / $r, 'z' => self::TENGAH + $z / $r];
    }

    protected static function langkah(array &$s, float $kini, ?int $id = null, ?string $aksi = null): void
    {
        if ($s['mode'] === 'jeda' && $kini >= $s['sampai']) {
            $n = count($s['hidup']) - 1;
            $s['babak']++;
            $s['mode'] = 'putar';
            $s['sejak'] = $kini;
            $s['sampai'] = $kini + random_int(45, 110) / 10;
            // Kursi melingkar di tengah; makin sedikit makin rapat
            $s['kursi'] = array_map(function ($i) use ($n, $kini) {
                $a = 2 * M_PI * $i / max(1, $n) + 0.4;
                $r = $n === 1 ? 0 : 1.1 + $n * 0.17;

                return ['x' => self::TENGAH + sin($a) * $r, 'z' => self::TENGAH + cos($a) * $r, 'vx' => 0, 'vz' => 0, 't' => $kini, 'duduk' => null];
            }, range(0, $n - 1));
        }
        if ($s['mode'] === 'putar' && $kini >= $s['sampai']) {
            foreach ($s['hidup'] as $i => $k) {
                [$x, $z] = self::titikPutar($i, count($s['hidup']), $kini - $s['sejak']);
                self::pindah($s, $k, $x, $z, $kini);
            }
            $s['mode'] = 'rebut';
            $s['sejak'] = $kini;
            $s['sampai'] = $kini + self::LAMA_REBUT;
            self::catat($s, ['j' => 'merah']);
        }
        if ($s['mode'] !== 'rebut') {
            return;
        }
        if ($id && in_array($id, $s['hidup'], true) && ! in_array($id, array_column($s['kursi'], 'duduk'), true) && in_array($aksi, ['duduk', 'tendang'], true)) {
            $p = $s['p'][$id];
            $dekat = collect($s['kursi'])->filter(fn ($k) => ! $k['duduk'])->map(fn ($k) => self::jarak($p, self::posisi($k, $kini)))->sort();
            $i = $dekat->keys()->first();
            if ($i !== null && $aksi === 'duduk' && $dekat[$i] < 1.5) {
                $q = self::posisi($s['kursi'][$i], $kini);
                $s['kursi'][$i] = [...$q, 'vx' => 0, 'vz' => 0, 't' => $kini, 'duduk' => $id];
                self::pindah($s, $id, $q['x'], $q['z'], $kini);
                $lama = round($kini - $s['sejak'], 1);
                $s['catatan'][$id]['duduk']++;
                $s['catatan'][$id]['cepat'] = min($s['catatan'][$id]['cepat'] ?? 99, $lama);
                self::catat($s, ['j' => 'duduk', 'p' => $id]);
            } elseif ($i !== null && $aksi === 'tendang' && $dekat[$i] < 1.9 && self::pakai($s, $id, 'tendang', $kini, self::JEDA_TENDANG)) {
                $q = self::posisi($s['kursi'][$i], $kini);
                $j = max(0.01, self::jarak($p, $q));
                $s['kursi'][$i] = [...$q, 'vx' => ($q['x'] - $p['x']) / $j * self::DORONG, 'vz' => ($q['z'] - $p['z']) / $j * self::DORONG, 't' => $kini, 'duduk' => null];
                $s['catatan'][$id]['tendang']++;
                self::catat($s, ['j' => 'tendang', 'p' => $id, 'k' => $i]);
            }
        }
        $duduk = array_values(array_filter(array_column($s['kursi'], 'duduk')));
        if (count($duduk) < count($s['kursi']) && $kini < $s['sampai']) {
            return;
        }
        // Nggak ada yang duduk sama sekali: babaknya diulang
        $gugur = $duduk ? array_values(array_diff($s['hidup'], $duduk)) : [];
        foreach ($gugur as $k) {
            $s['gugur'][] = $k;
            self::catat($s, ['j' => 'gugur', 'p' => $k]);
        }
        $s['hidup'] = array_values(array_diff($s['hidup'], $gugur));
        $s['mode'] = 'jeda';
        $s['sampai'] = $kini + self::JEDA_BABAK;
        if (count($s['hidup']) === 1) {
            $s['tamat'] = $kini;
        }
    }

    protected static function tampil(array $s, float $kini, int $id): array
    {
        $n = count($s['hidup']);

        return [
            // Kapan lampu merahnya nyala nggak dikirim
            ['babak' => $s['babak'], 'mode' => $s['mode'], 'sejak' => round($s['sejak'], 3), 'sampai' => $s['mode'] === 'putar' ? 0 : round($s['sampai'], 3), 'hidup' => $s['hidup'],
                'kursi' => array_map(fn ($k) => [round($k['x'], 2), round($k['z'], 2), round($k['vx'], 2), round($k['vz'], 2), round($k['t'], 3), $k['duduk'] ?? 0], $s['kursi'])],
            collect($s['p'])->map(fn ($p, $k) => [in_array($k, $s['hidup'], true) ? 1 : 0, (int) array_search($k, $s['hidup'], true), $n])->all(),
        ];
    }

    protected static function hasil(array $s): array
    {
        $juara = count($s['hidup']) === 1 ? $s['hidup'] : [];

        return [$juara ? 'juara' : 'seri', $juara, ['urutan' => [...$s['hidup'], ...array_reverse($s['gugur'])], 'catatan' => $s['catatan'], 'babak' => $s['babak']]];
    }
}
