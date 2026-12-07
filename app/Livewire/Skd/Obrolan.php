<?php

namespace App\Livewire\Skd;

use App\Models\SkdObrolan;
use App\Models\SkdPemain;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;

/**
 * Chat di dalam room. Terpisah dari komponen room supaya ringan: browser cukup menanyakan
 * "ada pesan baru setelah id X?" tiap beberapa detik (tanpa merender ulang HTML),
 * dan daftar pesannya digambar oleh Alpine.
 */
class Obrolan extends Component
{
    public const BATAS_HURUF = 200;

    #[Locked]
    public int $roomId;

    public function mount(int $roomId): void
    {
        $this->roomId = $roomId;
    }

    /** Pemain milik browser ini di room ini (sama seperti di komponen room). */
    private function saya(): ?SkdPemain
    {
        $id = session("skd.pemain.{$this->roomId}");
        $pemain = $id ? SkdPemain::query()->where('room_id', $this->roomId)->find($id) : null;

        return $pemain && ! $pemain->keluar && $pemain->milik(SkdPemain::tokenSesi()) ? $pemain : null;
    }

    /** Pesan setelah id tertentu (maks. 50 terakhir). */
    #[Renderless]
    public function ambil(int $setelah = 0): array
    {
        return SkdObrolan::query()->with('pemain:id,nama,karakter')
            ->where('room_id', $this->roomId)->where('id', '>', $setelah)
            ->latest('id')->limit(50)->get()->reverse()->values()
            ->map(fn (SkdObrolan $c) => self::bentuk($c))->all();
    }

    #[Renderless]
    public function kirim(string $isi): ?array
    {
        $saya = $this->saya();
        $isi = trim(preg_replace('/\s+/u', ' ', $isi));
        if (! $saya || $isi === '') {
            return null;
        }
        // Anti-spam: maks. 6 pesan per 10 detik per pemain
        if (! RateLimiter::attempt("skd-obrolan:{$saya->id}", 6, fn () => true, 10)) {
            $this->dispatch('toast', pesan: 'Pelan-pelan ngetiknya 😅');

            return null;
        }

        $pesan = SkdObrolan::query()->create([
            'room_id' => $this->roomId, 'pemain_id' => $saya->id, 'isi' => Str::limit($isi, self::BATAS_HURUF, ''),
        ])->setRelation('pemain', $saya);

        return self::bentuk($pesan);
    }

    private static function bentuk(SkdObrolan $c): array
    {
        $tokoh = $c->pemain->tokoh();

        return [
            'id' => $c->id,
            'pemain' => $c->pemain_id,
            'nama' => $c->pemain->nama,
            'foto' => $tokoh['foto'],
            'emoji' => $tokoh['emoji'] ?? '🙂',
            'isi' => $c->isi,
            'jam' => $c->created_at->format('H.i'),
        ];
    }

    public function render()
    {
        return view('livewire.skd.obrolan', ['sayaId' => $this->saya()?->id]);
    }
}
