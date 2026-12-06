<?php

namespace App\Livewire;

use App\Models\Member;
use App\Models\Trip;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Tracker setoran kas per anggota untuk trip berikutnya.
 * Hanya untuk dilihat; setoran dicatat lewat halaman admin (/admin/setoran).
 */
class TrackerKas extends Component
{
    #[Locked]
    public int $tripId;

    public function mount(Trip $trip): void
    {
        $this->tripId = $trip->id;
    }

    #[Computed]
    public function trip(): Trip
    {
        return Trip::query()->with('receipt.lines')->findOrFail($this->tripId);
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
