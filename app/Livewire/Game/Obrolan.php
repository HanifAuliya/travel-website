<?php

namespace App\Livewire\Game;

use App\Models\GameObrolan;
use App\Models\GamePemain;
use App\Models\SkdPemain;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;

/**
 * Chat ruangan game: kolom chat (panel) di samping game, atau chat melayang di HP buat game layar penuh.
 * Komponen terpisah dari meja supaya ringan: browser cukup tanya "ada pesan baru setelah id X?" tiap 2 detik
 * tanpa render ulang HTML. Tampilannya sama dengan chat Latihan SKD (livewire.skd.obrolan + obrolan-skd.js).
 */
class Obrolan extends Component
{
    /** Tombol cepat per game */
    public const CEPAT = [
        'penyusup' => ['🕵️', '😂', '👀', 'Kamu ya? 🤨', 'Bukan aku!', 'Petunjuknya aneh', 'GG 🏆'],
        'desa' => ['🌙', '😱', '👀', 'Kamu mencurigakan 🤨', 'Aku warga baik!', 'Jangan fitnah 😭', 'GG 🏆'],
        'gaya' => ['😂', '🔥', '🎭', 'Gaya apaan itu 🤣', 'Ayo cepet! ⏱️', 'Hampir!', 'GG 🏆'],
        'truthdare' => ['😂', '😱', '🍾', 'Jujur dong!', 'Dare! Dare! 🔥', 'Nggak sah! 🙅', 'GG 🏆'],
        'kapal' => ['⛵', '😱', '👀', 'Kamu di mana tadi?', 'Bukan aku!', 'Skip aja', 'GG 🏆'],
        'telepon' => ['😂', '🤣', '🎨', 'Itu gambar apaan 😭', 'Seniman nih!', 'Kok jadi gitu', 'GG 🏆'],
        'habisin' => ['😂', '🔥', '😱', 'Awas +4! 💥', 'Sisa satu tuh!', 'Ampun 🙏', 'GG 🏆'],
        'ulartangga' => ['😂', '🔥', '😱', 'Ayo 6! 🎲', 'Dipatok ular 🐍', 'Naik tangga 🪜', 'GG 🏆'],
        'wabah' => ['😂', '😱', '🤧', 'Jangan deket-deket!', 'Sini aku bersinin', 'Maskerku habis 😷', 'GG 🏆'],
        'kursi' => ['😂', '😱', '🪑', 'Kursiku ditendang!', 'Itu punyaku woy', 'Kecele kuning 🟡', 'GG 🏆'],
        'gugur' => ['😂', '😱', 'DIAM! 🙀', 'Kamu duluan aja 🍪', 'Siapa yang dorong?!', 'Semangat! 📣', 'GG 🏆'],
        'galon' => ['😂', '😱', 'Kawal aku! 🫂', 'Bebasin aku 🔓', 'Jaga galon! 💧', 'Serbu!', 'GG 🏆'],
        'bos' => ['😂', '😴', '😱', 'Awas bos! 👀', 'Aman, santai…', 'Dia tidur tuh, Pak! 👉', 'GG 🏆'],
        'kurir' => ['😱', '🤫', 'Sini bantu angkat!', 'Hantu! 🏃', 'Ke mobil!', 'Tolong helmku 😭', 'GG 📦'],
        'pindahan' => ['😂', '😱', 'Kiri! ⬅️', 'Kanan! ➡️', 'Muter dulu 🔄', 'Awas tangga!', 'GG 🏆'],
        'dapur' => ['😂', '🔥', '😱', 'Piring habis! 🍽️', 'Gosong woy!', 'Potongin ayam 🍗', 'GG 🏆'],
        'bola' => ['🔮', '😂', '💥', 'Minggir woy', 'Siapa yang nyeruduk?!', 'Pecah lagi 😭', 'GG 🏆'],
        'pulau' => ['🏖️', '🍉', '🎯', 'Ada yang di atap!', 'Airnya naik!', 'Kena kamu!', 'Jangan aku dong'],
        'genset' => ['🎪', '😱', '🔧', 'Dia di dekatku!', 'Tolongin aku', 'Aku benerin genset', 'Buka gerbangnya!'],
        'senter' => ['🔦', '👻', '😱', 'Dia di sini!', 'Tolongin aku', 'Kumpul di tengah', 'GG 🏆'],
        'runtuh' => ['🏝️', '😂', '😱', 'Siapa yang dorong?!', 'Jangan deket-deket', 'Dadah 👋', 'GG 🏆'],
        'troli' => ['🏎️', '😂', '🍌', 'Siapa yang naruh pisang?!', 'Awas balon!', 'Minggir woy', 'GG 🏆'],
        'rantai' => ['⛓️', '😂', '1, 2, 3 lompat!', 'Tungguin woy', 'Siapa yang kepeleset?!', 'TAHAN!', 'GG 🏆'],
        'nyaru' => ['🦎', '😂', '👀', 'Itu tembok kok napas', 'Lukisan apaan itu 😭', 'Mirip banget!', 'GG 🏆'],
        'umpet' => ['🙈', '😂', '👀', 'Galonnya gerak!', 'Itu kursi mencurigakan', 'Salah woy 😭', 'GG 🏆'],
        'pesta' => ['🎆', '🥹', '🤍', 'Selamat tahun baru!', 'Naik biang lala yuk', 'Foto bareng!', 'Sini di api unggun'],
        'stop' => ['⏱️', '😂', '😭', 'Kecepetan!', 'Jamnya bohong!', 'Tombolku kabur', 'Pas banget 😎'],
        'harga' => ['🏷️', '😂', '😱', 'Mahal amat!', 'Di tempatku lebih murah', 'Belinya di mana?!', 'Ketipu 😭'],
        'paling' => ['👀', '😂', '😭', 'Itu kamu banget!', 'Fitnah!', 'Kok aku lagi?!', 'Ngaku aja'],
        'minoritas' => ['😂', '😈', '🙃', 'Aku pilih yang kiri nih 😏', 'Bohong!', 'Kompak amat 😭', 'GG 🏆'],
        'angka' => ['😂', '😈', '😱', 'Aku pilih 0 nih 😏', 'Jangan percaya dia!', 'Hampir! 😭', 'GG 🏆'],
        'sandi' => ['😂', '🔥', '😱', 'Yakin? 🤔', 'Gas! 👆', 'Jangan itu! 🙅', 'GG 🏆'],
        'juragan' => ['😂', '🔥', '😭', 'Bayar sewa sana 💸', 'Kotamu kuambil 😈', 'Ampun juragan 🙏', 'GG 🏆'],
    ];

