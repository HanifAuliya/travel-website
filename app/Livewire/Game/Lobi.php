<?php

namespace App\Livewire\Game;

use App\Models\GamePemain;
use App\Models\GameRoom;
use App\Models\SkdPemain;
use App\Support\Skd\Karakter;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Halaman menu Game: pilih game + karakter → bikin room, atau gabung pakai kode. */
class Lobi extends Component
{
    public string $karakter = '';

    /** Game yang dipilih (kosong = masih di daftar game). Disimpan di URL biar bisa di-share & tombol back jalan. */
    #[Url(as: 'main', except: '')]
    public string $jenis = '';

    public string $kodeGabung = '';

    /** Main tanpa ketemu (cuma untuk game yang ada di GameRoom::BISA_ONLINE). */
    public bool $online = false;

    public function mount(): void
    {
        $this->karakter = (string) session('game.karakter', session('skd.karakter', ''));
    }

    public function pilihJenis(string $kode): void
    {
        if (isset(GameRoom::JENIS[$kode])) {
            $this->jenis = $kode;
            $this->online = false;
            $this->resetErrorBag();
        }
    }

    public function gantiGame(): void
    {
        $this->jenis = '';
        $this->resetErrorBag();
    }

    public function buat(): void
    {
        $this->validate([
            'karakter' => ['required', Rule::in(array_keys(Karakter::semua()))],
            'jenis' => ['required', Rule::in(array_keys(GameRoom::JENIS))],
        ], ['karakter.required' => 'Pilih karakter dulu ya.', 'karakter.in' => 'Pilih karakter dulu ya.']);

        $kunci = 'game-room:' . request()->ip();
        if (RateLimiter::tooManyAttempts($kunci, 30)) {
            $this->addError('karakter', 'Kebanyakan bikin room, istirahat sebentar ya 😄');

            return;
        }
        RateLimiter::hit($kunci, 3600);

        $room = GameRoom::buat($this->jenis, $this->online);
        $pemain = GamePemain::create([
            'room_id' => $room->id, 'nama' => Karakter::cari($this->karakter)['nama'], 'karakter' => $this->karakter,
            'sesi' => SkdPemain::tokenSesi(), 'terlihat_at' => now(),
        ]);
        $room->update(['host_id' => $pemain->id]);
        session(['game.karakter' => $this->karakter, "game.pemain.{$room->id}" => $pemain->id]);

        $this->redirectRoute('game.room', ['kode' => $room->kode]);
    }

    public function gabung(): void
    {
        $kode = strtoupper(trim($this->kodeGabung));
        if (! GameRoom::query()->where('kode', $kode)->exists()) {
            $this->addError('kodeGabung', 'Kode room nggak ketemu. Cek lagi ya!');

            return;
        }
        $this->redirectRoute('game.room', ['kode' => $kode]);
    }

    public function render()
    {
        if ($this->jenis !== '' && ! isset(GameRoom::JENIS[$this->jenis])) {
            $this->jenis = ''; // ?main=… ngawur → balik ke daftar game
        }

        return view('livewire.game.lobi', ['karakterList' => Karakter::semua(), 'dipakai' => []]);
    }
}
