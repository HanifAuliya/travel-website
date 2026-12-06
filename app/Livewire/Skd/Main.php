<?php

namespace App\Livewire\Skd;

use App\Models\SkdJawaban;
use App\Models\SkdPemain;
use App\Models\SkdRoom;
use App\Models\SkdSoal;
use App\Support\Skd\Karakter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Halaman room: gabung → lobi (nunggu host) → soal → pembahasan → live score tiap N soal → hasil akhir.
 * Semua pemain melakukan polling tiap ±1,5 detik; perubahan fase dikunci di model SkdRoom.
 */
class Main extends Component
{
    #[Locked]
    public int $roomId;

    public string $nama = '';

    public string $karakter = '';

    public function mount(SkdRoom $room): void
    {
        $this->roomId = $room->id;
        $this->nama = (string) session('skd.nama', '');
        $this->karakter = (string) session('skd.karakter', '');
    }

    private function room(): SkdRoom
    {
        return SkdRoom::query()->findOrFail($this->roomId);
    }

    private function saya(): ?SkdPemain
    {
        $id = session("skd.pemain.{$this->roomId}");

        return $id ? SkdPemain::query()->where('room_id', $this->roomId)->find($id) : null;
    }

    private function sayaHost(SkdRoom $room): bool
    {
        $saya = $this->saya();

        return $saya && $room->host_id === $saya->id;
    }

    public function masuk(): void
    {
        $room = $this->room();
        if ($this->saya() || $room->status === 'selesai') {
            return;
        }
        $dipakai = $room->pemain()->pluck('karakter')->all();
        $this->validate([
            'nama' => ['required', 'string', 'min:2', 'max:20'],
            'karakter' => ['required', Rule::in(array_diff(array_keys(Karakter::semua()), $dipakai))],
        ], ['karakter.in' => 'Karakter itu udah dipakai, pilih yang lain ya.', 'karakter.required' => 'Pilih karakter dulu ya.'], ['nama' => 'nama']);

        if ($room->pemain()->count() >= SkdRoom::MAKS_PEMAIN) {
            $this->addError('nama', 'Room-nya udah penuh.');

            return;
        }

        $pemain = SkdPemain::create(['room_id' => $room->id, 'nama' => trim($this->nama), 'karakter' => $this->karakter]);
        session([
            'skd.nama' => trim($this->nama),
            'skd.karakter' => $this->karakter,
            "skd.pemain.{$room->id}" => $pemain->id,
        ]);
    }

    public function mulai(): void
    {
        $room = $this->room();
        abort_unless($this->sayaHost($room), 403);
        if (! $room->mulai()) {
            $this->dispatch('toast', pesan: 'Soalnya belum ada untuk pengaturan ini 😢');
        }
    }

    public function jawab(string $huruf): void
    {
        $saya = $this->saya();
        if ($saya) {
            $this->room()->jawab($saya, $huruf);
        }
    }

    public function tutupSoal(): void
    {
        $room = $this->room();
        abort_unless($this->sayaHost($room), 403);
        $room->tutupSoal();
    }

    public function lanjut(): void
    {
        $room = $this->room();
        abort_unless($this->sayaHost($room), 403);
        $room->lanjut();
    }

    /** Dipanggil wire:poll — cukup cek apakah soal perlu ditutup (waktu habis / semua sudah jawab). */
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
        $pemain = $room->pemain()->orderBy('id')->get();
        $soal = $room->status === 'main' ? $room->soalSekarang() : null;

        $data = [
            'room' => $room,
            'saya' => $saya,
            'host' => $saya && $room->host_id === $saya->id,
            'pemain' => $pemain,
            'karakterList' => Karakter::semua(),
            'dipakai' => $pemain->pluck('karakter')->all(),
            'soal' => $soal,
            'urutan' => $soal ? $soal->urutanOpsi($room->kode) : [],
            'jawabanSoal' => $soal ? $room->jawaban()->where('nomor', $room->nomor)->get()->keyBy('pemain_id') : collect(),
            'batas' => $room->batasWaktu(),
            'namaHost' => $pemain->firstWhere('id', $room->host_id)?->nama ?? 'host',
        ];

        if ($room->fase === 'klasemen' || $room->status === 'selesai') {
            $data['klasemen'] = $room->klasemen();
            $data['naikTurun'] = $room->status === 'selesai' ? [] : $room->perubahanPosisi();
        }
        if ($room->status === 'selesai' && $saya) {
            $data['rekap'] = $this->rekap($saya);
        }

        return view('livewire.skd.main', $data);
    }

    /** Rekap pribadi di akhir: nilai per subtes, akurasi per kategori, daftar soal yang belum tepat. */
    private function rekap(SkdPemain $saya): array
    {
        $jawaban = SkdJawaban::query()->with('soal')->where('pemain_id', $saya->id)->orderBy('nomor')->get();

        $perSubtes = $jawaban->groupBy(fn ($j) => $j->soal->subtes)->map(fn ($g, $s) => [
            'skor' => (int) $g->sum('skor'),
            'maks' => $g->count() * 5,
            'jumlah' => $g->count(),
            'benar' => $g->where('skor', 5)->count(),
            'info' => SkdSoal::SUBTES[$s],
        ]);
        $perKategori = $jawaban->groupBy(fn ($j) => $j->soal->subtes . ' · ' . $j->soal->kategori)->map(fn ($g) => [
            'benar' => $g->where('skor', 5)->count(),
            'jumlah' => $g->count(),
        ])->sortBy(fn ($k) => $k['benar'] / max(1, $k['jumlah']));

        return [
            'perSubtes' => $perSubtes,
            'perKategori' => $perKategori,
            'salah' => $jawaban->filter(fn ($j) => $j->skor < 5)->values(),
            'total' => (int) $jawaban->sum('skor'),
            'maks' => $jawaban->count() * 5,
        ];
    }
}
