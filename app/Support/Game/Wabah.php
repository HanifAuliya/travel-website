<?php

namespace App\Support\Game;

use App\Models\GameRoom;
use Illuminate\Support\Collection;

/** Wabah Bersin: satu orang pilek ngejar yang sehat. Kena bersin = ikut pilek & ikut ngejar. Sehat terakhir menang. */
class Wabah extends Arena
{
    public const KUNCI = 'wabah';

    public const WAKTU = 180;

    public const UKURAN = [28, 20];

    public const HALANGAN = [
        [4, 3.5, 7.5, 4.6, 'resepsionis', 0], [12, 3, 13.2, 6.5, 'lemariobat', 1], [17, 3.6, 19.4, 4.6, 'ranjang', 0], [22.5, 2.5, 23.7, 6, 'lemariobat', 1],
        [3, 8.5, 4.1, 11.5, 'rak', 1], [7.5, 8, 10.5, 9.4, 'mejapanjang', 0], [13, 9, 15, 11, 'akuarium', 0], [18, 9.5, 21, 10.9, 'mejapanjang', 0], [24, 9, 25.1, 12, 'rak', 1],
        [5, 14.5, 7.4, 15.5, 'ranjang', 0], [10, 13.5, 11.2, 17, 'lemariobat', 1], [15.5, 14.6, 18.5, 16, 'pingpong', 0], [21.5, 14.5, 24, 15.5, 'sofa', 2],
    ];

    public const MASKER = [[2, 2], [15, 2], [26, 2.5], [6, 11.8], [16.5, 7.4], [22.5, 8], [2.5, 17.5], [13.3, 15.5], [20, 18], [26, 17.5]];

    public const ANCANG = 0.45;

    public const JARAK = 3.4;

    public const JEDA = 2.6;

    /** Baru ketularan: diam dulu sekian detik */
    public const TULAR = 2.2;

    public const NGEBUT = 1.2;

    public const JEDA_NGEBUT = 8;

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        $ids = $pemain->pluck('id');
        $kali = $room->isi('wabah_kali', []);
        $pilek = $ids->shuffle()->sortBy(fn ($id) => $kali[$id] ?? 0)->first();
        $kali[$pilek] = ($kali[$pilek] ?? 0) + 1;
        $titik = collect([[2, 2], [26, 2], [2, 18], [26, 18], [9.5, 2], [19, 18], [9, 18]])->shuffle()->values();
        $awal = [$pilek => [14, 7.6, 0]];
        foreach ($ids->reject(fn ($id) => $id === $pilek)->values() as $i => $id) {
            $awal[$id] = [...$titik[$i], 0];
        }
        $this->buka($room, $awal, [
            'pilek' => [$pilek => 0], 'awal_pilek' => $pilek, 'masker' => [], 'pakai' => [], 'bersin' => [], 'tebar' => 0,
            'catatan' => $ids->mapWithKeys(fn ($id) => [$id => ['tular' => 0, 'masker' => 0, 'bersin' => 0, 'tahan' => 0]])->all(),
        ], ['pilek' => $pilek, 'wabah_kali' => $kali]);

