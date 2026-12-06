<?php

namespace App\Support\Skd;

use App\Models\Member;

/** Karakter yang bisa dipilih pemain: anggota geng (foto) + stiker lucu. */
class Karakter
{
    public const STIKER = [
        'aila' => ['Aila Merah', '🚗'],
        'rubah' => ['Rubah Cerdik', '🦊'],
        'kodok' => ['Kodok Santai', '🐸'],
        'panda' => ['Panda Ngantuk', '🐼'],
        'unicorn' => ['Unicorn Ambis', '🦄'],
        'gurita' => ['Gurita Multitasking', '🐙'],
        'harimau' => ['Harimau CPNS', '🐯'],
        'burhan' => ['Burung Hantu Begadang', '🦉'],
    ];

    /** @return array<string, array{nama: string, emoji: ?string, foto: ?string}> */
    public static function semua(): array
    {
        return once(function () {
            $hasil = [];
            foreach (Member::query()->orderBy('urutan')->get() as $m) {
                $hasil['anggota-' . $m->id] = [
                    'nama' => $m->name,
                    'emoji' => null,
                    'foto' => Member::resolveImage($m->avatar, $m->avatar_fallback, $m->name),
                ];
            }
            foreach (self::STIKER as $kunci => [$nama, $emoji]) {
                $hasil['stiker-' . $kunci] = ['nama' => $nama, 'emoji' => $emoji, 'foto' => null];
            }

            return $hasil;
        });
    }

    public static function cari(string $kunci): array
    {
        return self::semua()[$kunci] ?? ['nama' => '?', 'emoji' => '🙂', 'foto' => null];
    }
}
