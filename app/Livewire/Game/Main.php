<?php

namespace App\Livewire\Game;

use App\Models\GameObrolan;
use App\Models\GamePemain;
use App\Models\GameRoom;
use App\Models\SkdPemain;
use App\Support\Skd\Karakter;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Halaman room game: masuk pakai karakter → lobi (nunggu host) → main → hasil → main lagi.
 * Semua HP polling tiap ±1,5 detik; perubahan fase dikunci di GameRoom.
 */
class Main extends Component
{
    #[Locked]
    public int $roomId;

    public string $karakter = '';

    public function mount(GameRoom $room): void
    {
        $this->roomId = $room->id;
        $this->karakter = (string) session('game.karakter', session('skd.karakter', ''));
    }

    private function room(): GameRoom
    {
        return GameRoom::query()->findOrFail($this->roomId);
    }

    /** Pemain milik browser ini. Kalau karakternya sudah diambil alih dari HP lain, HP ini lepas. */
    private function saya(): ?GamePemain
    {
        $id = session("game.pemain.{$this->roomId}");
        $pemain = $id ? GamePemain::query()->where('room_id', $this->roomId)->find($id) : null;
        if ($pemain && ($pemain->keluar || ! $pemain->milik(SkdPemain::tokenSesi()))) {
            session()->forget("game.pemain.{$this->roomId}");

            return null;
        }

        return $pemain;
    }

    private function sayaHost(GameRoom $room): bool
    {
        return ($saya = $this->saya()) && $room->host_id === $saya->id;
    }

    /**
     * Masuk pakai karakter. Karakter yang masih dipegang orang yang online ditolak; yang sudah keluar atau
     * HP-nya putus boleh diambil lagi (ganti HP / buka ulang = lanjut dengan peran yang sama).
     * Masuk waktu game lagi jalan = nonton dulu, ikut di game berikutnya.
     */
    public function masuk(): void
    {
        $room = $this->room();
        if ($this->saya()) {
            return;
        }
        $this->validate(['karakter' => ['required', Rule::in(array_keys(Karakter::semua()))]],
            ['karakter.required' => 'Pilih karakter dulu ya.', 'karakter.in' => 'Pilih karakter dulu ya.']);

        $sesi = SkdPemain::tokenSesi();
        $nama = Karakter::cari($this->karakter)['nama'];
        $pemain = $room->pemain()->where('karakter', $this->karakter)->first();
        if ($pemain && ! $pemain->keluar && ! $pemain->milik($sesi) && $pemain->online()) {
            $this->addError('karakter', "$nama lagi dipakai di room ini. Pilih karakter lain ya.");

            return;
        }
        if ($pemain) {
            $pemain->update(['sesi' => $sesi, 'keluar' => false, 'terlihat_at' => now()]);
        } elseif ($room->aktif()->count() >= GameRoom::MAKS_PEMAIN) {
            $this->addError('karakter', 'Room-nya udah penuh, kita berdelapan udah masuk semua.');

            return;
        } else {
            try {
                $pemain = GamePemain::create([
                    'room_id' => $room->id, 'nama' => $nama, 'karakter' => $this->karakter, 'sesi' => $sesi,
                    'terlihat_at' => now(), 'hidup' => $room->status !== 'main', // telat masuk = nonton dulu
                ]);
            } catch (UniqueConstraintViolationException) {
                $this->addError('karakter', "$nama barusan dipilih orang lain. Pilih karakter lain ya.");

                return;
            }
        }
        if (! $room->host_id || ! $room->aktif()->whereKey($room->host_id)->exists()) {
            $room->update(['host_id' => $pemain->id]);
        }
        session(['game.karakter' => $this->karakter, "game.pemain.{$room->id}" => $pemain->id]);
    }

    public function keluar(): void
    {
        if ($saya = $this->saya()) {
            $this->room()->keluar($saya);
        }
        session()->forget("game.pemain.{$this->roomId}");
        $this->redirectRoute('game', navigate: false);
    }

