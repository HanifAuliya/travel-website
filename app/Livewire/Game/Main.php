<?php

namespace App\Livewire\Game;

use App\Models\GameObrolan;
use App\Models\GamePemain;
use App\Models\GameRoom;
use App\Support\Game\Umpet;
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

    /** Sidik jari tampilan terakhir yang dikirim ke HP ini (lihat segarkan). */
    #[Locked]
    public string $versi = '';

    /** Room sudah dicek (waktu habis dll.) di request ini, jangan dicek dua kali. */
    private bool $sudahDiperiksa = false;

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
                    'terlihat_at' => now(), 'hidup' => $room->status !== 'main' || $room->jenis === 'pesta', // telat masuk = nonton dulu (kecuali taman tahun baru)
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

    /** Host: mulai / main lagi. Semua baca aturannya dulu; dipanggil lagi di layar aturan = mulai tanpa nunggu. */
    public function mulai(): void
    {
        $room = $this->room();
        abort_unless($this->sayaHost($room), 403);
        if ($pesan = $room->status === 'baca' ? $room->mulai() : $room->bersiap()) {
            $this->dispatch('toast', pesan: $pesan);
        }
    }

    /** Sudah baca aturannya. */
    public function siap(): void
    {
        if ($saya = $this->saya()) {
            $this->room()->siap($saya);
        }
    }

    public function aksi(string $aksi, ?int $target = null, array $isi = []): void
    {
        if ($saya = $this->saya()) {
            $this->room()->aksi($saya, $aksi, $target, $isi);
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

    /** Host, di lobi / setelah selesai: ganti game tanpa bikin room baru. */
    public function gantiGame(string $jenis): void
    {
        $room = $this->room();
        abort_unless($this->sayaHost($room), 403);
        if (! $room->gantiGame($jenis)) {
            $this->dispatch('toast', pesan: 'Gamenya masih jalan. Selesaikan atau akhiri dulu ya.');
        }
    }

    /** Host, Petak Umpet, Nyaru, Rantai Kaki, Balap Troli, Lantai Runtuh & Senter Terakhir: pilih peta buat main berikutnya (kosong = acak). */
    public function pilihPeta(string $peta = ''): void
    {
        $room = $this->room();
        abort_unless($this->sayaHost($room), 403);
        if ($room->status !== 'main' && $room->jenis === 'umpet') {
            Umpet::pilihPeta($room, $peta ?: null);
        } elseif ($room->status !== 'main' && $room->jenis === 'nyaru') {
            \App\Support\Game\Nyaru::pilihPeta($room, $peta ?: null);
        } elseif ($room->status !== 'main' && $room->jenis === 'rantai') {
            \App\Support\Game\Rantai::pilihPeta($room, $peta ?: null);
        } elseif ($room->status !== 'main' && $room->jenis === 'troli') {
            \App\Support\Game\Troli::pilihPeta($room, $peta ?: null);
        } elseif ($room->status !== 'main' && $room->jenis === 'runtuh') {
            \App\Support\Game\Runtuh::pilihPeta($room, $peta ?: null);
        } elseif ($room->status !== 'main' && $room->jenis === 'senter') {
            \App\Support\Game\Senter::pilihPeta($room, $peta ?: null);
        } elseif ($room->status !== 'main' && $room->jenis === 'bola') {
            \App\Support\Game\Bola::pilihPeta($room, $peta ?: null);
        }
    }

    /** Host, Pulau Pasang: main sendiri/berdua dan jumlah bot. */
    public function pilihPulau(string $apa, string $nilai): void
    {
        $room = $this->room();
        abort_unless($this->sayaHost($room), 403);
        if ($room->status !== 'main' && $room->jenis === 'pulau') {
            \App\Support\Game\Pulau::pilih($room, $apa, $nilai);
        }
    }

    private const RINGAN = ['paling', 'stop', 'harga'];

    /** Host, Siapa Paling, Stop di 10 & Tebak Harga: jumlah ronde sekali main. */
    public function pilihRonde(int $ronde): void
    {
        $room = $this->room();
        abort_unless($this->sayaHost($room), 403);
        if (in_array($room->jenis, self::RINGAN, true)) {
            $room->aturan()::pilihRonde($room, $ronde);
        }
    }

    /** Siapa Paling: siapa pun boleh nitip pertanyaan sebelum main. Mengembalikan true kalau tersimpan. */
    public function titipPaling(string $isi): bool
    {
        $room = $this->room();
        $saya = $this->saya();
        if (! $saya || $room->jenis !== 'paling' || $room->status === 'main') {
            return false;
        }
        if ($pesan = \App\Support\Game\Paling::titip($room, $saya, $isi)) {
            $this->dispatch('toast', pesan: $pesan);

            return false;
        }

        return true;
    }

    /** Tebak Harga: titip barang & harganya. */
    public function titipHarga(string $barang, int $harga, string $emoji): bool
    {
        $room = $this->room();
        $saya = $this->saya();
        if (! $saya || $room->jenis !== 'harga' || $room->status === 'main') {
            return false;
        }
        if ($pesan = \App\Support\Game\Harga::titip($room, $saya, $barang, $harga, $emoji)) {
            $this->dispatch('toast', pesan: $pesan);

            return false;
        }

        return true;
    }

    /** Malam Tahun Baru: tempel harapan di papan. */
    public function tulisHarapan(string $isi): ?string
    {
        $room = $this->room();
        $saya = $this->saya();

        return $saya && $room->jenis === 'pesta' ? \App\Support\Game\Pesta::tulisHarapan($room, $saya, $isi) : 'Masuk room dulu ya.';
    }

    /** Malam Tahun Baru: host ganti jam kembang api (menit sejak 00.00 WITA). */
    public function aturJam(int $menit): ?string
    {
        $room = $this->room();
        $saya = $this->saya();

        return $saya && $room->jenis === 'pesta' ? \App\Support\Game\Pesta::aturJam($room, $saya, $menit) : 'Masuk room dulu ya.';
    }

    /** Semua kertas di papan, diminta layar tiap papannya berubah. */
    public function daftarHarapan(): array
    {
        $saya = $this->saya();

        return $saya && $this->room()->jenis === 'pesta' ? \App\Support\Game\Pesta::daftarHarapan($saya) : [];
    }

    public function hapusHarapan(int $id): void
    {
        $room = $this->room();
        if (($saya = $this->saya()) && $room->jenis === 'pesta') {
            \App\Support\Game\Pesta::hapusHarapan($room, $saya, $id);
        }
    }

    public function hapusTitipan(int $id): void
    {
        $room = $this->room();
        if (($saya = $this->saya()) && in_array($room->jenis, self::RINGAN, true)) {
            $room->aturan()::hapusTitipan($room, $saya, $id);
        }
    }

    /** Host, Bola Gelinding: petualangan, lawan waktu, balapan, atau arena. */
    public function pilihModeBola(string $mode): void
    {
        $room = $this->room();
        abort_unless($this->sayaHost($room), 403);
        if ($room->status !== 'main' && $room->jenis === 'bola') {
            \App\Support\Game\Bola::pilihMode($room, $mode);
        }
    }

    /** Host, Jangan Ketahuan Bos: bosnya pemain (gantian) atau komputer. */
    public function pilihBos(string $siapa): void
    {
        $room = $this->room();
        abort_unless($this->sayaHost($room), 403);
        if ($room->status !== 'main' && $room->jenis === 'bos') {
            \App\Support\Game\Bos::pilihBos($room, $siapa);
        }
    }

    /** Host, Kapal Hantu: peta ronde berikutnya. */
    public function pilihPetaKapal(string $kunci): void
    {
        $room = $this->room();
        abort_unless($this->sayaHost($room), 403);
        if ($room->status !== 'main' && $room->jenis === 'kapal') {
            \App\Support\Game\Kapal::pilihPeta($room, $kunci);
        }
    }

    /** Host, Kapal Hantu: mata sendiri (3D) atau dari atas. */
    public function pilihPandang(string $pandang): void
    {
        $room = $this->room();
        abort_unless($this->sayaHost($room), 403);
        if ($room->status !== 'main' && $room->jenis === 'kapal') {
            \App\Support\Game\Kapal::pilihPandang($room, $pandang);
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
        if (in_array($room->status, ['selesai', 'baca'], true)) {
            $room->update(['status' => 'lobi', 'fase' => null]);
        }
    }

    /** Polling tiap ±1,5 detik: kalau keadaan room nggak berubah, nggak usah render ulang (hemat server, HP nggak berat). */
    public function segarkan(): void
    {
        $room = $this->room();
        $room->periksa();
        $this->sudahDiperiksa = true;
        $room->refresh();
        $saya = $this->saya();
        $this->detak($saya);
        $pemain = $room->pemain()->orderBy('id')->get();
        $suara = $room->suara()->where('ronde', $room->ronde)->get();
        if ($this->versi !== '' && hash_equals($this->versi, $this->sidikJari($room, $pemain, $suara, $saya))) {
            $this->skipRender();
        }
    }

    /** Detak: "HP-ku masih nyambung" (paling sering tiap 3 detik). */
    private function detak(?GamePemain $saya): void
    {
        if ($saya && (! $saya->terlihat_at || $saya->terlihat_at->lt(now()->subSeconds(3)))) {
            $saya->forceFill(['terlihat_at' => now()])->saveQuietly();
        }
    }

    /** Ringkasan semua hal yang memengaruhi tampilan; beda = perlu render ulang. */
    private function sidikJari(GameRoom $room, $pemain, $suara, ?GamePemain $saya): string
    {
        return md5(json_encode([
            $room->only(['status', 'fase', 'ronde', 'host_id', 'online', 'jenis']), $room->fase_at?->getTimestamp(), $room->data,
            $pemain->map(fn (GamePemain $p) => [$p->id, $p->keluar, $p->hidup, $p->peran, $p->kata, $p->tim, $p->skor, $p->karakter, $p->sesi, $p->online()])->all(),
            $suara->map(fn ($s) => [$s->pemain_id, $s->fase, $s->target_id])->all(),
            $room->online ? $room->obrolan()->max('id') : 0,
            $saya?->id,
        ]));
    }

    public function render()
    {
        $room = $this->room();
        if (! $this->sudahDiperiksa) {
            $room->periksa();
        }
        $room->refresh();
        $saya = $this->saya();
        $this->detak($saya);
        $pemain = $room->pemain()->orderBy('id')->get();
        $token = SkdPemain::tokenSesi();
        $suara = $room->suara()->where('ronde', $room->ronde)->get();
        $this->versi = $this->sidikJari($room, $pemain, $suara, $saya);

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
