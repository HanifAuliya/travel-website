<?php

namespace App\Livewire;

use App\Models\Award;
use App\Models\Member;
use App\Models\QuizScore;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Kuis "Seberapa kenal kamu sama squad?".
 * Soal dibuat dari data anggota (kebiasaan, fun fact, julukan, quote, award).
 * Kunci jawaban & skor disimpan di sisi server, jadi tidak bisa diintip/diubah dari browser.
 */
class Kuis extends Component
{
    public const JUMLAH_SOAL = 8;

    private const SESI = 'kuis';

    #[Locked]
    public string $fase = 'mulai'; // mulai | main | selesai

    /** @var array<int, array{tanya: string, kutipan: ?string, pilihan: array<int, string>}> */
    #[Locked]
    public array $soal = [];

    #[Locked]
    public int $nomor = 0;

    #[Locked]
    public int $skor = 0;

    #[Locked]
    public ?int $dijawab = null;

    #[Locked]
    public ?int $kunciTerakhir = null;

    #[Locked]
    public int $durasi = 0;

    #[Locked]
    public bool $tersimpan = false;

    public string $nama = '';

    public function mulai(): void
    {
        $members = Member::query()->orderBy('urutan')->get();
        if ($members->count() < 4) {
            return;
        }

        $soal = [];
        $kunci = [];
        foreach ($this->bankSoal($members)->shuffle()->take(self::JUMLAH_SOAL) as $s) {
            $pilihan = $members->where('id', '!=', $s['benar']->id)->shuffle()->take(3)->push($s['benar'])->shuffle()->values();
            $soal[] = ['tanya' => $s['tanya'], 'kutipan' => $s['kutipan'], 'pilihan' => $pilihan->pluck('name')->all()];
            $kunci[] = $pilihan->search(fn ($m) => $m->id === $s['benar']->id);
        }

        session()->put(self::SESI, ['kunci' => $kunci, 'mulai' => now()->timestamp, 'skor' => 0, 'dijawab' => []]);
        $this->fill(['fase' => 'main', 'soal' => $soal, 'nomor' => 0, 'skor' => 0, 'dijawab' => null, 'kunciTerakhir' => null, 'durasi' => 0, 'tersimpan' => false]);
    }

    public function jawab(int $pilihan): void
    {
        $sesi = session(self::SESI);
        if ($this->fase !== 'main' || ! $sesi || $this->dijawab !== null || in_array($this->nomor, $sesi['dijawab'], true)) {
            return;
        }

        $benar = $sesi['kunci'][$this->nomor] ?? null;
        $sesi['dijawab'][] = $this->nomor;
        if ($pilihan === $benar) {
            $sesi['skor']++;
        }
        session()->put(self::SESI, $sesi);

        $this->dijawab = $pilihan;
        $this->kunciTerakhir = $benar;
        $this->skor = $sesi['skor'];
    }

    public function lanjut(): void
    {
        if ($this->fase !== 'main' || $this->dijawab === null) {
            return;
        }

        if ($this->nomor + 1 < count($this->soal)) {
            $this->nomor++;
            $this->dijawab = null;
            $this->kunciTerakhir = null;
            return;
        }

        $sesi = session(self::SESI);
        $this->durasi = max(1, now()->timestamp - ($sesi['mulai'] ?? now()->timestamp));
        $this->fase = 'selesai';
    }

    public function simpanSkor(): void
    {
        $sesi = session(self::SESI);
        if ($this->fase !== 'selesai' || $this->tersimpan || ! $sesi) {
            return;
        }

        $this->validate(['nama' => ['required', 'string', 'min:2', 'max:30']], [], ['nama' => 'nama']);

        $kunci = 'kuis-skor:' . request()->ip();
        if (RateLimiter::tooManyAttempts($kunci, 10)) {
            $this->addError('nama', 'Kebanyakan main nih, coba lagi nanti 😄');
            return;
        }
        RateLimiter::hit($kunci, 3600);

        QuizScore::create([
            'nama' => trim($this->nama),
            'skor' => $sesi['skor'],
            'total' => count($sesi['kunci']),
            'durasi_detik' => $this->durasi,
        ]);
        session()->forget(self::SESI);
        $this->tersimpan = true;
        $this->dispatch('toast', pesan: '🏆 Skor kamu masuk papan skor!');
    }

    public function ulang(): void
    {
        $this->reset('nama');
        $this->mulai();
    }

    private function bankSoal($members)
    {
        $bank = collect();
        foreach ($members as $m) {
            $bank->push(['tanya' => 'Siapa yang kebiasaannya kayak gini?', 'kutipan' => $m->habit, 'benar' => $m]);
            $bank->push(['tanya' => 'Fun fact ini punya siapa?', 'kutipan' => $m->fun_fact, 'benar' => $m]);
            $bank->push(['tanya' => 'Siapa yang dijuluki…', 'kutipan' => $m->nickname, 'benar' => $m]);
            $bank->push(['tanya' => 'Siapa yang paling sering bilang ini?', 'kutipan' => $m->quote, 'benar' => $m]);
        }
        foreach (Award::query()->with('member')->get() as $a) {
            if ($a->member) {
                $bank->push(['tanya' => 'Siapa pemenang award ini?', 'kutipan' => $a->ikon . ' ' . $a->kategori, 'benar' => $a->member]);
            }
        }

        return $bank->filter(fn ($s) => filled($s['kutipan']));
    }

    public function render()
    {
        return view('livewire.kuis', [
            'papan' => QuizScore::query()->peringkat()->take(10)->get(),
        ]);
    }
}
