{{-- Malam Tahun Baru: dunia 3D di resources/js/components/pesta*.js (wire:ignore per main) --}}
@php
    $U = \App\Support\Game\Pesta::class;
    $data = $room->data ?? [];
    $selesai = $room->status === 'selesai';
    [$puncak, $tahunBaru] = $U::puncak();
    if (! $selesai) {
        $token = $U::token($room, $saya, $U::KHUSUS[explode(' ', mb_strtolower(trim($karakterList[$saya->karakter]['nama'] ?? $saya->nama)))[0]] ?? null);
        $info = $U::info($room->id);
        $config = [
            'saya' => $saya->id, 'token' => $token, 'url' => route('game.pesta.gerak'), 'puncak' => $info['puncak'] ?? $puncak, 'tahun' => $tahunBaru, 'sekarang' => round(microtime(true), 3), 'putar' => $info['putar'] ?? 0,
            'orang' => (object) ($info['orang'] ?? []), 'lilin' => array_keys($info['lilin'] ?? []), 'bebek' => (object) ($info['bebek'] ?? []), 'posisi' => $U::posisi($room->id, [$saya->id])[$saya->id] ?? null,
            'nama' => collect($karakterList)->pluck('nama')->map(fn ($n) => explode(' ', trim($n))[0])->filter()->unique()->take(10)->values()->all(),
            'harapan' => $U::daftarHarapan($saya), 'papan' => $data['papan'] ?? '',
        ];
    } else {
        $harapan = collect($U::daftarHarapan($saya))->where(3, $tahunBaru);
    }
    $bentuk = [['⚪', 'Bola'], ['🪐', 'Cincin'], ['❤️', 'Hati'], ['⭐', 'Bintang'], ['🌾', 'Hujan emas'], ['🌴', 'Palem']];
    $warna = ['#FFC861', '#FF5A5F', '#58A6FF', '#5CE6A0', '#B48CFF', '#FF8FC7', 'conic-gradient(#FF6B6B,#FFC861,#5CE6A0,#58C7FF,#B48CFF,#FF6B6B)'];
    $tombol = 'tombol-umpet rounded-2xl bg-[#FFF4E2] text-charcoal-900 font-extrabold';
@endphp