        return null;
    }

    protected static function langkah(array &$s, float $kini, ?int $id = null, ?string $aksi = null): void
    {
        if ($kini >= $s['tebar']) {
            $kosong = array_values(array_diff(array_keys(self::MASKER), $s['masker']));
            if ($kosong && count($s['masker']) < 4) {
                $s['masker'][] = $kosong[array_rand($kosong)];
            }
            $s['tebar'] = $kini + ($s['tebar'] ? 9 : 1);
        }
        if ($id && ! isset($s['pilek'][$id])) {
            if ($aksi === 'ngebut') {
                self::pakai($s, $id, 'ngebut', $kini, self::NGEBUT + self::JEDA_NGEBUT);
            }
            foreach ($s['masker'] as $i => $m) {
                if (empty($s['pakai'][$id]) && hypot($s['p'][$id]['x'] - self::MASKER[$m][0], $s['p'][$id]['z'] - self::MASKER[$m][1]) < 1.1) {
                    unset($s['masker'][$i]);
                    $s['masker'] = array_values($s['masker']);
                    $s['pakai'][$id] = true;
                    $s['catatan'][$id]['masker']++;
                    self::catat($s, ['j' => 'masker', 'p' => $id]);
                    break;
                }
            }
        }
        if ($id && $aksi === 'bersin' && isset($s['pilek'][$id]) && $kini >= $s['pilek'][$id] && self::pakai($s, $id, 'bersin', $kini, self::JEDA)) {
            $s['bersin'][] = ['p' => $id, 't' => $kini + self::ANCANG];
            $s['catatan'][$id]['bersin']++;
            self::catat($s, ['j' => 'hah', 'p' => $id]);
        }
        foreach ($s['bersin'] as $i => $b) {
            if ($kini < $b['t']) {
                continue;
            }
            unset($s['bersin'][$i]);
            $p = $s['p'][$b['p']];
            self::catat($s, ['j' => 'choo', 'p' => $b['p'], 'x' => round($p['x'], 2), 'z' => round($p['z'], 2), 'a' => round($p['a'], 2)]);
            foreach ($s['p'] as $k => $q) {
                $j = self::jarak($p, $q);
                if (isset($s['pilek'][$k]) || $j > self::JARAK) {
                    continue;
                }
                $arah = $j < 0.9 ? 1 : (($q['x'] - $p['x']) * sin($p['a']) + ($q['z'] - $p['z']) * cos($p['a'])) / $j;
                if ($arah < 0.72 || self::kehalang($p['x'], $p['z'], $q['x'], $q['z'])) {
                    continue;
                }
                if (! empty($s['pakai'][$k])) {
                    unset($s['pakai'][$k]);
                    self::catat($s, ['j' => 'selamat', 'p' => $k]);

                    continue;
                }
                $s['pilek'][$k] = $kini + self::TULAR;
                $s['catatan'][$b['p']]['tular']++;
                $s['catatan'][$k]['tahan'] = round($kini - $s['mulai']);
                self::catat($s, ['j' => 'tular', 'p' => $k, 'd' => $b['p']]);
            }
        }
        $s['bersin'] = array_values($s['bersin']);
        // Semua yang pilek ngilang (HP mati / keluar): penyakitnya pindah biar tetap ada yang ngejar
        $hidup = array_keys(array_filter($s['p'], fn ($p) => $kini - $p['lihat'] < 10));
        $calon = array_values(array_diff($hidup, array_keys($s['pilek'])));
        if ($kini - $s['mulai'] > 10 && count($calon) > 1 && ! array_intersect($hidup, array_keys($s['pilek']))) {
            $k = $calon[array_rand($calon)];
            $s['pilek'][$k] = $kini + self::TULAR;
            self::catat($s, ['j' => 'tular', 'p' => $k]);
        }
        $sehat = count($s['p']) - count($s['pilek']);
        if ($sehat === 0 || ($sehat === 1 && count($s['p']) > 2)) {
            $s['tamat'] = $kini;
        }
    }

    protected static function tampil(array $s, float $kini, int $id): array
    {
        return [
            ['masker' => $s['masker'], 'sehat' => count($s['p']) - count($s['pilek'])],
            // [pilek?, belum bisa gerak sampai, pakai masker?]
            collect($s['p'])->map(fn ($p, $k) => [isset($s['pilek'][$k]) ? 1 : 0, round($s['pilek'][$k] ?? 0, 3), empty($s['pakai'][$k]) ? 0 : 1])->all(),
        ];
    }

    protected static function hasil(array $s): array
    {
        $sehat = array_values(array_diff(array_keys($s['p']), array_keys($s['pilek'])));
        $catatan = $s['catatan'];
        foreach ($sehat as $id) {
            $catatan[$id]['tahan'] = $s['mulai'] === null ? self::WAKTU : 0;
        }
        $isi = ['sehat' => $sehat, 'catatan' => $catatan, 'awal' => $s['awal_pilek']];

        return $sehat ? ['sehat', $sehat, $isi] : ['pilek', [$s['awal_pilek']], $isi];
    }
}
