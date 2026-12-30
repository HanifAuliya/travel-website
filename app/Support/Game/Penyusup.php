<?php

namespace App\Support\Game;

use App\Models\GameKata;
use App\Models\GamePemain;
use App\Models\GameRoom;
use Illuminate\Support\Collection;

/**
 * Penyusup: semua dapat kata yang sama, satu orang (penyusup) dapat kata yang mirip tapi beda.
 * Fase: jelaskan (gantian ngomong, offline) → vote → hasil → jelaskan ronde berikutnya … sampai selesai.
 * Warga menang kalau penyusup tersingkir; penyusup menang kalau bertahan sampai tinggal 2 orang.
 *
 * Mode online (main tanpa ketemu): di fase jelaskan tiap orang gantian MENGETIK satu petunjuk (maks. 60 detik),
 * petunjuknya langsung tampil di semua HP; begitu semua sudah, voting kebuka sendiri.
 */
class Penyusup extends Aturan
{
    public const WAKTU_PETUNJUK = 60;

    public const BATAS_PETUNJUK = 60;

    public function mulai(GameRoom $room, Collection $pemain): ?string
    {
        return $this->bagiKata($room, $pemain);
    }

    /** Ganti kata cuma bisa sebelum ada petunjuk: ronde 1, dan (mode online) belum ada yang giliran nulisnya lewat. */
    public static function bisaGantiKata(GameRoom $room): bool
    {
        return $room->status === 'main' && $room->fase === 'jelaskan' && (int) $room->ronde === 1 && ! $room->isi('petunjuk', []);
    }

    /** Bagikan pasangan kata + penyusup baru. $oleh = nama yang minta ganti kata. */
    private function bagiKata(GameRoom $room, Collection $pemain, ?string $oleh = null): ?string
    {
        $kata = self::pilihKata($room);
        if (! $kata) {
            return 'Bank kata Penyusup masih kosong, isi dulu di admin.';
        }
        // Acak mana yang jadi kata warga, biar nggak ketebak dari urutan di bank kata
        [$warga, $penyusup] = random_int(0, 1) ? [$kata->kata, $kata->kata_lain] : [$kata->kata_lain, $kata->kata];
        $siPenyusup = $pemain->random();
        foreach ($pemain as $p) {
            $jadi = $p->id === $siPenyusup->id;
            $p->update(['peran' => $jadi ? 'penyusup' : 'warga', 'kata' => $jadi ? $penyusup : $warga]);
        }
        $room->fase('jelaskan', [
            'warga' => $warga, 'penyusup' => $penyusup, 'kategori' => $kata->kategori, 'kata_dipakai' => [...$room->isi('kata_dipakai', []), $kata->id],
            'urutan' => $pemain->pluck('id')->shuffle()->values()->all(),
            'petunjuk' => [], 'ganti_oleh' => $oleh,
        ] + $this->giliranAwal($room));

        return null;
    }

    public function aksi(GameRoom $room, GamePemain $pemain, string $aksi, ?int $target): void
    {
        if ($aksi === 'ganti_kata' && $pemain->hidup && self::bisaGantiKata($room)) {
            $this->bagiKata($room, $room->hidup()->get(), $pemain->nama);

            return;
        }
        if ($aksi === 'vote' && $room->fase === 'vote' && $pemain->hidup && $target !== $pemain->id && $this->targetHidup($room, $target)) {
            $this->simpanPilihan($room, $pemain, 'vote', $target);
            $this->periksa($room);
        }
    }

    /** Mode online: yang dapat giliran mengetik petunjuknya. */
    public function tulis(GameRoom $room, GamePemain $pemain, string $isi): ?string
    {
        if (! $room->online || $room->fase !== 'jelaskan' || $pemain->id !== self::penulis($room)) {
            return 'Belum giliranmu nulis petunjuk.';
        }
        $isi = trim(preg_replace('/\s+/u', ' ', $isi));
        if ($isi === '') {
            return 'Tulis petunjuknya dulu ya.';
        }
        if (mb_strlen($isi) > self::BATAS_PETUNJUK) {
            return 'Kepanjangan, maksimal ' . self::BATAS_PETUNJUK . ' huruf.';
        }
        if ($pemain->kata && mb_stripos($isi, $pemain->kata) !== false) {
            return 'Jangan sebut katamu langsung 😉';
        }
        $this->catatPetunjuk($room, $pemain->id, $isi);

        return null;
    }

    /** Mode online: id pemain yang sekarang giliran mengetik. */
    public static function penulis(GameRoom $room): ?int
    {
        return $room->online && $room->fase === 'jelaskan' ? ($room->isi('urutan', [])[$room->isi('giliran', 0)] ?? null) : null;
    }