    #[Locked]
    public int $roomId;

    /** true = panel chat tetap di samping papan (layar lebar); false = chat melayang */
    #[Locked]
    public bool $panel = false;

    /** Chat tim (Sandi Kata): cuma kebaca anggota tim ini; null = chat semua orang */
    #[Locked]
    public ?int $tim = null;

    public function mount(int $roomId, bool $panel = false, ?int $tim = null): void
    {
        $this->roomId = $roomId;
        $this->panel = $panel;
        $this->tim = $tim;
    }

    /** Juru Kunci cuma boleh baca chat timnya (biar nggak bisa kasih kode tambahan). */
    private function bolehTulis(?GamePemain $saya): bool
    {
        return $saya && ($this->tim === null || ($saya->tim === $this->tim && $saya->peran !== 'kunci'));
    }

    private function saya(): ?GamePemain
    {
        $id = session("game.pemain.{$this->roomId}");
        $pemain = $id ? GamePemain::query()->where('room_id', $this->roomId)->find($id) : null;

        return $pemain && ! $pemain->keluar && $pemain->milik(SkdPemain::tokenSesi()) ? $pemain : null;
    }

    #[Renderless]
    public function ambil(int $setelah = 0): array
    {
        if ($this->tim !== null && $this->saya()?->tim !== $this->tim) {
            return [];
        }

        return GameObrolan::query()->with('pemain:id,nama,karakter')
            ->where('room_id', $this->roomId)->where('id', '>', $setelah)
            ->when($this->tim === null, fn ($q) => $q->whereNull('tim'), fn ($q) => $q->where('tim', $this->tim))
            ->latest('id')->limit(50)->get()->reverse()->values()
            ->map(fn (GameObrolan $c) => self::bentuk($c))->all();
    }

