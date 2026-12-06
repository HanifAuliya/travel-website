{{-- ==================== MALAM PENGHARGAAN GENG ==================== --}}
@php
    $rot = ['-rotate-1', 'rotate-1', 'rotate-2', '-rotate-2'];
    $warnaBelakang = ['bg-mustard-300', 'bg-white', 'bg-sunset-400', 'bg-sage-500'];
@endphp
<section id="award" class="panggung py-16 sm:py-24 px-4 sm:px-8 border-b-2 border-charcoal-900 text-charcoal-900 overflow-hidden"
         x-data="awards({{ $awards->count() }})">
    <div class="max-w-6xl mx-auto">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-5 mb-12 reveal">
            <div>
                <span class="inline-block px-3.5 py-1 rounded-full bg-charcoal-900 text-white font-display font-extrabold text-xs border-2 border-charcoal-900 mb-3 rotate-1">
                    🏆 8 KEPALA AWARDS • EDISI PERDANA
                </span>
                <h2 class="font-display text-3xl sm:text-5xl font-extrabold text-charcoal-900">
                    Malam Penghargaan <span class="text-sunset-500">Geng</span>
                </h2>
                <p class="text-charcoal-800/80 text-sm sm:text-base mt-2 max-w-xl">
                    Dinilai secara sangat tidak objektif oleh dewan juri (kita sendiri). Klik amplopnya buat buka pemenangnya!
                </p>
            </div>
            <div class="flex items-center gap-2.5 self-start md:self-auto">
                <span class="font-hand text-2xl text-sage-700 font-bold -rotate-2 hidden sm:inline">and the winner is...</span>
                <button type="button" @click="toggleAll" class="px-4 py-2.5 rounded-xl bg-sunset-500 hover:bg-sunset-600 text-white text-sm font-display font-extrabold border-2 border-charcoal-900 shadow-[3px_3px_0_#1E1E1E] flex items-center gap-2">
                    <i data-lucide="mail-open" class="w-4 h-4"></i><span x-text="allOpen ? 'Tutup Lagi' : 'Buka Semua'">Buka Semua</span>
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 sm:gap-7">
            @foreach ($awards as $i => $award)
                @php($orang = $award->member)
                @php($gelap = $warnaBelakang[$i % 4] === 'bg-sage-500')
                <div class="amplop {{ $rot[$i % 4] }}" :class="{ 'terbuka': opened[{{ $i }}] }"
                     role="button" tabindex="0" aria-label="Buka amplop kategori {{ $award->kategori }}"
                     @click="toggle({{ $i }}, $event)" @keydown.enter.prevent="toggle({{ $i }}, $event)" @keydown.space.prevent="toggle({{ $i }}, $event)">
                    <div class="amplop-inner">
                        <div class="amplop-depan">
                            <div class="tutup"></div>
                            <div class="segel">{{ $award->ikon }}</div>
                            <div class="absolute left-0 right-0 bottom-0 p-5 text-center text-charcoal-900">
                                <div class="text-[10px] font-extrabold tracking-[.2em] text-stone-500">KATEGORI #{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</div>
                                <div class="font-display font-extrabold text-lg leading-tight mt-1">{{ $award->kategori }}</div>
                                <div class="font-hand text-xl text-sunset-600 font-bold mt-2">klik buat buka ✉️</div>
                            </div>
                        </div>
                        <div class="amplop-belakang {{ $warnaBelakang[$i % 4] }} {{ $gelap ? 'text-white' : 'text-charcoal-900' }} p-5 flex flex-col items-center text-center">
                            <div class="pita">{{ $award->ikon }}</div>
                            <div class="text-[10px] font-extrabold tracking-[.2em] opacity-70 self-start">PEMENANG</div>
                            <div class="w-24 h-24 rounded-full overflow-hidden border-2 border-charcoal-900 bg-white mt-3 shadow-[3px_3px_0_#1E1E1E] shrink-0">
                                <img src="{{ $orang->avatarUrl() }}" alt="{{ $orang->name }}" loading="lazy" class="w-full h-full object-cover">
                            </div>
                            <div class="font-display font-extrabold text-2xl mt-3 leading-none">{{ $orang->name }}</div>
                            <div class="mt-2 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-charcoal-900 text-white border border-charcoal-900">🏆 {{ $award->kategori }}</div>
                            <p class="font-hand text-xl leading-tight font-bold mt-3">"{{ $award->alasan }}"</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <p class="text-center font-hand text-2xl text-charcoal-800/75 mt-12 -rotate-1"
           x-text="allOpen ? '🎉 Semua pemenang sudah diumumkan! Selamat (dan maaf) buat semuanya~' : `${openCount} dari {{ $awards->count() }} amplop sudah dibuka`">0 dari {{ $awards->count() }} amplop sudah dibuka</p>
    </div>
</section>
