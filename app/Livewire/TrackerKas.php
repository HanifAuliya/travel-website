<?php

namespace App\Livewire;

use App\Models\Member;
use App\Models\Setoran;
use App\Models\Trip;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Tracker setoran kas per anggota untuk trip berikutnya.
 * Semua orang bisa melihat; hanya bendahara (pakai PIN) yang bisa mencatat/menghapus.
 */
class TrackerKas extends Component
{
    private const SESI = 'kas.bendahara';

    #[Locked]
    public int $tripId;

    public ?int $memberId = null;

    public string $jumlah = '';

    public string $catatan = '';

    public string $pin = '';

    public function mount(Trip $trip): void
    {
        $this->tripId = $trip->id;
    }

    #[Computed]
    public function trip(): Trip
    {
        return Trip::query()->with('receipt.lines')->findOrFail($this->tripId);
    }

    #[Computed]
    public function pinAktif(): bool
    {
        return filled(config('kitakita.pin_bendahara'));
    }

    #[Computed]
    public function bendahara(): bool
    {
        return $this->pinAktif && session(self::SESI) === $this->tripId;
    }

    public function masuk(): void
    {
        if (! $this->pinAktif) {
            return;
        }

        $kunci = 'pin-bendahara:' . request()->ip();
        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            $this->addError('pin', 'Kebanyakan salah. Tunggu ' . RateLimiter::availableIn($kunci) . ' detik lagi.');
            return;
        }

        if (! hash_equals((string) config('kitakita.pin_bendahara'), trim($this->pin))) {
            RateLimiter::hit($kunci, 60);
            $this->addError('pin', 'PIN salah. Bendahara beneran bukan nih? 🤨');
            return;
        }

        RateLimiter::clear($kunci);
        session()->regenerate();
        session()->put(self::SESI, $this->tripId);
        $this->reset('pin');
        unset($this->bendahara);
        $this->dispatch('toast', pesan: 'Mode bendahara aktif. Tagih yang tegas!');
    }

    public function keluar(): void
    {
        session()->forget(self::SESI);
        unset($this->bendahara);
    }

    public function simpan(): void
    {
        abort_unless($this->bendahara, 403);

        $data = $this->validate([
            'memberId' => ['required', 'integer', Rule::exists('members', 'id')],
            'jumlah' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'catatan' => ['nullable', 'string', 'max:120'],
        ], [], ['memberId' => 'anggota', 'jumlah' => 'jumlah setoran']);

        $setoran = $this->trip->setoran()->create([
            'member_id' => $data['memberId'],
            'jumlah' => (int) $data['jumlah'],
            'catatan' => filled($data['catatan']) ? trim($data['catatan']) : null,
            'disetor_at' => today(),
        ]);

        $this->reset('memberId', 'jumlah', 'catatan');
        $this->dispatch('toast', pesan: '💸 Setoran ' . $setoran->member->name . ' ' . self::rp($setoran->jumlah) . ' dicatat!');
    }

    public function hapus(int $setoranId): void
    {
        abort_unless($this->bendahara, 403);

        Setoran::query()->where('trip_id', $this->tripId)->findOrFail($setoranId)->delete();
        $this->dispatch('toast', pesan: 'Setoran dihapus.');
    }

    public static function rp(int|float $n): string
    {
        return 'Rp' . number_format($n, 0, ',', '.');
    }

    public function render()
    {
        $trip = $this->trip;
        $estimasi = $trip->receipt;
        $target = $estimasi ? (int) ceil($estimasi->perOrang()) : null;

        $perAnggota = $trip->setoran()->whereNotNull('member_id')
            ->selectRaw('member_id, SUM(jumlah) as total')->groupBy('member_id')
            ->pluck('total', 'member_id');

        $anggota = Member::query()->orderBy('urutan')->get()->map(function (Member $m) use ($perAnggota, $target) {
            $setor = (int) ($perAnggota[$m->id] ?? 0);
            $persen = $target ? min(100, $setor / $target * 100) : null;

            return (object) [
                'id' => $m->id,
                'nama' => $m->name,
                'avatar' => $m->avatarUrl(),
                'setor' => $setor,
                'kurang' => $target ? max(0, $target - $setor) : null,
                'persen' => $persen,
                'status' => match (true) {
                    $target === null => ['TERCATAT', 'bg-white'],
                    $setor >= $target => ['LUNAS ✅', 'bg-sage-600 text-white'],
                    $persen >= 50 => ['AMAN 👍', 'bg-mustard-400'],
                    $setor > 0 => ['NYICIL 🐢', 'bg-white'],
                    default => ['BELUM SETOR 👀', 'bg-sunset-500 text-white'],
                },
            ];
        });

        $terkumpul = (int) $trip->setoran()->sum('jumlah');
        $totalEstimasi = $estimasi?->total();

        return view('livewire.tracker-kas', [
            'anggota' => $anggota,
            'target' => $target,
            'terkumpul' => $terkumpul,
            'totalEstimasi' => $totalEstimasi,
            'persenTotal' => $totalEstimasi ? min(100, $terkumpul / $totalEstimasi * 100) : null,
            'lunas' => $target ? $anggota->where('setor', '>=', $target)->count() : 0,
            'riwayat' => $trip->setoran()->with('member')->latest('disetor_at')->latest('id')->take(8)->get(),
        ]);
    }
}