    #[Renderless]
    public function kirim(string $isi): ?array
    {
        $saya = $this->saya();
        $isi = trim(preg_replace('/\s+/u', ' ', $isi));
        if (! $saya || $isi === '') {
            return null;
        }
        if (! $this->bolehTulis($saya)) {
            $this->dispatch('toast', pesan: 'Juru Kunci cuma boleh baca chat tim 🤐');

            return null;
        }
        if ($pesan = self::kunci($saya)) {
            $this->dispatch('toast', pesan: $pesan);

            return null;
        }
        if (! RateLimiter::attempt("game-obrolan:{$saya->id}", 6, fn () => true, 10)) {
            $this->dispatch('toast', pesan: 'Pelan-pelan ngetiknya 😅');

            return null;
        }

        $pesan = GameObrolan::query()->create([
            'room_id' => $this->roomId, 'pemain_id' => $saya->id, 'tim' => $this->tim, 'isi' => Str::limit($isi, GameObrolan::BATAS_HURUF, ''),
        ])->setRelation('pemain', $saya);

        return self::bentuk($pesan);
    }

    /**
     * Alasan chat lagi dikunci (null = boleh), biar chat nggak ngebocorin rahasia:
     * Kapal Hantu cuma pas rapat, yang gugur di Malam di Desa diam, yang memperagakan di Tebak Gaya nggak boleh ngetik.
     */
    public static function kunci(GamePemain $saya): ?string
    {
        $room = \App\Models\GameRoom::query()->find($saya->room_id, ['id', 'jenis', 'status', 'fase', 'data']);
        if (! $room || $room->status !== 'main') {
            return null;
        }
        if ($room->jenis === 'gaya') {
            return $room->fase === 'main' && \App\Support\Game\Gaya::pemeraga($room) === $saya->id ? 'Lagi memperagakan, nggak boleh ngetik 🤐' : null;
        }
        if ($room->jenis === 'desa') {
            return $saya->hidup ? null : 'Kamu udah gugur, jangan bocorin ya 👻';
        }
        if ($room->jenis !== 'kapal') {
            return null;
        }
        if ($room->fase !== 'rapat') {
            return 'Chat cuma bisa pas rapat 🤫';
        }

        return $saya->hidup ? null : 'Hantu nggak bisa ikut ngobrol 👻';
    }

    private static function bentuk(GameObrolan $c): array
    {
        $tokoh = $c->pemain->tokoh();

        return [
            'id' => $c->id, 'pemain' => $c->pemain_id, 'nama' => $c->pemain->nama,
            'foto' => $tokoh['foto'], 'emoji' => $tokoh['emoji'] ?? '🙂',
            'isi' => $c->isi, 'jam' => $c->created_at->format('H.i'),
        ];
    }

    public function render()
    {
        $saya = $this->saya();

        return view($this->panel ? 'livewire.game.obrolan-panel' : 'livewire.skd.obrolan', [
            'sayaId' => $saya?->id, 'bolehTulis' => $this->bolehTulis($saya),
            'judul' => $this->tim === null ? '💬 Obrolan room' : '🔒 Chat tim',
            'kosong' => $this->tim === null ? 'Belum ada obrolan. Ledekin yang lain di sini 😈' : 'Diskusi bareng timmu di sini, tim lawan nggak bisa baca 🤫', 'batas' => GameObrolan::BATAS_HURUF, 'cepat' => self::CEPAT[\App\Models\GameRoom::query()->whereKey($this->roomId)->value('jenis')] ?? self::CEPAT['habisin'],
        ]);
    }
}
