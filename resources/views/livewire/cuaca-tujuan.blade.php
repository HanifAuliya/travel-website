<section id="cuaca" class="py-16 sm:py-20 px-4 sm:px-8 border-b-2 border-charcoal-900 bg-sky-100/40 scroll-mt-24">
    <div class="max-w-6xl mx-auto">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
            <div>
                <span class="inline-block px-3 py-1 rounded-lg bg-sky-600 text-white font-display font-extrabold text-xs border-2 border-charcoal-900 mb-2 rotate-1">
                    ⛅ PRAKIRAAN CUACA • {{ strtoupper($trip->tujuan) }}
                </span>
                <h2 class="font-display text-3xl sm:text-5xl font-extrabold text-charcoal-900">
                    Bawa Payung <span class="text-sunset-500">atau Sunblock?</span>
                </h2>
            </div>
            <p class="text-[11px] font-bold text-stone-500">Data: Open-Meteo • diperbarui tiap 3 jam</p>
        </div>

        @switch($cuaca['status'])
            @case('ok')
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    @foreach ($cuaca['tempat'] as $i => $tempat)
                        <div class="bg-white rounded-2xl p-4 sticker-box {{ $i % 2 ? 'rotate-1' : '-rotate-1' }}">
                            <h3 class="font-display font-extrabold text-charcoal-900 mb-3">{{ $tempat['nama'] }}</h3>
                            <div class="flex gap-2 overflow-x-auto pb-1">
                                @foreach ($tempat['hari'] as $hari)
                                    <div class="shrink-0 w-[72px] text-center rounded-xl bg-cream-100 border-2 border-charcoal-900/15 py-2" title="{{ $hari['teks'] }}">
                                        <div class="text-[10px] font-extrabold text-stone-500">{{ $hari['tanggal']->locale('id')->translatedFormat('D j') }}</div>
                                        <div class="text-2xl leading-none my-1">{{ $hari['ikon'] }}</div>
                                        <div class="text-xs font-extrabold text-charcoal-900">{{ $hari['maks'] }}°<span class="text-stone-400 font-bold">/{{ $hari['min'] }}°</span></div>
                                        @if ($hari['hujan'] !== null)
                                            <div class="text-[10px] font-bold text-sky-700">💧 {{ $hari['hujan'] }}%</div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
                @break

            @case('nanti')
                <div class="bg-white rounded-2xl p-6 sm:p-8 sticker-box text-center">
                    <div class="text-5xl mb-2">🔭</div>
                    <p class="font-display font-extrabold text-xl text-charcoal-900">Masih kejauhan buat diramal</p>
                    <p class="text-sm text-charcoal-800/80 mt-1">
                        Prakiraan cuaca muncul otomatis mulai <b>{{ $cuaca['muncul']->locale('id')->translatedFormat('j F Y') }}</b>
                        (± 2 minggu sebelum berangkat) untuk:
                    </p>
                    <div class="flex flex-wrap justify-center gap-2 mt-4">
                        @foreach ($tujuan as $s)
                            <span class="px-3 py-1 rounded-full bg-cream-100 border-2 border-charcoal-900/20 text-xs font-bold">📍 {{ $s->nama }}</span>
                        @endforeach
                    </div>
                </div>
                @break

            @case('selesai')
                <p class="text-center font-hand text-2xl text-stone-500">Trip sudah lewat. Cuacanya? Pokoknya seru! 🌈</p>
                @break

            @case('kosong')
                <p class="text-center font-hand text-2xl text-stone-500">Tambahkan tujuan trip dulu supaya cuacanya bisa dicek.</p>
                @break

            @default
                <p class="text-center font-hand text-2xl text-stone-500">Cuaca lagi nggak bisa diambil. Coba lagi nanti ya ☁️</p>
        @endswitch
    </div>
</section>
