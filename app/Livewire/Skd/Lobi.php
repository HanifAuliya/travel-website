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
    public string $karakter = '';

    public array $subtes = ['TIU'];

    public string $kategori = '';

    public int $jumlah = 10;

    public int $waktu = 0;

    public int $klasemenTiap = 5;

    public bool $pembahasan = true;

    /** Mode simulasi CAT CPNS: semua pengaturan dikunci seperti tes aslinya. */
    public bool $simulasi = false;

    public string $kodeGabung = '';

    public const PILIHAN_JUMLAH = [5, 10, 20, 30, 50];

    public const PILIHAN_WAKTU = [0 => 'Santai (tanpa waktu)', 30 => '30 detik', 60 => '1 menit', 90 => '1,5 menit'];

    public const PILIHAN_KLASEMEN = [5 => 'Tiap 5 soal', 10 => 'Tiap 10 soal', 0 => 'Di akhir aja'];

    public function mount(): void
    {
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
        if (in_array($s, $this->subtes, true)) {
            $this->subtes = array_values(array_diff($this->subtes, [$s]));
        } elseif ($s === 'TOEFL' || in_array('TOEFL', $this->subtes, true)) {
            // TOEFL berdiri sendiri, nggak dicampur dengan TWK/TIU/TKP
            $this->subtes = [$s];
        } else {
            $this->subtes = array_values(array_intersect(array_keys(SkdSoal::SUBTES), [...$this->subtes, $s]));
        }
        $this->kategori = '';
        if ($this->jumlah === SkdRoom::JUMLAH_TRYOUT && $this->subtes !== ['TOEFL']) {
            $this->jumlah = 10;
        }
    }

    private function aturan(): array
    {
        return [
            'karakter' => ['required', Rule::in(array_keys(Karakter::semua()))],
            'subtes' => ['required', 'array', 'min:1'],
            'subtes.*' => [Rule::in(array_keys(SkdSoal::SUBTES))],
            'kategori' => ['nullable', 'string', 'max:80'],
            'jumlah' => ['required', 'integer', Rule::in($this->subtes === ['TOEFL'] ? [...self::PILIHAN_JUMLAH, SkdRoom::JUMLAH_TRYOUT] : self::PILIHAN_JUMLAH)],
            'waktu' => ['required', 'integer', Rule::in(array_keys(self::PILIHAN_WAKTU))],
            'klasemenTiap' => ['required', 'integer', Rule::in(array_keys(self::PILIHAN_KLASEMEN))],
            'pembahasan' => ['boolean'],
        ];
    }

    public function buat(bool $sendiri = false): void
    {
        if ($this->simulasi) {
            // Nggak bisa diatur: susunan, waktu, dan skor mengikuti SKD asli
            [$this->subtes, $this->kategori, $this->jumlah] = [array_keys(SkdSoal::SOAL_SKD), '', 10];
        }
        $this->validate($this->aturan(), [
            'subtes.required' => 'Pilih minimal satu subtes.',
            'karakter.required' => 'Pilih karakter dulu ya.',
        ]);
        if (in_array('TOEFL', $this->subtes, true) && count($this->subtes) > 1) {
            $this->addError('subtes', 'TOEFL nggak bisa digabung dengan TWK/TIU/TKP, pilih salah satu ya.');

            return;
        }
        $tryout = $this->subtes === ['TOEFL'] && $this->jumlah === SkdRoom::JUMLAH_TRYOUT;

        $kunci = 'skd-room:' . request()->ip();
        if (RateLimiter::tooManyAttempts($kunci, 30)) {
            $this->addError('karakter', 'Kebanyakan bikin room, istirahat sebentar ya 😄');

            return;
        }
        RateLimiter::hit($kunci, 3600);

        $room = SkdRoom::buat(array_merge([
            'subtes' => $this->subtes,
            'kategori' => ! $tryout && count($this->subtes) === 1 && $this->kategori !== '' ? $this->kategori : null,
            'jumlah' => $this->jumlah,
            'waktu' => $this->waktu,
            'klasemen_tiap' => $this->klasemenTiap,
            'pembahasan' => $this->pembahasan,
            'simulasi' => false,
        ], $this->simulasi ? [
            'jumlah' => SkdRoom::JUMLAH_SIMULASI, 'waktu' => 0, 'klasemen_tiap' => 0, 'pembahasan' => false, 'simulasi' => true,
        ] : []));
        if (! $room->pilihSoal()) {
            $room->delete();
            $this->addError('subtes', 'Belum ada soal untuk pilihan ini.');

            return;
        }

        // Nama pemain = nama karakter (kita berdelapan), nggak perlu ngetik
        $pemain = SkdPemain::create([
            'room_id' => $room->id, 'nama' => Karakter::cari($this->karakter)['nama'], 'karakter' => $this->karakter,
            'sesi' => SkdPemain::tokenSesi(), 'terlihat_at' => now(),
        ]);
        $room->update(['host_id' => $pemain->id]);
        session([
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
