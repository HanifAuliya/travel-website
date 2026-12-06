<?php

namespace App\Livewire\Skd;

use App\Models\SkdJawaban;
use App\Models\SkdPemain;
use App\Models\SkdRoom;
use App\Models\SkdSoal;
use App\Support\Skd\Karakter;
use Illuminate\Database\UniqueConstraintViolationException;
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

    public string $karakter = '';

    public function mount(SkdRoom $room): void
    {
        $this->roomId = $room->id;
        $this->karakter = (string) session('skd.karakter', '');
    }

    private function room(): SkdRoom
    {
        return SkdRoom::query()->findOrFail($this->roomId);
    }

    /** Pemain milik browser ini. Kalau karakternya sudah diambil alih dari HP lain, HP ini lepas. */
    private function saya(): ?SkdPemain
    {
        $id = session("skd.pemain.{$this->roomId}");
        $pemain = $id ? SkdPemain::query()->where('room_id', $this->roomId)->find($id) : null;
        if ($pemain && ! $pemain->milik(SkdPemain::tokenSesi())) {
            session()->forget("skd.pemain.{$this->roomId}");

            return null;
        }

        return $pemain;
    }

    private function sayaHost(SkdRoom $room): bool
    {
        $saya = $this->saya();

        return $saya && $room->host_id === $saya->id;
    }

    /**
     * Masuk room pakai karakter. Satu karakter cuma bisa dipegang satu orang:
     *  - karakter yang pemainnya masih online di room → ditolak;
     *  - karakter yang pemainnya sudah keluar / putus jaringan (nggak ada detak > 15 dtk) → masuk lagi
     *    sebagai pemain yang sama, skor & jawabannya tetap.
     */
    public function masuk(): void
    {
        $room = $this->room();
        if ($this->saya()) {
            return;
        }
        $this->validate([
            'karakter' => ['required', Rule::in(array_keys(Karakter::semua()))],
        ], ['karakter.required' => 'Pilih karakter dulu ya.', 'karakter.in' => 'Pilih karakter dulu ya.']);

        $sesi = SkdPemain::tokenSesi();
        $pemain = $room->pemain()->where('karakter', $this->karakter)->first();
        if ($pemain && $pemain->online() && ! $pemain->milik($sesi)) {
            $this->addError('karakter', Karakter::cari($this->karakter)['nama'] . ' lagi dipakai di room ini. Pilih karakter lain ya.');

            return;
        }
        if ($pemain) {
            $pemain->update(['sesi' => $sesi, 'terlihat_at' => now()]);
            $room->masukLagi($pemain);
        } elseif ($room->status === 'selesai') {
            $this->addError('karakter', 'Room-nya udah selesai, dan kamu nggak ikut main di sini.');

            return;
        } elseif ($room->pemain()->count() >= SkdRoom::MAKS_PEMAIN) {
            $this->addError('karakter', 'Room-nya udah penuh, kita berdelapan udah masuk semua.');

            return;
        } else {
            try {
                $pemain = SkdPemain::create([
                    'room_id' => $room->id, 'nama' => Karakter::cari($this->karakter)['nama'], 'karakter' => $this->karakter,
                    'sesi' => $sesi, 'terlihat_at' => now(),
                ]);
            } catch (UniqueConstraintViolationException) {
                // ada yang pencet masuk pakai karakter yang sama barengan
                $this->addError('karakter', Karakter::cari($this->karakter)['nama'] . ' barusan dipilih orang lain. Pilih karakter lain ya.');

                return;
            }
            if (! $room->host_id) {
                $room->update(['host_id' => $pemain->id]);
            }
        }

        session([
            'skd.karakter' => $this->karakter,
            "skd.pemain.{$room->id}" => $pemain->id,
        ]);
    }

    public function keluar(): void
    {
        if ($saya = $this->saya()) {
            $this->room()->keluar($saya);
        }
        session()->forget("skd.pemain.{$this->roomId}");
        $this->redirectRoute('skd', navigate: false);
    }

    public function siap(): void
    {
        if ($saya = $this->saya()) {
            $this->room()->siap($saya);
        }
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

    /** "Lanjut duluan" milik host, kalau ada yang kelamaan / kendala jaringan. */
    public function lanjut(?string $dariJeda = null): void
    {
        $room = $this->room();
        abort_unless($this->sayaHost($room), 403);
        $room->lanjut($dariJeda);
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
        if ($saya?->keluar) {
            // Sesi ini masih nyimpen pemain yang sudah pencet Keluar (mis. dari HP lain) → tampilkan form masuk lagi
            session()->forget("skd.pemain.{$this->roomId}");
            $saya = null;
        }
        if ($saya && (! $saya->terlihat_at || $saya->terlihat_at->lt(now()->subSeconds(3)))) {
            $saya->forceFill(['terlihat_at' => now()])->saveQuietly(); // detak: "HP-ku masih nyambung"
        }
        $pemain = $room->pemain()->orderBy('id')->get();
        $aktif = $pemain->where('keluar', false)->values();
        $dipakai = $pemain->filter(fn (SkdPemain $p) => $p->online())->pluck('karakter')->all();
        $soal = $room->status === 'main' ? $room->soalSekarang() : null;

        $data = [
            'room' => $room,
            'saya' => $saya,
            'host' => $saya && $room->host_id === $saya->id,
            'pemain' => $pemain,
            'aktif' => $aktif,
            'tandaJeda' => $room->tandaJeda(),
            'karakterList' => Karakter::semua(),
            'dipakai' => $dipakai, // lagi dipegang orang yang online → nggak bisa dipilih
            'diRoom' => array_values(array_diff($pemain->pluck('karakter')->all(), $dipakai)), // keluar / putus → bisa masuk lagi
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
