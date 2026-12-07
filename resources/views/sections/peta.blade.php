{{--
    ==================== PETA (dipakai di 2 halaman) ====================
    Landing page  : tempat yang sudah dikunjungi  (rencana = false)
    Next Trip     : tempat yang akan dikunjungi   (rencana = true)

    Variabel: $id, $stops, $rencana, $badge, $judul, $judulAksen, $deskripsi, $coretan, $kelasLatar,
              $statistik ([[nilai, label], [nilai, label]]),
              opsional: $judulDaftar, $tombol
--}}
@php
    $judulDaftar ??= $rencana ? 'Rencana Rute' : 'Perhentian';
    $tombol ??= 'Putar Rute';
    $stopsJson = $stops->map(fn ($s) => [
        'nama' => $s->nama, 'daerah' => $s->daerah, 'lat' => $s->lat, 'lng' => $s->lng,
        'tanggal' => $s->tanggal_label, 'catatan' => $s->catatan, 'foto' => $s->foto ? \App\Models\Member::resolveImage($s->foto, null, $s->nama) : null, 'titikAwal' => $s->titik_awal,
    ])->values();
@endphp
<section id="{{ $id }}" class="py-16 sm:py-24 px-4 sm:px-8 {{ $kelasLatar }} border-b-2 border-charcoal-900"
         x-data="petaJejak(@js($stopsJson), @js($rencana))">
    <div class="max-w-6xl mx-auto">
        <div class="flex flex-col md:flex-row md:items-end justify-between mb-10 gap-4 reveal">
            <div>
                <span class="inline-block px-3 py-1 rounded-lg {{ $rencana ? 'bg-charcoal-900' : 'bg-sage-600' }} text-white font-display font-extrabold text-xs border-2 border-charcoal-900 mb-2 -rotate-1">
                    {{ $badge }}
                </span>
                <h2 class="font-display text-3xl sm:text-5xl font-extrabold text-charcoal-900">
                    {{ $judul }} <span class="text-sunset-500">{{ $judulAksen }}</span>
                </h2>
                <p class="text-charcoal-800/80 text-sm sm:text-base mt-2 max-w-xl">{{ $deskripsi }}</p>
            </div>
            <div class="flex gap-3 self-start md:self-auto">
                @foreach ($statistik as $k => [$nilai, $label])
                    <div class="{{ $k ? 'bg-mustard-300/80 -rotate-1' : 'bg-white rotate-1' }} rounded-2xl px-4 py-2.5 border-2 border-charcoal-900 text-center">
                        <div class="font-display font-extrabold text-2xl {{ $k ? 'text-charcoal-900' : 'text-sunset-500' }}">{{ $nilai }}</div>
                        <div class="text-[11px] font-bold text-charcoal-800">{{ $label }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        @if ($stops->isEmpty())
            <div class="bg-white rounded-2xl p-8 sticker-box text-center font-hand text-2xl text-charcoal-900">
                Belum ada titik di peta. Tambahkan lewat seeder dulu ya!
            </div>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">
                <div class="lg:col-span-8 relative reveal">
                    <div class="bg-white p-3 rounded-2xl sticker-box relative">
                        <div class="washi-tape" style="left:18%"></div>
                        <div class="washi-tape washi-tape-sage" style="left:82%"></div>
                        <div class="peta-leaflet" x-ref="peta"></div>
                    </div>
                    <div class="absolute -bottom-4 left-4 z-[5] font-hand text-2xl text-charcoal-900 font-bold bg-mustard-300 px-3 py-0.5 rounded-lg border-2 border-charcoal-900 -rotate-2">
                        {{ $coretan }}
                    </div>
                </div>

                <div class="lg:col-span-4 reveal">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="font-display text-xl font-extrabold text-charcoal-900">{{ $judulDaftar }}</h3>
                        <button type="button" @click="putarRute" class="px-3 py-1.5 rounded-xl bg-sunset-500 hover:bg-sunset-600 text-white text-xs font-extrabold border-2 border-charcoal-900 flex items-center gap-1.5">
                            <i data-lucide="play" class="w-3.5 h-3.5" x-show="! jalan"></i>
                            <span x-text="jalan ? '■ Stop' : @js($tombol)">{{ $tombol }}</span>
                        </button>
                    </div>
                    <ol x-ref="list" class="space-y-3 lg:max-h-[470px] lg:overflow-y-auto lg:pr-2 pb-2">
                        @foreach ($stops->values() as $i => $stop)
                            <li>
                                <button type="button" @click="fokus({{ $i }})" data-stop="{{ $i }}" :class="{ 'aktif': aktif === {{ $i }} }"
                                        class="stop-card w-full text-left bg-white rounded-2xl p-3 sticker-box flex items-center gap-3 {{ $i % 2 ? 'rotate-1' : '-rotate-1' }}">
                                    <span class="shrink-0 w-9 h-9 rounded-xl {{ $stop->titik_awal ? 'bg-sage-600' : ($rencana ? 'bg-charcoal-900' : 'bg-sunset-500') }} text-white border-2 border-charcoal-900 flex items-center justify-center font-display font-extrabold">{{ $stop->titik_awal ? '★' : ($rencana ? $i : '✓') }}</span>
                                    <span class="min-w-0">
                                        <span class="block font-display font-extrabold text-charcoal-900 leading-tight">{{ $stop->nama }}</span>
                                        <span class="block text-[11px] font-bold text-stone-500">{{ $stop->daerah }} • {{ $stop->tanggal_label }}</span>
                                    </span>
                                </button>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        @endif
    </div>
</section>
