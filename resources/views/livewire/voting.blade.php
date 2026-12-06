@php $miring = ['-rotate-1', 'rotate-1']; @endphp
<section id="voting" class="py-16 sm:py-24 px-4 sm:px-8 border-b-2 border-charcoal-900 scroll-mt-24" wire:poll.20s.visible>
    <div class="max-w-6xl mx-auto">
        <div class="text-center mb-8 reveal">
            <span class="inline-block px-3.5 py-1 rounded-full bg-sage-600 text-white font-display font-extrabold text-xs border-2 border-charcoal-900 mb-3 -rotate-1">
                🗳️ VOTING GENG • SUARA TERBANYAK MENANG
            </span>
            <h2 class="font-display text-3xl sm:text-5xl font-extrabold text-charcoal-900">
                Musyawarah <span class="text-sunset-500">Biar Nggak Debat</span>
            </h2>
            <p class="text-charcoal-800/80 text-sm sm:text-base mt-2 max-w-xl mx-auto">
                Pilih nama kamu dulu, terus klik pilihan. Suara bisa diganti selama voting belum ditutup.
            </p>
        </div>

        {{-- Kamu siapa? --}}
        <div class="bg-white rounded-2xl p-4 sm:p-5 sticker-box mb-8 reveal">
            <div class="text-[11px] font-extrabold tracking-widest text-stone-500 mb-3 text-center">
                {{ $saya ? 'NGEVOTE SEBAGAI ' . strtoupper($saya->name) : 'KAMU SIAPA?' }}
            </div>
            <div class="flex flex-wrap justify-center gap-2.5">
                @foreach ($this->anggota as $m)
                    <button type="button" wire:click="pilihAnggota({{ $m->id }})" wire:key="voter-{{ $m->id }}"
                            @class([
                                'flex items-center gap-2 pl-1 pr-3 py-1 rounded-full border-2 border-charcoal-900 text-sm font-bold transition-all',
                                'bg-charcoal-900 text-white -rotate-2 scale-105' => $memberId === $m->id,
                                'bg-cream-50 hover:bg-mustard-300' => $memberId !== $m->id,
                            ])>
                        <img src="{{ $m->avatarUrl() }}" alt="" class="w-7 h-7 rounded-full object-cover border border-charcoal-900" loading="lazy">
                        {{ $m->name }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @forelse ($polls as $p => $poll)
                @php
                    $total = $poll->votes->count();
                    $pilihanSaya = $poll->votes->firstWhere('member_id', $memberId)?->poll_option_id;
                    $maks = $poll->options->max('votes_count');
                @endphp
                <div wire:key="poll-{{ $poll->id }}" class="bg-cream-50 rounded-2xl p-5 sticker-box {{ $miring[$p % 2] }} relative">
                    @if ($poll->ditutup)
                        <span class="absolute -top-3 right-4 px-2.5 py-0.5 rounded-lg text-[11px] font-extrabold bg-charcoal-900 text-white rotate-3">🔒 DITUTUP</span>
                    @elseif (! $poll->trip_id)
                        <span class="absolute -top-3 right-4 px-2.5 py-0.5 rounded-lg text-[11px] font-extrabold bg-mustard-400 border-2 border-charcoal-900 rotate-3">UMUM</span>
                    @endif
                    <h3 class="font-display text-xl font-extrabold text-charcoal-900 leading-tight">{{ $poll->pertanyaan }}</h3>
                    @if ($poll->deskripsi)
                        <p class="text-xs text-charcoal-800/75 mt-1">{{ $poll->deskripsi }}</p>
                    @endif

                    <div class="space-y-2.5 mt-4">
                        @foreach ($poll->options as $opsi)
                            @php
                                $persen = $total ? $opsi->votes_count / $total * 100 : 0;
                                $pemilih = $poll->votes->where('poll_option_id', $opsi->id);
                                $dipilih = $pilihanSaya === $opsi->id;
                                $unggul = $total && $opsi->votes_count === $maks;
                            @endphp
                            <button type="button" wire:key="opsi-{{ $opsi->id }}"
                                    @if (! $poll->ditutup) wire:click="vote({{ $poll->id }}, {{ $opsi->id }})" @else disabled @endif
                                    @class([
                                        'relative w-full text-left rounded-xl border-2 overflow-hidden transition-all',
                                        'border-charcoal-900 ring-2 ring-sunset-500' => $dipilih,
                                        'border-charcoal-900/25 hover:border-charcoal-900' => ! $dipilih && ! $poll->ditutup,
                                        'border-charcoal-900/25 cursor-default' => ! $dipilih && $poll->ditutup,
                                    ])>
                                <span class="absolute inset-y-0 left-0 {{ $unggul ? 'bg-mustard-300' : 'bg-cream-200' }} transition-all duration-700" style="width: {{ number_format($persen, 1, '.', '') }}%"></span>
                                <span class="relative flex items-center justify-between gap-3 px-3.5 py-2.5">
                                    <span class="min-w-0">
                                        <span class="block font-bold text-sm text-charcoal-900">
                                            {{ $opsi->label }} @if ($dipilih)<span class="text-sunset-600">✓</span>@endif
                                        </span>
                                        @if ($opsi->keterangan)
                                            <span class="block text-[11px] text-stone-500">{{ $opsi->keterangan }}</span>
                                        @endif
                                    </span>
                                    <span class="flex items-center gap-2 shrink-0">
                                        <span class="flex -space-x-2">
                                            @foreach ($pemilih->take(4) as $v)
                                                <img src="{{ $v->member?->avatarUrl() }}" alt="{{ $v->member?->name }}" title="{{ $v->member?->name }}" class="w-6 h-6 rounded-full object-cover border-2 border-white" loading="lazy">
                                            @endforeach
                                            @if ($pemilih->count() > 4)
                                                <span class="w-6 h-6 rounded-full bg-charcoal-900 text-white text-[10px] font-bold flex items-center justify-center border-2 border-white">+{{ $pemilih->count() - 4 }}</span>
                                            @endif
                                        </span>
                                        <span class="font-display font-extrabold text-sm w-10 text-right">{{ round($persen) }}%</span>
                                    </span>
                                </span>
                            </button>
                        @endforeach
                    </div>
                    <div class="text-[11px] font-bold text-stone-500 mt-3">{{ $total }}/{{ $this->anggota->count() }} anggota sudah milih</div>
                </div>
            @empty
                <p class="md:col-span-2 text-center font-hand text-2xl text-stone-500">Belum ada voting. Admin bisa bikin di halaman admin.</p>
            @endforelse
        </div>
    </div>
</section>