<div class="lg:grid lg:grid-cols-[minmax(0,1fr)_19rem] lg:gap-5 lg:items-start">
<div class="min-w-0">
<div class="panggung-umpet relative -mx-3 sm:-mx-5 lg:mx-0 rounded-3xl border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] overflow-hidden bg-[#171233]">
    @if ($selesai)
        <div class="absolute inset-0 overflow-y-auto text-white p-5 sm:p-8" x-data x-init="setTimeout(() => { const r = $el.getBoundingClientRect(); window.tembakKonfeti?.(r.left + r.width / 2, r.top + r.height / 3) }, 300)">
            <div class="text-center"><p class="text-5xl">🎆</p><h2 class="mt-2 font-display text-3xl sm:text-4xl font-extrabold">Selamat Tahun Baru {{ $tahunBaru }}, MANGGATAR!</h2><p class="mt-1 font-semibold text-white/80">{{ $harapan->isEmpty() ? 'Belum ada harapan di papan. Masih bisa balik lagi buat nulis.' : 'Harapan kalian tersimpan. Tahun depan kita baca lagi bareng-bareng.' }}</p></div>
            <div class="mt-6 grid sm:grid-cols-2 xl:grid-cols-3 gap-3 max-w-5xl mx-auto">@foreach ($harapan as $i => $h)<div class="rounded-xl p-4 text-charcoal-900" style="background: {{ ['#FFF3B8', '#FFD0DE', '#CDEBFF', '#D3F5D6', '#E6DAFF'][$loop->index % 5] }}"><p class="font-hand text-2xl leading-tight break-words">{{ $h[2] }}</p><p class="mt-2 text-xs font-extrabold">{{ $h[1] }}</p></div>@endforeach</div>
        </div>
    @else
        <div id="pesta-status" hidden data-papan="{{ $data['papan'] ?? '' }}"></div>
        <div wire:ignore wire:key="ps-dunia-{{ $data['mulai_at'] }}" class="absolute inset-0 select-none text-white" x-data="pesta(@js($config))" @atur-jam-pesta.window="bukaJam()">
            <div class="absolute inset-0"><canvas x-ref="kanvas" class="block w-full h-full touch-none" aria-label="Taman tepi danau 3D"></canvas></div>

            <div x-show="! foto" class="absolute inset-0 pointer-events-none [&>*:not(.pointer-events-none)]:pointer-events-auto">
                {{-- Hitung mundur --}}
                <div class="absolute top-2 left-2 sm:top-3 sm:left-3 pointer-events-none">
                    <div x-show="! h.tampil && ! dekatJam() && h.sisa < 1e8" class="rounded-2xl bg-[#171233]/75 px-3 py-1.5 sm:px-4 sm:py-2">
                        <template x-if="h.sisa > 0"><div><p class="text-[10px] sm:text-xs font-bold text-[#FFC9DE]" x-text="h.ulang ? 'Kembang api mulai dalam' : 'Menuju {{ $tahunBaru }}'"></p><p class="font-display font-extrabold text-2xl sm:text-3xl leading-none tabular-nums text-[#FFE2A0]"><span x-text="jamT()[0]"></span>:<span x-text="jamT()[1]"></span>:<span x-text="jamT()[2]"></span></p></div></template>
                        <template x-if="h.sisa <= 0"><p class="font-display font-extrabold text-lg text-[#FFE2A0]">Selamat Tahun Baru {{ $tahunBaru }} 🎉</p></template>
                        <p class="mt-1 text-[10px] sm:text-xs font-semibold text-white/80">Jam di sini <span x-text="h.jam"></span></p>
                        <p x-show="h.sisa > 0 && ! h.ulang" class="text-[10px] sm:text-xs font-semibold text-white/80">Kembang api <span x-text="h.puncak"></span> WITA</p>
                    </div>
                    @if ($host)<button type="button" x-show="! h.tampil && ! dekatJam() && h.sisa < 1e8" x-cloak @click="bukaJam()" class="{{ $tombol }} pointer-events-auto mt-1.5 px-3 h-9 text-xs">⏰ Atur jam</button>@endif
                </div>
                <div class="absolute top-2 right-2 sm:top-3 sm:right-3 flex gap-1.5">
                    <button type="button" @click="diam()" class="{{ $tombol }} w-9 h-9 grid place-items-center" :aria-label="bisu ? 'Nyalakan suara' : 'Matikan suara'" x-text="bisu ? '🔇' : '🔊'"></button>
                    <button type="button" @click="buka('musik')" class="{{ $tombol }} h-9 px-3 text-xs" :class="musik && '!bg-[#FFD27A]'">🎵<span class="hidden sm:inline"> Musik</span></button>
                    <button type="button" @click="buka('cara')" class="{{ $tombol }} h-9 px-3 text-xs">❓<span class="hidden sm:inline"> Cara main</span></button>
                </div>

                {{-- Yang ada di dekatmu --}}
                <div x-show="h.dekat && ! panel" x-cloak class="absolute inset-x-0 bottom-24 sm:bottom-[5.5rem] flex justify-center pointer-events-none"><button type="button" @pointerdown.prevent.stop="pakai()" class="{{ $tombol }} pointer-events-auto touch-none px-4 py-2.5 text-sm sm:text-base !bg-[#FFD27A]"><kbd x-show="! sentuh" class="mr-1.5 rounded-md bg-charcoal-900 text-white px-1.5 py-0.5 text-xs">E</kbd><span x-text="h.dekat"></span></button></div>

                {{-- Bilah bawah --}}
                <div x-show="! panel || panel === 'api'" class="absolute inset-x-0 bottom-3 flex justify-center gap-1.5 sm:gap-2 pointer-events-none">
                    <div class="flex gap-1.5 sm:gap-2 pointer-events-auto">
                        <div class="flex"><button type="button" @click="luncur()" class="{{ $tombol }} !rounded-r-none px-2.5 sm:px-3 h-12 text-xs sm:text-sm"><span class="text-lg">🎆</span><span class="hidden sm:inline"> Luncurin <kbd x-show="! sentuh" class="opacity-60">F</kbd></span></button><button type="button" @click="panel === 'api' ? tutup() : buka('api')" class="{{ $tombol }} !rounded-l-none -ml-0.5 px-2 h-12 text-xs" aria-label="Pilih bentuk dan warna kembang api" x-text="panel === 'api' ? '▼' : '▲'"></button></div>
                        <button type="button" @click="buka('lampion')" class="{{ $tombol }} px-2.5 sm:px-3 h-12 text-xs sm:text-sm"><span class="text-lg">🏮</span><span class="hidden sm:inline"> Lampion <kbd x-show="! sentuh" class="opacity-60">L</kbd></span></button>
                        <button type="button" @click="tetes()" class="{{ $tombol }} px-2.5 sm:px-3 h-12 text-xs sm:text-sm" :class="h.tetes && '!bg-[#FFD27A]'" aria-label="Kembang api tetes"><span class="text-lg">✨</span><span class="hidden md:inline"> Tetes <kbd x-show="! sentuh" class="opacity-60">G</kbd></span></button>
                        <div class="relative"><button type="button" @click="joget = ! joget" class="{{ $tombol }} px-2.5 sm:px-3 h-12 text-xs sm:text-sm" :class="h.joget && '!bg-[#FFD27A]'"><span class="text-lg">💃</span><span class="hidden md:inline"> Joget <kbd x-show="! sentuh" class="opacity-60">1-4</kbd></span></button><div x-show="joget" x-cloak class="absolute bottom-14 left-1/2 -translate-x-1/2 flex gap-1.5">@foreach (['Goyang', 'Lompat', 'Putar', 'Ombak'] as $i => $n)<button type="button" @click="jogetin({{ $i + 1 }})" class="{{ $tombol }} px-3 h-11 text-xs">{{ $n }}</button>@endforeach</div></div>
                        <button type="button" @click="modeFoto(true)" class="{{ $tombol }} px-2.5 sm:px-3 h-12 text-xs sm:text-sm"><span class="text-lg">📸</span><span class="hidden sm:inline"> Foto <kbd x-show="! sentuh" class="opacity-60">C</kbd></span></button>
                    </div>
                </div>
                <div x-show="panel === 'api'" x-cloak class="absolute bottom-[4.75rem] inset-x-0 flex justify-center pointer-events-none"><div class="pointer-events-auto rounded-2xl bg-[#FFF4E2] text-charcoal-900 border-2 border-charcoal-900 p-3">
                    <div class="flex gap-1.5">@foreach ($bentuk as $i => [$ik, $n])<button type="button" @click="bentuk = {{ $i }}" class="w-12 sm:w-16 rounded-xl border-2 py-1 text-center" :class="bentuk === {{ $i }} ? 'border-charcoal-900 bg-[#FFD27A]' : 'border-transparent'"><span class="block text-xl leading-none">{{ $ik }}</span><span class="text-[10px] font-bold leading-tight">{{ $n }}</span></button>@endforeach</div>
                    <div class="mt-2 flex justify-center gap-2">@foreach ($warna as $i => $w)<button type="button" @click="warna = {{ $i }}" class="w-8 h-8 rounded-full border-2 border-charcoal-900" :class="warna === {{ $i }} && 'ring-4 ring-[#B48CFF]'" style="background: {{ $w }}" aria-label="Warna {{ $i + 1 }}"></button>@endforeach</div>
                </div></div>
                <div x-show="! sentuh && ! terkunci && ! panel && ! muat" x-cloak class="absolute top-16 sm:top-4 inset-x-0 text-center pointer-events-none"><span class="rounded-xl bg-[#171233]/75 px-3 py-1.5 text-xs font-bold">Klik layar buat menengok pakai mouse, Esc buat lepas</span></div>

                {{-- HP --}}
                <div x-show="sentuh && ! panel" x-cloak x-ref="stik" @pointerdown.prevent="stikMulai($event)" @pointermove="stikGerak($event)" @pointerup="stikLepas()" @pointercancel="stikLepas()" class="absolute left-3 bottom-16 w-28 h-28 rounded-full bg-black/25 border-2 border-white/60 touch-none"><div class="absolute left-1/2 top-1/2 w-12 h-12 -ml-6 -mt-6 rounded-full bg-[#FFF4E2] border-2 border-charcoal-900 pointer-events-none" :style="`transform:translate(${stik.x * 34}px,${stik.y * 34}px)`"></div></div>
                <button x-show="sentuh && ! panel" x-cloak type="button" @pointerdown.prevent="loncat()" class="{{ $tombol }} touch-none absolute right-3 bottom-20 w-[4.5rem] h-[4.5rem] !rounded-full text-sm" x-text="h.k ? 'Turun' : 'Loncat'"></button>
            </div>

            {{-- 10 detik terakhir & ucapan --}}
            <div class="absolute inset-x-0 top-[16%] text-center pointer-events-none"><template x-for="n in dekatJam() ? [jamT()[2] * 1] : []" :key="n"><span class="hitung-rantai inline-block font-display font-extrabold text-8xl sm:text-9xl text-[#FFE2A0] [text-shadow:0_4px_24px_#171233]" x-text="n"></span></template></div>
            <div x-show="rayakan" x-cloak x-transition.opacity.duration.700ms class="absolute inset-x-3 bottom-[22%] text-center pointer-events-none"><p class="font-display font-extrabold text-3xl sm:text-5xl text-[#FFE2A0] [text-shadow:0_3px_18px_#171233]">Selamat Tahun Baru {{ $tahunBaru }}!</p><p class="mt-1 font-bold text-base sm:text-xl [text-shadow:0_2px_12px_#171233]">Terima kasih sudah bareng-bareng tahun ini, MANGGATAR 🤍</p></div>
            <div class="absolute top-[22%] sm:top-20 inset-x-3 text-center pointer-events-none"><template x-if="pesan"><div class="pesan-umpet inline-block rounded-2xl border-2 border-charcoal-900 px-4 py-2 font-display font-extrabold text-sm sm:text-base text-charcoal-900" :class="{ 'bg-[#B9F2C4]': nada === 'bagus', 'bg-[#FF9D92]': nada === 'jelek', 'bg-[#FFF4E2]': nada === 'info' }" x-text="pesan"></div></template></div>
            <div x-show="putus" x-cloak class="absolute top-1/2 inset-x-0 text-center pointer-events-none"><span class="rounded-xl bg-red-600 px-4 py-2 font-extrabold">Koneksi putus, nyambung lagi…</span></div>

            {{-- Foto --}}
            <div x-show="foto" x-cloak class="absolute inset-0 pointer-events-none"><div x-show="hitungFoto" class="absolute inset-x-0 top-[12%] text-center font-display font-extrabold text-8xl" x-text="hitungFoto"></div><div x-show="! hitungFoto" class="absolute bottom-4 inset-x-0 flex justify-center gap-2 pointer-events-auto"><button type="button" @click="jepret()" class="{{ $tombol }} px-6 h-14 text-lg !bg-[#FFD27A]">📸 Jepret</button><button type="button" @click="modeFoto(false)" class="{{ $tombol }} px-4 h-14 text-sm">Selesai</button></div><p x-show="! hitungFoto" class="absolute top-4 inset-x-0 text-center text-sm font-bold [text-shadow:0_1px_6px_#000]" x-text="sentuh ? 'Geser layar buat atur kamera' : 'Klik layar lalu gerakkan mouse buat atur kamera'"></p></div>
            <div x-show="blitz" x-cloak x-transition.opacity class="absolute inset-0 bg-white/60 pointer-events-none"></div>

            {{-- Piano 61 tuts, hurufnya sama kayak piano di Roblox --}}
            <div x-show="panel === 'piano'" x-cloak class="absolute inset-x-0 bottom-0 bg-[#171233]/90 p-2 sm:p-3">
                <div class="flex items-start justify-between gap-1.5"><div class="flex flex-wrap gap-1.5"><template x-for="l in daftarLagu" :key="l"><button type="button" @click="pilihLagu(l)" class="rounded-lg border-2 border-charcoal-900 px-2 sm:px-2.5 py-1 text-xs font-bold text-charcoal-900" :class="lagu === l ? 'bg-[#FFD27A]' : 'bg-[#FFF4E2]'" x-text="l"></button></template><button type="button" @click="tempelNot = ! tempelNot" class="rounded-lg border-2 border-charcoal-900 px-2 sm:px-2.5 py-1 text-xs font-bold text-charcoal-900" :class="lagu === 'Not sendiri' || tempelNot ? 'bg-[#FFD27A]' : 'bg-[#CDEBFF]'">📋 Tempel not</button></div><button type="button" @click="tutup()" class="shrink-0 rounded-lg bg-[#FF9CCB] border-2 border-charcoal-900 text-charcoal-900 px-3 py-1 text-xs font-extrabold">Selesai</button></div>
                <form x-show="tempelNot" @submit.prevent="pakaiNot()" class="mt-1.5 flex gap-1.5"><input type="text" x-model="notKu" maxlength="6000" aria-label="Not piano" placeholder="Tempel not piano Roblox, misalnya: t [8wt] o p" class="flex-1 min-w-0 rounded-lg border-2 border-charcoal-900 bg-white text-charcoal-900 px-2 py-1 text-sm font-semibold"><button type="submit" class="rounded-lg bg-[#FFD27A] border-2 border-charcoal-900 text-charcoal-900 px-3 text-xs font-extrabold">Pakai</button></form>
                <div class="my-1.5 h-7 flex items-center gap-1.5">
                    <button x-show="sentuh" type="button" @click="geserPiano(-1)" :disabled="oktaf <= 0" class="{{ $tombol }} shrink-0 w-11 h-7 text-xs disabled:opacity-40" aria-label="Geser ke nada rendah">◀</button>
                    <div class="flex-1 min-w-0 overflow-hidden flex items-center gap-1.5 font-mono text-sm sm:text-base font-bold whitespace-nowrap"><p x-show="! lagu" class="font-sans text-xs font-semibold text-white/80" x-text="sentuh ? 'Main bebas, atau pilih lagu dan ikuti tuts kuning' : 'Main bebas, atau pilih lagu dan ikuti hurufnya. Tuts hitam pakai Shift, yang di dalam [ ] dipencet bareng.'"></p><template x-for="x in lagu ? barisNot() : []" :key="x.i"><span :class="x.i === langkah ? 'rounded-md bg-[#FFC861] text-charcoal-900 px-1.5' : x.i < langkah ? 'text-white/35' : 'text-white'" x-text="x.t"></span></template></div>
                    <button x-show="sentuh" type="button" @click="geserPiano(1)" :disabled="oktaf >= 21" class="{{ $tombol }} shrink-0 w-11 h-7 text-xs disabled:opacity-40" aria-label="Geser ke nada tinggi">▶</button>
                </div>
                <div class="relative h-32 sm:h-40 overflow-hidden touch-none"><div class="absolute inset-y-0 left-0 transition-transform duration-200" :style="sentuh ? `width:240%;transform:translateX(${-oktaf / 36 * 100}%)` : 'width:100%'">
                    <template x-for="n in 61" :key="n"><button type="button" @pointerdown.prevent="$event.target.releasePointerCapture?.($event.pointerId); main(n - 1)" @pointerenter="$event.buttons && main(n - 1)" class="absolute top-0 touch-none rounded-b-md border border-charcoal-900 flex flex-col justify-end items-center pb-1 text-[11px] sm:text-xs font-extrabold" :class="hitam(n - 1) ? 'z-10 h-[60%] w-[1.75%] -translate-x-1/2 text-white' : 'h-full w-[2.7778%] text-charcoal-900'" :style="`left:${kiri(n - 1)}%;background:${nyala[n - 1] ?? (giliran(n - 1) ? '#FFC861' : hitam(n - 1) ? '#1E1A2B' : '#FFFDF8')};${giliran(n - 1) ? 'color:#1E1E1E' : ''}`" :aria-label="`Tuts ${huruf(n - 1)}`"><span class="pointer-events-none" x-text="huruf(n - 1)"></span></button></template>
                </div></div>
            </div>

            {{-- Papan harapan --}}
            <div x-show="panel === 'papan'" x-cloak x-transition.opacity class="absolute inset-0 z-20 bg-black/55 grid place-items-center p-2 sm:p-4" @click.self="tutup()"><div class="w-full max-w-4xl max-h-full flex flex-col rounded-3xl bg-[#C99A6B] border-2 border-charcoal-900 p-3 sm:p-5 text-charcoal-900">
                <div class="flex items-center justify-between"><h2 class="font-display text-xl sm:text-2xl font-extrabold">📝 Papan Harapan {{ $tahunBaru }}</h2><button type="button" @click="tutup()" class="{{ $tombol }} w-9 h-9" aria-label="Tutup">✕</button></div>
                <form @submit.prevent="tempel()" class="mt-2 flex gap-2"><input type="text" data-isian="papan" x-model="tulisan" maxlength="{{ \App\Models\Harapan::MAKS_HURUF }}" placeholder="Tahun depan aku pengen…" aria-label="Tulis harapanmu" class="flex-1 min-w-0 rounded-xl border-2 border-charcoal-900 bg-[#FFFDF8] px-3 py-2 text-base font-semibold"><button type="submit" :disabled="kirimTulis" class="{{ $tombol }} px-4 text-sm !bg-[#FFD27A] disabled:opacity-60">Tempel</button></form>
                <p x-show="pesanPapan" x-text="pesanPapan" class="mt-1.5 text-sm font-bold"></p>
                <div class="mt-3 flex-1 min-h-0 overflow-y-auto"><div class="grid grid-cols-2 md:grid-cols-3 gap-2.5 p-1"><template x-for="(x, i) in harapan" :key="x[0]"><div class="rounded-lg p-3" :style="`background:${['#FFF3B8', '#FFD0DE', '#CDEBFF', '#D3F5D6', '#E6DAFF'][x[0] % 5]};transform:rotate(${(x[0] % 3 - 1) * 0.8}deg)`"><p class="font-hand text-xl sm:text-2xl leading-tight break-words" x-text="x[2]"></p><div class="mt-1.5 flex justify-between items-center text-xs font-extrabold"><span x-text="x[3] === {{ $tahunBaru }} ? x[1] : `${x[1]} · ${x[3]}`"></span><button type="button" x-show="x[4]" @click="hapus(x[0])" class="underline" x-text="yakinHapus === x[0] ? 'Yakin hapus?' : 'Hapus'"></button></div></div></template></div><p x-show="! harapan.length" class="font-hand text-2xl text-center py-10">Masih kosong. Kamu duluan yuk!</p></div>
            </div></div>

            {{-- Musik latar --}}
            <div x-show="panel === 'musik'" x-cloak x-transition.opacity class="absolute inset-0 z-20 bg-black/45 grid place-items-center p-3" @click.self="tutup()"><div class="w-full max-w-2xl max-h-full overflow-y-auto rounded-3xl bg-[#FFF4E2] text-charcoal-900 border-2 border-charcoal-900 p-3 sm:p-4">
                <div class="flex items-center justify-between"><h2 class="font-display text-xl font-extrabold">🎵 Pilih musik</h2><button type="button" @click="tutup()" class="{{ $tombol }} w-9 h-9" aria-label="Tutup">✕</button></div>
                <div class="mt-2 grid grid-cols-2 sm:grid-cols-3 gap-2"><template x-for="[id, nama, rasa] in daftarMusik" :key="id"><button type="button" @click="pilihMusik(id)" class="rounded-2xl border-2 border-charcoal-900 px-3 py-1.5 text-left" :class="musik === id ? 'bg-[#FFD27A]' : 'bg-white'" :aria-pressed="musik === id"><span class="block font-display font-extrabold text-sm leading-tight" x-text="(musik === id ? '⏸ ' : '▶ ') + nama"></span><span class="block text-xs font-semibold opacity-70 leading-tight mt-0.5" x-text="rasa"></span></button></template></div>
                <div class="mt-2 flex items-center gap-3 min-h-10"><label class="flex-1 flex items-center gap-2 text-sm font-bold">Volume <input type="range" min="5" max="100" step="5" x-model.number="volMusik" @input="aturVol()" class="flex-1 min-w-0 accent-[#7A4FC4]"></label><button type="button" x-show="musik" @click="pilihMusik(musik)" class="{{ $tombol }} px-3 h-10 text-sm">Matikan</button></div>
                <p class="mt-1 text-xs font-semibold opacity-70">Cuma terdengar di layarmu. Kalau milih lagu yang sama, bagian yang terdengar juga sama.</p>
            </div></div>

            {{-- Host: jam kembang api --}}
            <div x-show="panel === 'jam'" x-cloak x-transition.opacity class="absolute inset-0 z-20 bg-black/45 grid place-items-center p-3" @click.self="tutup()"><div class="w-full max-w-md rounded-3xl bg-[#FFF4E2] text-charcoal-900 border-2 border-charcoal-900 p-4 sm:p-5 text-center">
                <h2 class="font-display text-xl font-extrabold">⏰ Kembang apinya jam berapa?</h2><p class="text-sm font-semibold">Pakai jam WITA. Hitungan di semua layar ikut berubah.</p>
                <div class="mt-3 flex justify-center items-center gap-2">
                    <button type="button" @click="geserJam(-60)" class="{{ $tombol }} w-11 h-11 text-xl" aria-label="Kurangi satu jam">−</button><span class="font-display font-extrabold text-4xl tabular-nums w-14" x-text="aturT()[0]"></span><button type="button" @click="geserJam(60)" class="{{ $tombol }} w-11 h-11 text-xl" aria-label="Tambah satu jam">+</button>
                    <span class="font-display font-extrabold text-4xl">.</span>
                    <button type="button" @click="geserJam(-5)" class="{{ $tombol }} w-11 h-11 text-xl" aria-label="Kurangi lima menit">−</button><span class="font-display font-extrabold text-4xl tabular-nums w-14" x-text="aturT()[1]"></span><button type="button" @click="geserJam(5)" class="{{ $tombol }} w-11 h-11 text-xl" aria-label="Tambah lima menit">+</button>
                </div>
                <div class="mt-3 flex justify-center gap-2">@foreach ([1320 => '22.00', 1380 => '23.00', 0 => '00.00'] as $m => $t)<button type="button" @click="aturM = {{ $m }}; pesanJam = ''" class="{{ $tombol }} px-4 h-10 text-sm" :class="aturM === {{ $m }} && '!bg-[#FFD27A]'">{{ $t }}</button>@endforeach</div>
                <p x-show="pesanJam" x-text="pesanJam" class="mt-2 text-sm font-bold text-[#B3261E]"></p>
                <div class="mt-3 flex gap-2"><button type="button" @click="simpanJam()" :disabled="kirimJam" class="{{ $tombol }} flex-1 py-2.5 !bg-[#FFB765] disabled:opacity-60">Simpan</button><button type="button" @click="tutup()" class="{{ $tombol }} px-4 py-2.5">Batal</button></div>
            </div></div>

            {{-- Lampion --}}
            <div x-show="panel === 'lampion'" x-cloak x-transition.opacity class="absolute inset-0 z-20 bg-black/45 grid place-items-center p-3" @click.self="tutup()"><form @submit.prevent="lepasLampion()" class="w-full max-w-md rounded-3xl bg-[#FFF4E2] text-charcoal-900 border-2 border-charcoal-900 p-5 text-center"><p class="text-4xl">🏮</p><h2 class="font-display text-xl font-extrabold">Lepas lampion</h2><p class="text-sm font-semibold">Tulis satu kalimat, nanti ikut terbang bareng lampionnya. Boleh kosong.</p><input type="text" data-isian="lampion" x-model="isiLampion" maxlength="60" aria-label="Tulisan di lampion" placeholder="Semoga…" class="mt-3 w-full rounded-xl border-2 border-charcoal-900 bg-white px-3 py-2 text-base font-semibold"><div class="mt-3 flex gap-2"><button type="submit" class="{{ $tombol }} flex-1 py-2.5 !bg-[#FFB765]">Terbangkan</button><button type="button" @click="tutup()" class="{{ $tombol }} px-4 text-sm">Batal</button></div></form></div>

            <div x-show="muat" class="absolute inset-0 grid place-items-center text-center bg-[#171233]"><div><div class="text-7xl juara-umpet">🎆</div><p class="mt-2 font-display font-extrabold text-xl">Nyalain lampu tamannya…</p></div></div>
            <div x-show="gagal" x-cloak class="absolute inset-0 grid place-items-center text-center p-6 bg-cream-50 text-charcoal-900"><p class="font-bold">Browser ini nggak bisa nampilin 3D. Coba buka di Chrome / Safari terbaru, atau nyalain akselerasi hardware.</p></div>

            <div x-show="panel === 'cara'" x-cloak x-transition.opacity class="absolute inset-0 z-20 bg-black/60 overflow-y-auto" @click.self="tutup()"><div class="min-h-full grid place-items-center p-3" @click.self="tutup()"><div class="w-full max-w-3xl rounded-3xl bg-cream-50 text-charcoal-900 border-2 border-charcoal-900 p-4 sm:px-6">
                <h2 class="font-display text-2xl font-extrabold text-center">Cara main Malam Tahun Baru</h2>
                <ul class="mt-3 grid sm:grid-cols-2 gap-x-6 gap-y-2.5 text-sm font-semibold">@foreach (\App\Support\Game\Cara::pesta() as [$ikon, $teks])<li class="flex gap-2.5 items-start"><span class="text-xl leading-none">{{ $ikon }}</span><span>{{ $teks }}</span></li>@endforeach</ul>
                <div x-show="! sentuh" class="mt-4 grid grid-cols-2 sm:grid-cols-3 gap-1.5 text-xs font-bold">@foreach (\App\Support\Game\Cara::tombolPesta() as [$t, $g])<div class="flex items-center gap-1.5"><kbd class="shrink-0 rounded-md border-2 border-charcoal-900 bg-white px-1.5 py-0.5 font-extrabold">{{ $t }}</kbd><span>{{ $g }}</span></div>@endforeach</div>
                <p x-show="sentuh" class="mt-3 text-sm font-semibold">{{ \App\Support\Game\Cara::HP['pesta'] }}</p>
                <button type="button" @click="tutup()" class="mt-4 w-full py-3 rounded-2xl bg-[#7A4FC4] text-white font-display font-extrabold text-lg border-2 border-charcoal-900 shadow-[0_5px_0_#1E1E1E] active:translate-y-1 active:shadow-[0_1px_0_#1E1E1E]">Masuk ke taman</button>
            </div></div></div>
        </div>
    @endif
