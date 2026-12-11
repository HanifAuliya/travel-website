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

    /** Status tiap pemain di render sebelumnya [id => [status, nama]] — buat kabar "X keluar / masuk / putus". */
    public array $jejak = [];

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
     *  - karakter yang masih dipegang pemain di room (belum Keluar) → ditolak, kecuali dari HP/browser yang sama
     *    (putus jaringan lalu buka lagi = masuk lagi, skor tetap);
     *  - karakter yang pemainnya sudah pencet Keluar / dilepas host → bisa dipakai masuk lagi.
     * Room yang sudah jalan tetap bisa dimasuki: pemain baru nyusul mulai soal yang sedang berjalan.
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
        if ($pemain && ! $pemain->keluar && ! $pemain->milik($sesi)) {
            $nama = Karakter::cari($this->karakter)['nama'];
            $this->addError('karakter', $pemain->online()
                ? "$nama lagi dipakai di room ini. Pilih karakter lain ya."
                : "$nama masih kecatat di room ini. Kalau itu kamu dari HP lain, minta host pencet 🔓 Lepas dulu ya.");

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
                    'mulai_nomor' => $room->status === 'main' ? $room->nomor : 0,
                ]);
            } catch (UniqueConstraintViolationException) {
                // ada yang pencet masuk pakai karakter yang sama barengan
                $this->addError('karakter', Karakter::cari($this->karakter)['nama'] . ' barusan dipilih orang lain. Pilih karakter lain ya.');

                return;
            }
            if (! $room->host_id) {
                $room->update(['host_id' => $pemain->id]);
            }
            if ($pemain->mulai_nomor > 0 || ($room->status === 'main' && $room->fase !== 'soal')) {
                $this->kabar(['teks' => "⏱️ Kamu nyusul mulai soal " . ($room->nomor + 1) . ". Soal sebelumnya nggak dihitung, santai aja!", 'jenis' => 'info']);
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

    /** Host melepas karakter pemain yang putus (mis. dia ganti HP/browser), biar bisa dipilih lagi. */
    public function lepas(int $pemainId): void
    {
        $room = $this->room();
        abort_unless($this->sayaHost($room), 403);
        $pemain = $room->pemain()->find($pemainId);
        if (! $pemain || $pemain->id === $this->saya()?->id || $pemain->online()) {
            return;
        }
        $room->keluar($pemain);
        $this->kabar(['teks' => "🔓 {$pemain->nama} dilepas, karakternya bisa dipakai masuk lagi.", 'jenis' => 'info']);
    }

    private function kabar(array ...$daftar): void
    {
        $this->dispatch('kabar-skd', daftar: $daftar);
    }

    /** Bandingkan status pemain dengan render sebelumnya → kabar ke layar (selain diri sendiri). */
    private function kabarPerubahan($pemain, ?SkdPemain $saya, SkdRoom $room): void
    {
        $sekarang = $pemain->mapWithKeys(fn (SkdPemain $p) => [
            $p->id => [$p->keluar ? 'keluar' : ($p->online() ? 'on' : 'off'), $p->nama, $p->mulai_nomor],
        ])->all();
        $lama = $this->jejak;
        $this->jejak = $sekarang;
        if (! $lama) {
            return; // render pertama: cuma ambil patokan
        }

        $kabar = [];
        foreach ($sekarang as $id => [$status, $nama, $mulai]) {
            if ($id === $saya?->id) {
                continue;
            }
            $dulu = $lama[$id][0] ?? null;
            $teks = match (true) {
                $dulu === null && $status !== 'keluar' => $mulai > 0
                    ? "👋 $nama nyusul masuk di soal " . ($mulai + 1) . '!'
                    : "👋 $nama masuk room!",
                $dulu !== 'keluar' && $status === 'keluar' => "🚪 $nama keluar dari room",
                $dulu === 'keluar' && $status !== 'keluar' => "🔁 $nama masuk lagi!",
                $dulu === 'on' && $status === 'off' => "📵 $nama putus koneksi…",
                $dulu === 'off' && $status === 'on' => "🔌 $nama udah nyambung lagi!",
                default => null,
            };
            if ($teks) {
                $kabar[] = ['teks' => $teks, 'jenis' => in_array($status, ['keluar', 'off'], true) ? 'pergi' : 'datang'];
            }
        }
        foreach (array_diff_key($lama, $sekarang) as $id => [, $nama]) {
            if ($id !== $saya?->id) {
                $kabar[] = ['teks' => "🚪 $nama keluar dari room", 'jenis' => 'pergi'];
            }
        }
        if ($kabar) {
            $this->kabar(...$kabar);
        }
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
        $token = SkdPemain::tokenSesi();
        // Masih dipegang orang (belum Keluar) → nggak bisa dipilih; kecuali punya browser ini sendiri
        $dipakai = $pemain->filter(fn (SkdPemain $p) => ! $p->keluar && ! $p->milik($token))->pluck('karakter')->all();
        $this->kabarPerubahan($pemain, $saya, $room);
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
            'diRoom' => array_values(array_diff($pemain->pluck('karakter')->all(), $dipakai)), // sudah keluar / punya sendiri → masuk lagi
            'putus' => $aktif->filter(fn (SkdPemain $p) => ! $p->online() && $p->id !== $saya?->id)->values(),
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
            $data['rekap'] = $this->rekap($saya, $room);
        }

        return view('livewire.skd.main', $data);
    }

    /** Rekap pribadi di akhir: nilai per subtes, akurasi per kategori, daftar soal yang belum tepat. */
    private function rekap(SkdPemain $saya, SkdRoom $room): array
    {
        $jawaban = SkdJawaban::query()->with('soal')->where('pemain_id', $saya->id)->orderBy('nomor')->get();

        $perSubtes = $jawaban->groupBy(fn ($j) => $j->soal->subtes)->map(fn ($g, $s) => [
            'skor' => (int) $g->sum('skor'),
            'maks' => $g->count() * 5,
            'jumlah' => $g->count(),
            'benar' => $g->where('skor', 5)->count(),
            'info' => SkdSoal::SUBTES[$s],
        ]);
        $simulasi = null;
        if ($room->simulasi()) {
            // Nilai asli SKD: soal yang nggak sempat dikerjakan tetap dihitung (nilainya 0)
            $perSubtes = collect(SkdSoal::SOAL_SKD)->map(fn ($n, $s) => [
                'skor' => (int) ($perSubtes[$s]['skor'] ?? 0),
                'maks' => $n * 5,
                'jumlah' => $n,
                'benar' => (int) ($perSubtes[$s]['benar'] ?? 0),
                'info' => SkdSoal::SUBTES[$s],
            ]);
            $simulasi = [
                'lulus' => $perSubtes->every(fn ($r) => $r['skor'] >= $r['info'][2]),
                'dikerjakan' => $jawaban->whereNotNull('pilihan')->count(),
            ];
        }
        $perKategori = $jawaban->groupBy(fn ($j) => $j->soal->subtes . ' · ' . $j->soal->kategori)->map(fn ($g) => [
            'benar' => $g->where('skor', 5)->count(),
            'jumlah' => $g->count(),
        ])->sortBy(fn ($k) => $k['benar'] / max(1, $k['jumlah']));

        return [
            'perSubtes' => $perSubtes,
            'perKategori' => $perKategori,
            'salah' => $jawaban->filter(fn ($j) => $j->skor < 5)->values(),
            'total' => (int) $jawaban->sum('skor'),
            'maks' => $simulasi ? SkdRoom::JUMLAH_SIMULASI * 5 : $jawaban->count() * 5,
            'simulasi' => $simulasi,
        ];
    }
}