    /** Host: mulai / main lagi. */
    public function mulai(): void
    {
        $room = $this->room();
        abort_unless($this->sayaHost($room), 403);
        if ($pesan = $room->mulai()) {
            $this->dispatch('toast', pesan: $pesan);
        }
    }

    public function aksi(string $aksi, ?int $target = null): void
    {
        if ($saya = $this->saya()) {
            $this->room()->aksi($saya, $aksi, $target);
        }
    }

    /** Mode online: kirim petunjuk saat giliran. Mengembalikan true kalau tersimpan (kolom ketik dikosongkan). */
    public function tulisPetunjuk(string $isi): bool
    {
        $saya = $this->saya();
        if (! $saya) {
            return false;
        }
        if ($pesan = $this->room()->tulis($saya, $isi)) {
            $this->dispatch('toast', pesan: $pesan);

            return false;
        }

        return true;
    }

    /** Mode online: kirim pesan ke obrolan room. */
    public function kirimObrolan(string $isi): bool
    {
        $saya = $this->saya();
        $isi = trim(preg_replace('/\s+/u', ' ', $isi));
        if (! $saya || $isi === '' || ! $this->room()->online) {
            return false;
        }
        if (! RateLimiter::attempt("game-obrolan:{$saya->id}", 6, fn () => true, 10)) {
            $this->dispatch('toast', pesan: 'Pelan-pelan ngetiknya 😅');

            return false;
        }
        GameObrolan::query()->create(['room_id' => $this->roomId, 'pemain_id' => $saya->id, 'isi' => Str::limit($isi, GameObrolan::BATAS_HURUF, '')]);

        return true;
    }

    /** Host, di lobi: ganti main bareng ↔ online. */
    public function gantiMode(): void
    {
        $room = $this->room();
        abort_unless($this->sayaHost($room), 403);
        if ($room->status !== 'main' && in_array($room->jenis, GameRoom::BISA_ONLINE, true)) {
            $room->update(['online' => ! $room->online]);
        }
    }

    /** Host: lanjut ke fase berikutnya (atau paksa tutup voting kalau ada yang kelamaan). */
    public function lanjut(): void
    {
        $room = $this->room();
        abort_unless($this->sayaHost($room), 403);
        $room->lanjut();
    }

    /** Host: balik ke lobi (ganti pemain sebelum main lagi). */
    public function keLobi(): void
    {
        $room = $this->room();
        abort_unless($this->sayaHost($room), 403);
        if ($room->status === 'selesai') {
            $room->update(['status' => 'lobi', 'fase' => null]);
        }
    }

    public function segarkan(): void
    {
        $this->room()->periksa();
    }

    public function render()
    {
        $room = $this->room();
        $room->periksa();
        $room->refresh();
        $saya = $this->saya();
        if ($saya && (! $saya->terlihat_at || $saya->terlihat_at->lt(now()->subSeconds(3)))) {
            $saya->forceFill(['terlihat_at' => now()])->saveQuietly(); // detak: "HP-ku masih nyambung"
        }
        $pemain = $room->pemain()->orderBy('id')->get();
        $token = SkdPemain::tokenSesi();
        $suara = $room->suara()->where('ronde', $room->ronde)->get();

        return view('livewire.game.main', [
            'room' => $room,
            'saya' => $saya,
            'host' => $saya && $room->host_id === $saya->id,
            'pemain' => $pemain,
            'aktif' => $pemain->where('keluar', false)->values(),
            'karakterList' => Karakter::semua(),
            // Masih dipegang orang yang online → nggak bisa dipilih
            'dipakai' => $pemain->filter(fn (GamePemain $p) => ! $p->keluar && $p->online() && ! $p->milik($token))->pluck('karakter')->all(),
            'suara' => $suara,
            'pilihanSaya' => $saya ? $suara->where('pemain_id', $saya->id)->pluck('target_id', 'fase')->all() : [],
            'namaHost' => $pemain->firstWhere('id', $room->host_id)?->nama ?? 'host',
            'obrolan' => $room->online
                ? $room->obrolan()->latest('id')->limit(60)->get()->reverse()->values()
                : collect(),
        ]);
    }
}
