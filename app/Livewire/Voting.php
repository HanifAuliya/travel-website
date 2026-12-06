<?php

namespace App\Livewire;

use App\Models\Member;
use App\Models\Poll;
use App\Models\PollVote;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Voting & polling geng. Pilih nama dulu (diingat di sesi), lalu klik pilihan.
 * Satu anggota satu suara per voting, dan suaranya bisa diganti selama voting belum ditutup.
 */
class Voting extends Component
{
    private const SESI = 'voting.member';

    #[Locked]
    public ?int $tripId = null;

    public ?int $memberId = null;

    public function mount(?int $tripId = null): void
    {
        $this->tripId = $tripId;
        $this->memberId = session(self::SESI);
    }

    #[Computed]
    public function anggota()
    {
        return Member::query()->orderBy('urutan')->get();
    }

    public function pilihAnggota(int $id): void
    {
        if (! $this->anggota->contains('id', $id)) {
            return;
        }
        $this->memberId = $id;
        session()->put(self::SESI, $id);
    }

    public function vote(int $pollId, int $optionId): void
    {
        if (! $this->memberId || ! $this->anggota->contains('id', $this->memberId)) {
            $this->dispatch('toast', pesan: 'Pilih nama kamu dulu ya 👆');
            return;
        }

        $kunci = 'voting:' . request()->ip();
        if (RateLimiter::tooManyAttempts($kunci, 30)) {
            $this->dispatch('toast', pesan: 'Santai dulu, kebanyakan klik 😅');
            return;
        }
        RateLimiter::hit($kunci, 60);

        $poll = $this->query()->whereKey($pollId)->firstOrFail();
        abort_if($poll->ditutup, 403);
        $option = $poll->options()->findOrFail($optionId);

        PollVote::query()->updateOrCreate(
            ['poll_id' => $poll->id, 'member_id' => $this->memberId],
            ['poll_option_id' => $option->id],
        );
        $this->dispatch('toast', pesan: '🗳️ Suara kamu: ' . $option->label);
    }

    /** Voting untuk trip ini + voting umum (tanpa trip). */
    private function query()
    {
        return Poll::query()->where(fn ($q) => $q->whereNull('trip_id')->when($this->tripId, fn ($q) => $q->orWhere('trip_id', $this->tripId)));
    }

    public function render()
    {
        $polls = $this->query()
            ->with(['options' => fn ($q) => $q->withCount('votes'), 'votes.member'])
            ->orderByRaw('trip_id is null')->orderBy('urutan')->orderBy('id')
            ->get();

        return view('livewire.voting', [
            'polls' => $polls,
            'saya' => $this->anggota->firstWhere('id', $this->memberId),
        ]);
    }
}