    /** Mode online: batas waktu giliran mengetik sekarang. */
    public static function batasTulis(GameRoom $room): ?\Illuminate\Support\Carbon
    {
        $mulai = $room->isi('giliran_at');

        return self::penulis($room) && $mulai ? \Illuminate\Support\Carbon::parse($mulai)->addSeconds(self::WAKTU_PETUNJUK) : null;
    }

    public function lanjut(GameRoom $room): void
    {
        if ($room->online && $room->fase === 'jelaskan') {
            $this->catatPetunjuk($room, self::penulis($room), null); // host lewati giliran yang kelamaan

            return;
        }
        match ($room->fase) {
            'jelaskan' => $room->fase('vote'),
            'vote' => $this->tutupVote($room),
            'hasil' => $this->rondeBaru($room),
            default => null,
        };
    }

    public function periksa(GameRoom $room): void
    {
        if ($id = self::penulis($room)) {
            // Yang dapat giliran keluar / waktunya habis → dilewati
            if (! $room->hidup()->whereKey($id)->exists() || now()->gte(self::batasTulis($room))) {
                $this->catatPetunjuk($room, $id, null);
            }

            return;
        }
        if ($room->fase === 'vote' && $this->semuaSudah($room, 'vote', $room->hidup()->get())) {
            $this->tutupVote($room);
        }
    }

    private function tutupVote(GameRoom $room): void
    {
        [$keluar, $rekap] = $this->hitung($room, 'vote');
        $korban = $keluar ? $room->pemain()->find($keluar) : null;
        $korban?->update(['hidup' => false]);
        $room->fase('hasil', ['terakhir' => ['id' => $korban?->id, 'peran' => $korban?->peran, 'rekap' => $rekap]]);

        $penyusup = $room->pemain()->where('peran', 'penyusup')->first();
        if ($korban && $korban->peran === 'penyusup') {
            $room->selesai('warga', $room->pemain()->where('peran', 'warga')->pluck('id')->all());
        } elseif ($room->hidup()->count() <= 2 && $penyusup?->hidup) {
            $room->selesai('penyusup', [$penyusup->id]);
        }
    }

    private function rondeBaru(GameRoom $room): void
    {
        $room->forceFill(['ronde' => $room->ronde + 1]);
        $room->fase('jelaskan', ['urutan' => $room->hidup()->pluck('id')->shuffle()->values()->all(), 'terakhir' => null] + $this->giliranAwal($room));
    }

    private function giliranAwal(GameRoom $room): array
    {
        return $room->online ? ['giliran' => 0, 'giliran_at' => now()->toIso8601String()] : [];
    }

    /** Simpan petunjuk (null = dilewati) lalu pindah ke orang berikutnya; kalau semua sudah, buka voting. */
    private function catatPetunjuk(GameRoom $room, ?int $id, ?string $isi): void
    {
        $data = $room->data;
        if ($id) {
            $data['petunjuk'][] = ['ronde' => $room->ronde, 'pemain' => $id, 'isi' => $isi];
        }
        $urutan = $data['urutan'] ?? [];
        $hidup = $room->hidup()->pluck('id')->all();
        $giliran = ($data['giliran'] ?? 0) + 1;
        while ($giliran < count($urutan) && ! in_array($urutan[$giliran], $hidup, true)) {
            $giliran++; // yang sudah keluar dilompati
        }
        $room->forceFill(['data' => array_merge($data, ['giliran' => $giliran, 'giliran_at' => now()->toIso8601String()])]);
        if ($giliran >= count($urutan)) {
            $room->fase('vote');

            return;
        }
        $room->save();
    }

    /**
     * Pasangan kata yang belum pernah keluar di room ini (selama "Main lagi"), diambil dari yang paling lama
     * nggak dipakai di room mana pun, biar main di room baru pun jarang ketemu kata yang sama.
     */
    public static function pilihKata(GameRoom $room): ?GameKata
    {
        $dasar = fn () => GameKata::query()->where('jenis', 'penyusup')->where('aktif', true)->whereNotNull('kata_lain');
        $bekas = $room->isi('kata_dipakai', []);
        $calon = $dasar()->whereNotIn('id', $bekas)->exists() ? $dasar()->whereNotIn('id', $bekas) : $dasar();
        // Ambil 15 yang paling lama nggak dipakai (yang belum pernah dipakai duluan), lalu acak di antaranya
        $kata = $calon->orderByRaw('dipakai_at IS NOT NULL')->orderBy('dipakai_at')->inRandomOrder()->limit(15)->get()->shuffle()->first();
        $kata?->forceFill(['dipakai_at' => now()])->saveQuietly();

        return $kata;
    }
}