</div>

@if ($host && ! $selesai)
    <div class="flex flex-wrap justify-center gap-2 mt-3" x-data="{ yakin: false }" wire:key="ps-host">
        <button type="button" x-show="! yakin" wire:click="aksi('putar')" class="px-4 py-1.5 rounded-xl bg-[#FFD27A] border-2 border-charcoal-900 text-xs font-extrabold">🎆 Putar pesta kembang api sekarang</button>
        <button type="button" x-show="! yakin" @click="$dispatch('atur-jam-pesta')" class="px-4 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-xs font-extrabold">⏰ Atur jam kembang api</button>
        <button type="button" x-show="! yakin" @click="yakin = true" class="px-4 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 text-xs font-extrabold">Tutup taman</button>
        <span x-show="yakin" x-cloak class="inline-flex items-center gap-2 text-xs font-bold">Semua orang ikut keluar dari taman. <button type="button" wire:click="lanjut" class="px-4 py-1.5 rounded-xl bg-[#C2416B] text-white border-2 border-charcoal-900 font-extrabold">Ya, tutup</button><button type="button" @click="yakin = false" class="px-4 py-1.5 rounded-xl bg-white border-2 border-charcoal-900 font-extrabold">Batal</button></span>
    </div>
@endif
</div>
<aside class="hidden lg:block lg:sticky lg:top-28 lg:h-[calc(100vh-11rem)]">
    <livewire:game.obrolan :room-id="$room->id" :panel="true" :key="'obrolan-panel-' . $room->id . '-' . $saya->id" />
</aside>
</div>
