{{-- Tombol host + daftar game: ganti game di room yang sama. --}}
@php
    $BARU = \App\Models\GameRoom::BARU;
    $urut = collect(\App\Models\GameRoom::JENIS)->except($room->jenis)->sortBy(fn ($g, $kode) => ($i = array_search($kode, $BARU, true)) === false ? 99 : $i);
    [$gameTim, $sisanya] = $urut->partition(fn ($g, $kode) => in_array($kode, \App\Models\GameRoom::TIM, true));
    [$gameBareng, $gameSendiri] = $sisanya->partition(fn ($g, $kode) => in_array($kode, \App\Models\GameRoom::BARENG, true));
    $orang = $aktif->count();
@endphp
<div x-data="{ buka: false }" class="inline-block" @keydown.escape.window="buka = false">
    <button type="button" @click="buka = true"
            @class(['rounded-2xl bg-mustard-400 hover:bg-mustard-300 font-extrabold border-2 border-charcoal-900', 'px-6 py-3 text-base font-display' => $besar ?? false, 'px-3 py-1.5 text-xs' => ! ($besar ?? false)])>🎮 Ganti game</button>
    <template x-teleport="body">
        <div x-show="buka" x-cloak x-transition.opacity class="fixed inset-0 z-[90] bg-charcoal-900/60 grid place-items-center p-3" @click.self="buka = false" role="dialog" aria-modal="true" aria-label="Ganti game">
            <div class="w-full max-w-3xl max-h-[88dvh] flex flex-col bg-cream-50 rounded-3xl border-2 border-charcoal-900 shadow-[6px_6px_0_#1E1E1E] text-left">
                <div class="flex items-center justify-between gap-3 px-5 pt-5 pb-3">
                    <div>
                        <h2 class="font-display text-2xl font-extrabold">Mau ganti main apa?</h2>
                        <p class="text-xs font-bold text-stone-500">Semua tetap di room ini, klasemen & chat-nya juga.</p>
                    </div>
                    <button type="button" @click="buka = false" class="w-10 h-10 shrink-0 rounded-xl bg-white border-2 border-charcoal-900 font-extrabold" aria-label="Tutup">✕</button>
                </div>
                <div class="overflow-y-auto px-5 pb-5 space-y-4">
                    @foreach ([['🫂 Kerja sama', $gameBareng], ['🤝 Main tim', $gameTim], ['🙋 Main sendiri-sendiri', $gameSendiri]] as [$judul, $daftar])
                        <section>
                            <h3 class="font-display font-extrabold mb-2">{{ $judul }}</h3>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                @foreach ($daftar as $kode => $g)
                                    <button type="button" wire:key="ganti-{{ $kode }}" @click="buka = false; $wire.gantiGame('{{ $kode }}')"
                                            class="flex items-center gap-2 rounded-xl bg-white hover:bg-mustard-300 border-2 border-charcoal-900 px-3 py-2 text-left">
                                        <span class="text-2xl" aria-hidden="true">{{ $g[1] }}</span>
                                        <span class="min-w-0">
                                            <span class="block text-sm font-extrabold leading-tight">{{ $g[0] }}</span>
                                            <span @class(['block text-[11px] font-bold', 'text-stone-500' => $orang >= $g[2], 'text-sunset-600' => $orang < $g[2]])>{{ $orang >= $g[2] ? (in_array($kode, $BARU, true) ? '✨ baru' : "min {$g[2]} orang") : "butuh {$g[2]} orang" }}</span>
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>
            </div>
        </div>
    </template>
</div>
