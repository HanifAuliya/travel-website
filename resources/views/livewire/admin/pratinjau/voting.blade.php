{{-- Pratinjau kartu voting --}}
@php
    $opsiVoting = $editId && $editId !== 'baru'
        ? \App\Models\PollOption::query()->where('poll_id', $editId)->orderBy('urutan')->withCount('votes')->get()
        : collect();
    $totalSuara = $opsiVoting->sum('votes_count');
@endphp
<div class="bg-cream-50 rounded-2xl p-5 sticker-box -rotate-1 relative">
    <span x-show="on('ditutup')" class="absolute -top-3 right-4 px-2.5 py-0.5 rounded-lg text-[11px] font-extrabold bg-charcoal-900 text-white rotate-3">🔒 DITUTUP</span>
    <span x-show="! on('ditutup') && ! v('trip_id')" class="absolute -top-3 right-4 px-2.5 py-0.5 rounded-lg text-[11px] font-extrabold bg-mustard-400 border-2 border-charcoal-900 rotate-3">UMUM</span>
    <h3 class="font-display text-xl font-extrabold text-charcoal-900 leading-tight" x-text="v('pertanyaan', 'Pertanyaannya apa?')"></h3>
    <p class="text-xs text-charcoal-800/75 mt-1" x-show="v('deskripsi')" x-text="v('deskripsi')"></p>
    <div class="space-y-2.5 mt-4">
        @forelse ($opsiVoting as $opsi)
            @php $persen = $totalSuara ? round($opsi->votes_count / $totalSuara * 100) : 0; @endphp
            <div class="relative rounded-xl border-2 border-charcoal-900 bg-white overflow-hidden px-3 py-2">
                <div class="absolute inset-y-0 left-0 bg-mustard-300/70" style="width: {{ $persen }}%"></div>
                <div class="relative flex justify-between gap-2 text-sm font-bold">
                    <span>{{ $opsi->label }}</span><span>{{ $opsi->votes_count }} suara</span>
                </div>
            </div>
        @empty
            <p class="text-xs text-stone-500 italic">Pilihan jawabannya ditambah dari menu <b>Pilihan Voting</b> setelah voting ini disimpan.</p>
        @endforelse
    </div>
</div>
