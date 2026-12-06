@php
    $huruf = ['A', 'B', 'C', 'D'];
    $pesan = fn ($skor, $total) => match (true) {
        $skor === $total => ['🏆', 'Kamu pasti anggota geng!'],
        $skor >= $total * 0.75 => ['😎', 'Kenal banget! Fix sering nongkrong bareng.'],
        $skor >= $total * 0.5 => ['🙂', 'Lumayan! Tapi masih perlu ikut trip berikutnya.'],
        default => ['🫣', 'Kamu siapa sih? Kenalan dulu di atas ya 😂'],
    };
    $menitDetik = fn ($d) => $d >= 60 ? intdiv($d, 60) . 'm ' . ($d % 60) . 'd' : $d . ' dtk';
@endphp
<section id="kuis" class="py-16 sm:py-24 px-4 sm:px-8 border-y-2 border-charcoal-900 bg-sunset-400/10 scroll-mt-24">
    <div class="max-w-6xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <div class="lg:col-span-7">
            <span class="inline-block px-3 py-1 rounded-lg bg-charcoal-900 text-white font-display font-extrabold text-xs border-2 border-charcoal-900 mb-2 -rotate-1">
                🧠 KUIS • SEBERAPA KENAL?
            </span>
            <h2 class="font-display text-3xl sm:text-5xl font-extrabold text-charcoal-900 mb-6">
                Seberapa Kenal Kamu <span class="text-sunset-500">Sama Squad?</span>
            </h2>

            <div class="bg-white rounded-3xl p-6 sm:p-8 sticker-box relative">
                <div class="washi-tape washi-tape-sage"></div>

                @if ($fase === 'mulai')
                    <div class="text-center py-6">
                        <div class="text-6xl mb-3">🤔</div>
                        <p class="text-charcoal-800 mb-6">{{ \App\Livewire\Kuis::JUMLAH_SOAL }} soal tentang kebiasaan, fun fact, julukan, dan award anggota. Cepat & tepat = juara papan skor!</p>
                        <button type="button" wire:click="mulai" class="px-7 py-3.5 rounded-2xl bg-sunset-500 hover:bg-sunset-600 text-white font-display font-bold sticker-box">Mulai Kuis →</button>
                    </div>

                @elseif ($fase === 'main')
                    @php $s = $soal[$nomor]; @endphp
                    <div wire:key="soal-{{ $nomor }}">
                        <div class="flex items-center justify-between text-xs font-extrabold text-stone-500 mb-3">
                            <span>SOAL {{ $nomor + 1 }}/{{ count($soal) }}</span>
                            <span>SKOR {{ $skor }}</span>
                        </div>
                        <div class="h-2 rounded-full bg-cream-200 overflow-hidden mb-5">
                            <div class="h-full bg-sage-600 transition-all" style="width: {{ ($nomor + ($dijawab !== null ? 1 : 0)) / count($soal) * 100 }}%"></div>
                        </div>
                        <h3 class="font-display font-extrabold text-xl text-charcoal-900">{{ $s['tanya'] }}</h3>
                        @if ($s['kutipan'])
                            <p class="font-hand text-3xl text-sunset-600 font-bold leading-tight mt-2">“{{ trim($s['kutipan'], " \"“”'") }}”</p>
                        @endif
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-5">
                            @foreach ($s['pilihan'] as $i => $nama)
                                <button type="button" wire:click="jawab({{ $i }})" @disabled($dijawab !== null)
                                        @class([
                                            'flex items-center gap-3 px-4 py-3 rounded-xl border-2 text-left font-bold transition-all',
                                            'border-charcoal-900/20 hover:border-charcoal-900 hover:bg-mustard-300/40' => $dijawab === null,
                                            'border-sage-600 bg-sage-600 text-white' => $dijawab !== null && $i === $kunciTerakhir,
                                            'border-sunset-500 bg-sunset-500/15 line-through' => $dijawab !== null && $i === $dijawab && $i !== $kunciTerakhir,
                                            'border-charcoal-900/10 opacity-50' => $dijawab !== null && $i !== $dijawab && $i !== $kunciTerakhir,
                                        ])>
                                    <span class="w-7 h-7 rounded-lg bg-charcoal-900 text-white text-xs flex items-center justify-center shrink-0">{{ $huruf[$i] }}</span>
                                    {{ $nama }}
                                </button>
                            @endforeach
                        </div>
                        @if ($dijawab !== null)
                            <div class="flex items-center justify-between gap-3 mt-5">
                                <p class="font-hand text-2xl font-bold {{ $dijawab === $kunciTerakhir ? 'text-sage-700' : 'text-sunset-600' }}">
                                    {{ $dijawab === $kunciTerakhir ? 'Betul! 🎯' : 'Yah salah, yang bener ' . $s['pilihan'][$kunciTerakhir] . ' 😆' }}
                                </p>
                                <button type="button" wire:click="lanjut" class="px-5 py-2.5 rounded-xl bg-charcoal-900 text-white font-bold text-sm shrink-0">
                                    {{ $nomor + 1 < count($soal) ? 'Lanjut →' : 'Lihat Skor' }}
                                </button>
                            </div>
                        @endif
                    </div>

                @else
                    @php [$emoji, $kesan] = $pesan($skor, count($soal)); @endphp
                    <div class="text-center py-4">
                        <div class="text-6xl mb-2">{{ $emoji }}</div>
                        <div class="font-display font-extrabold text-5xl text-charcoal-900">{{ $skor }}/{{ count($soal) }}</div>
                        <p class="font-hand text-3xl text-sage-700 font-bold mt-1">{{ $kesan }}</p>
                        <p class="text-xs font-bold text-stone-500 mt-1">Waktu: {{ $menitDetik($durasi) }}</p>

                        @if (! $tersimpan)
                            <form wire:submit="simpanSkor" class="flex gap-2 max-w-sm mx-auto mt-6">
                                <input type="text" wire:model="nama" maxlength="30" placeholder="Nama kamu buat papan skor" class="w-full rounded-xl bg-white border-2 border-charcoal-900 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sunset-500" aria-label="Nama untuk papan skor">
                                <button type="submit" class="px-4 rounded-xl bg-sunset-500 text-white font-bold text-sm border-2 border-charcoal-900 shrink-0">Simpan</button>
                            </form>
                            @error('nama') <p class="text-xs font-bold text-sunset-600 mt-1.5">{{ $message }}</p> @enderror
                        @endif
                        <button type="button" wire:click="ulang" class="mt-4 text-sm font-bold text-charcoal-800 underline decoration-wavy decoration-sunset-500">Main lagi (soal diacak ulang)</button>
                    </div>
                @endif
            </div>
        </div>

        {{-- Papan skor --}}
        <div class="lg:col-span-5 lg:pt-24">
            <div class="struk-kertas instan px-5 pt-5 pb-8">
                <div class="text-center text-xs font-bold tracking-[.3em] mb-3">🏆 PAPAN SKOR</div>
                @forelse ($papan as $i => $p)
                    <div wire:key="skor-{{ $p->id }}" class="struk-baris text-[13px] {{ $i < 3 ? 'font-bold' : '' }}">
                        <span class="nama">{{ ['🥇', '🥈', '🥉'][$i] ?? ($i + 1) . '.' }} {{ $p->nama }}</span>
                        <span class="whitespace-nowrap">{{ $p->skor }}/{{ $p->total }} • {{ $menitDetik($p->durasi_detik) }}</span>
                    </div>
                @empty
                    <p class="text-center text-[12px] opacity-70">Belum ada yang main. Jadilah yang pertama!</p>
                @endforelse
            </div>
        </div>
    </div>
</section>
