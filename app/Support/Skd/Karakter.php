<?php

namespace App\Support\Skd;

use App\Models\Member;

/** Karakter yang bisa dipilih pemain: kita berdelapan (foto anggota geng). Satu karakter = satu pemain per room. */
class Karakter
{
    /** @return array<string, array{nama: string, emoji: ?string, foto: ?string}> */
    public static function semua(): array
    {
        return once(fn () => Member::query()->orderBy('urutan')->get()
            ->mapWithKeys(fn (Member $m) => [self::kunci($m) => [
                'nama' => $m->name,
                'emoji' => null,
                'foto' => Member::resolveImage($m->avatar, $m->avatar_fallback, $m->name),
            ]])
            ->all());
    }

    public static function kunci(Member $m): string
    {
        return 'anggota-' . $m->id;
    }

    public static function cari(string $kunci): array
    {
        return self::semua()[$kunci] ?? ['nama' => '?', 'emoji' => '🙂', 'foto' => null];
    }
}
