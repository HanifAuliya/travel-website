<?php

namespace App\Livewire\Skd;

use App\Models\SkdPemain;
use App\Models\SkdRoom;
use App\Models\SkdSoal;
use App\Support\Skd\Karakter;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

/** Halaman depan Latihan SKD: atur & buat room (bareng / sendiri), atau gabung pakai kode. */
class Lobi extends Component
{
    public string $nama = '';

    public string $karakter = '';

    public array $subtes = ['TIU'];

    public string $kategori = '';

    public int $jumlah = 10;

    public int $waktu = 0;

    public int $klasemenTiap = 5;

    public bool $pembahasan = true;

    public string $kodeGabung = '';

    public const PILIHAN_JUMLAH = [5, 10, 20, 30, 50];

    public const PILIHAN_WAKTU = [0 => 'Santai (tanpa waktu)', 30 => '30 detik', 60 => '1 menit', 90 => '1,5 menit'];

    public const PILIHAN_KLASEMEN = [5 => 'Tiap 5 soal', 10 => 'Tiap 10 soal', 0 => 'Di akhir aja'];

    public function mount(): void
    {
        $this->nama = (string) session('skd.nama', '');
        $this->karakter = (string) session('skd.karakter', '');
    }

    /** Jumlah isi soal yang berbeda per subtes (bank boleh berisi soal kembar). */
    #[Computed]
    public function jumlahUnik(): array
    {
        return SkdSoal::query()->where('aktif', true)
            ->selectRaw('subtes, count(distinct sidik) as n')->groupBy('subtes')
            ->pluck('n', 'subtes')->map(fn ($n) => (int) $n)->all();
    }

    #[Computed]
    public function jumlahSoal(): array
    {
        return SkdSoal::query()->where('aktif', true)
            ->selectRaw('subtes, kategori, count(*) as n')->groupBy('subtes', 'kategori')
            ->orderBy('subtes')->orderBy('kategori')->get()
            ->groupBy('subtes')
            ->map(fn ($baris) => $baris->pluck('n', 'kategori')->all())
            ->all();
    }

    public function pilihSubtes(string $s): void
    {
        if (! isset(SkdSoal::SUBTES[$s])) {
            return;
        }
        $this->subtes = in_array($s, $this->subtes, true)
            ? array_values(array_diff($this->subtes, [$s]))
            : array_values(array_intersect(array_keys(SkdSoal::SUBTES), [...$this->subtes, $s]));
        $this->kategori = '';
    }

    private function aturan(): array
    {
        return [
            'nama' => ['required', 'string', 'min:2', 'max:20'],
            'karakter' => ['required', Rule::in(array_keys(Karakter::semua()))],
            'subtes' => ['required', 'array', 'min:1'],
            'subtes.*' => [Rule::in(array_keys(SkdSoal::SUBTES))],
            'kategori' => ['nullable', 'string', 'max:80'],
            'jumlah' => ['required', 'integer', Rule::in(self::PILIHAN_JUMLAH)],
            'waktu' => ['required', 'integer', Rule::in(array_keys(self::PILIHAN_WAKTU))],
            'klasemenTiap' => ['required', 'integer', Rule::in(array_keys(self::PILIHAN_KLASEMEN))],
            'pembahasan' => ['boolean'],
        ];
    }

    public function buat(bool $sendiri = false): void
    {
        $this->validate($this->aturan(), [
            'subtes.required' => 'Pilih minimal satu subtes.',
            'karakter.required' => 'Pilih karakter dulu ya.',
        ], ['nama' => 'nama']);

        $kunci = 'skd-room:' . request()->ip();
        if (RateLimiter::tooManyAttempts($kunci, 30)) {
            $this->addError('nama', 'Kebanyakan bikin room, istirahat sebentar ya 😄');

            return;
        }
        RateLimiter::hit($kunci, 3600);

        $room = SkdRoom::buat([
            'subtes' => $this->subtes,
            'kategori' => count($this->subtes) === 1 && $this->kategori !== '' ? $this->kategori : null,
            'jumlah' => $this->jumlah,
            'waktu' => $this->waktu,
            'klasemen_tiap' => $this->klasemenTiap,
            'pembahasan' => $this->pembahasan,
        ]);
        if (! $room->pilihSoal()) {
            $room->delete();
            $this->addError('subtes', 'Belum ada soal untuk pilihan ini.');

            return;
        }

        $pemain = SkdPemain::create(['room_id' => $room->id, 'nama' => trim($this->nama), 'karakter' => $this->karakter]);
        $room->update(['host_id' => $pemain->id]);
        session([
            'skd.nama' => trim($this->nama),
            'skd.karakter' => $this->karakter,
            "skd.pemain.{$room->id}" => $pemain->id,
        ]);

        if ($sendiri) {
            $room->mulai();
        }

        $this->redirectRoute('skd.room', ['kode' => $room->kode]);
    }

    public function gabung(): void
    {
        $kode = strtoupper(trim($this->kodeGabung));
        if (! SkdRoom::query()->where('kode', $kode)->exists()) {
            $this->addError('kodeGabung', 'Kode room nggak ketemu. Cek lagi ya!');

            return;
        }
        $this->redirectRoute('skd.room', ['kode' => $kode]);
    }

    public function render()
    {
        return view('livewire.skd.lobi', [
            'karakterList' => Karakter::semua(),
            'subtesInfo' => SkdSoal::SUBTES,
        ]);
    }
}
