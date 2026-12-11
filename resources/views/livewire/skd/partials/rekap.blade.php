{{-- Rekap pribadi di akhir: nilai per subtes, kategori terlemah, soal yang belum tepat + pembahasannya --}}
@use('App\Support\Skd\Matematika')
@php $subtesInfo = \App\Models\SkdSoal::SUBTES; @endphp
<section class="mt-12">
    <div class="text-center mb-6">
        <span class="font-hand text-3xl text-sage-700 font-bold">rapor kamu, {{ $saya->nama }} ✏️</span>
        <h2 class="font-display text-3xl sm:text-4xl font-extrabold text-charcoal-900">{{ $rekap['total'] }} <span class="text-stone-400 text-2xl">/ {{ $rekap['maks'] }} poin</span></h2>
        @if ($sim = $rekap['simulasi'] ?? null)
            <div @class([
                'inline-block mt-3 px-5 py-2 rounded-2xl border-2 border-charcoal-900 font-display text-xl sm:text-2xl font-extrabold shadow-[4px_4px_0_#1E1E1E] -rotate-1',
                'bg-sage-600 text-white' => $sim['lulus'],
                'bg-sunset-500 text-white' => ! $sim['lulus'],
            ])>
                {{ $sim['lulus'] ? '🎉 LULUS PASSING GRADE' : '💪 BELUM LULUS PASSING GRADE' }}
            </div>
            <p class="text-xs font-bold text-stone-500 mt-2">Simulasi CAT · {{ $sim['dikerjakan'] }} dari {{ \App\Models\SkdRoom::JUMLAH_SIMULASI }} soal dikerjakan · lulus kalau TWK, TIU, dan TKP semuanya tembus PG</p>
        @endif
    </div>

    <div class="grid sm:grid-cols-3 gap-4 mb-8">
        @foreach ($rekap['perSubtes'] as $kode => $r)
            @php
                $rasio = $r['skor'] / max(1, $r['maks']);
                $pg = $r['info'][2];
                // TOEFL ITP 310–677; anggap skor Listening setara dengan Structure & Reading
                $estimasi = $pg === null ? (int) round(310 + 367 * $rasio) : (int) round($rasio * \App\Models\SkdSoal::SOAL_SKD[$kode] * 5);
                $aman = $estimasi >= ($pg ?? 500);
            @endphp
            <div style="--i: {{ $loop->index + 3 }}" class="tempel-masuk relative bg-white rounded-2xl p-4 border-2 border-charcoal-900 shadow-[4px_4px_0_#1E1E1E] {{ $loop->even ? 'rotate-1' : '-rotate-1' }}">
                <div class="font-display font-extrabold text-lg">{{ $r['info'][1] }} {{ $kode }}</div>
                <div class="text-3xl font-display font-extrabold">{{ $r['skor'] }}<span class="text-base text-stone-400">/{{ $r['maks'] }}</span></div>
                <div class="text-xs font-bold text-stone-500">{{ $r['benar'] }} dari {{ $r['jumlah'] }} jawaban terbaik</div>
                <div class="mt-2 text-xs font-bold {{ $aman ? 'text-sage-700' : 'text-sunset-600' }}">
                    @if (isset($rekap['simulasi']) && $rekap['simulasi'])
                        Passing grade {{ $pg }} {{ $r['skor'] >= $pg ? '✅ tembus' : '❌ kurang ' . ($pg - $r['skor']) }}
                    @elseif ($pg === null)
                        Perkiraan skor TOEFL ITP ≈ {{ $estimasi }} (target umum 500) {{ $aman ? '✅' : '— ayo dikit lagi!' }}
                    @else
                        Kalau ini SKD beneran ≈ {{ $estimasi }} (PG {{ $pg }}) {{ $aman ? '✅' : '— ayo dikit lagi!' }}
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    @if ($rekap['perKategori']->count() > 1)
        <div class="relative bg-cream-50 rounded-3xl p-5 sm:p-6 sticker-box !transform-none mb-8">
            <div class="washi-tape washi-tape-sage"></div>
            <h3 class="font-display text-xl font-extrabold mb-4">🎯 Kategori yang perlu digeber (dari yang paling lemah)</h3>
            <div class="space-y-2.5">
                @foreach ($rekap['perKategori'] as $nama => $k)
                    @php $persen = (int) round($k['benar'] / max(1, $k['jumlah']) * 100); @endphp
                    <div>
                        <div class="flex justify-between text-sm font-bold"><span>{{ $nama }}</span><span>{{ $k['benar'] }}/{{ $k['jumlah'] }}</span></div>
                        <div class="h-3 rounded-full bg-white border-2 border-charcoal-900 overflow-hidden">
                            <div class="h-full {{ $persen >= 70 ? 'bg-sage-600' : ($persen >= 40 ? 'bg-mustard-400' : 'bg-sunset-500') }}" style="width: {{ max(4, $persen) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if ($rekap['salah']->isNotEmpty())
        <h3 class="font-display text-2xl font-extrabold mb-1">🔁 Soal yang belum tepat ({{ $rekap['salah']->count() }})</h3>
        <p class="font-hand text-xl text-stone-500 mb-4">klik buat lihat lagi pembahasannya</p>
        <div class="space-y-3">
            @foreach ($rekap['salah'] as $j)
                @php $s = $j->soal; $opsi = $s->opsi(); $kunci = $s->jawabanTerbaik(); [$bacaanSoal, $teksSoal] = Matematika::pisahBacaan($s->pertanyaan); @endphp
                <details class="group bg-white rounded-2xl border-2 border-charcoal-900 shadow-[3px_3px_0_#1E1E1E] overflow-hidden">
                    <summary class="cursor-pointer list-none px-4 py-3 flex gap-3 items-start">
                        <span class="shrink-0 px-2 py-0.5 rounded-md bg-charcoal-900 text-white text-xs font-extrabold mt-0.5">#{{ $j->nomor + 1 }}</span>
                        <span class="flex-1 text-sm font-semibold line-clamp-2 group-open:line-clamp-none whitespace-pre-line">{{ Matematika::rapi($teksSoal) }}</span>
                        <span class="shrink-0 text-lg group-open:rotate-90 transition-transform">›</span>
                    </summary>
                    <div class="px-4 pb-4 space-y-2 text-sm">
                        @if ($bacaanSoal)
                            <details class="rounded-xl border border-charcoal-900/15 bg-cream-50">
                                <summary class="cursor-pointer px-3 py-1.5 text-xs font-extrabold text-stone-500">📖 Lihat bacaan</summary>
                                <div class="px-3 pb-3 max-h-72 overflow-y-auto whitespace-pre-line leading-relaxed">{{ Matematika::rapi($bacaanSoal) }}</div>
                            </details>
                        @endif
                        @if ($s->naskah)
                            <details class="rounded-xl border border-charcoal-900/15 bg-cream-50">
                                <summary class="cursor-pointer px-3 py-1.5 text-xs font-extrabold text-stone-500">🎧 Transcript</summary>
                                <div class="px-3 pb-3 max-h-72 overflow-y-auto space-y-1 leading-relaxed">
                                    @foreach (\App\Models\SkdSoal::barisNaskah($s->naskah) as [$siapa, $kalimat])
                                        <p><b class="text-stone-500">{{ ['M' => 'Man', 'W' => 'Woman', 'N' => 'Narrator'][$siapa] }}:</b> {{ $kalimat }}</p>
                                    @endforeach
                                </div>
                            </details>
                        @endif
                        <p><b class="text-sunset-600">Jawabanmu:</b> {{ $j->pilihan ? Matematika::rapi($opsi[$j->pilihan]) : '(nggak sempat jawab)' }} @if ($s->subtes === 'TKP')<span class="text-xs font-bold">({{ $j->skor }} poin)</span>@endif</p>
                        <p><b class="text-sage-700">{{ $s->subtes === 'TKP' ? 'Jawaban terbaik' : 'Kunci' }}:</b> {{ Matematika::rapi($opsi[$kunci]) }}</p>
                        @if ($s->pembahasan)<p class="bg-cream-100 rounded-xl p-3 border border-charcoal-900/10"><b>📝 Cara:</b> {{ Matematika::rapi($s->pembahasan) }}</p>@endif
                        @if ($s->trik)<p class="bg-mustard-300/60 rounded-xl p-3 font-hand text-lg leading-6"><b>💡 Trik:</b> {{ Matematika::rapi($s->trik) }}</p>@endif
                    </div>
                </details>
            @endforeach
        </div>
    @else
        <p class="text-center font-hand text-3xl text-sage-700">Semua jawaban terbaik! Kamu siap tempur 💪</p>
    @endif

    <div class="flex flex-wrap justify-center gap-3 mt-10">
        <a href="{{ route('skd') }}" class="px-6 py-3 rounded-2xl bg-sunset-500 hover:bg-sunset-600 text-white font-display font-extrabold sticker-box">🔁 Latihan Lagi</a>
        <a href="{{ route('home') }}" class="px-6 py-3 rounded-2xl bg-white font-display font-extrabold sticker-box">📒 Balik ke Scrapbook</a>
    </div>
</section>
