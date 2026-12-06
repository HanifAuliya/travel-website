<?php

namespace App\Livewire;

use App\Models\GuestbookNote;
use App\Models\Member;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * Buku tamu / Drop Kenangan.
 * Catatan tersimpan di database, jadi semua pengunjung melihat papan yang sama.
 */
class BukuTamu extends Component
{
    public const TAMU = 'Teman / Tamu Spesial';

    public string $author = '';

    #[Validate('required|string|min:3|max:80', as: 'judul')]
    public string $title = '';

    #[Validate('required|string|min:5|max:500', as: 'isi catatan')]
    public string $message = '';

    public int $tampil = 6;

    public function mount(): void
    {
        $this->author = Member::query()->orderBy('urutan')->value('name') ?? self::TAMU;
    }

    #[Computed]
    public function penulis(): array
    {
        return Member::query()->orderBy('urutan')->get(['name', 'nickname'])
            ->mapWithKeys(fn ($m) => [$m->name => "{$m->name} ({$m->nickname})"])
            ->put(self::TAMU, self::TAMU)
            ->all();
    }

    #[Computed]
    public function notes()
    {
        return GuestbookNote::query()->latest()->take($this->tampil)->get();
    }

    #[Computed]
    public function total(): int
    {
        return GuestbookNote::query()->count();
    }

    public function simpan(): void
    {
        $this->validate([
            'author' => ['required', Rule::in(array_keys($this->penulis))],
        ], [], ['author' => 'nama']);
        $this->validate();

        // Anti-spam sederhana: maksimal 3 catatan per menit per pengunjung
        $kunci = 'buku-tamu:' . request()->ip();
        if (RateLimiter::tooManyAttempts($kunci, 3)) {
            $this->addError('message', 'Pelan-pelan dulu ya, coba lagi sebentar lagi.');
            return;
        }
        RateLimiter::hit($kunci, 60);

        GuestbookNote::create([
            'author' => $this->author,
            'title' => trim($this->title),
            'message' => trim($this->message),
            'color' => GuestbookNote::COLORS[array_rand(GuestbookNote::COLORS)],
        ]);

        $this->reset('title', 'message');
        unset($this->notes, $this->total);
        $this->dispatch('toast', pesan: 'Sticky note berhasil ditempel!');
    }

    public function lebihBanyak(): void
    {
        $this->tampil += 6;
    }

    public function render()
    {
        return view('livewire.buku-tamu');
    }
}
