@php
    $rp = fn ($n) => \App\Livewire\TrackerKas::rp($n);
    $input = 'w-full rounded-xl bg-white border-2 border-charcoal-900 px-3 py-2 text-sm text-charcoal-900 focus:outline-none focus:ring-2 focus:ring-sunset-500';
    $miring = ['-rotate-1', 'rotate-1', 'rotate-1', '-rotate-1'];
@endphp
<section id="kas" class="py-16 sm:py-24 px-4 sm:px-8 border-b-2 border-charcoal-900 bg-mustard-300/25 scroll-mt-24" wire:poll.30s.visible>
    <div class="max-w-6xl mx-auto">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8 reveal">
            <div>
                <span class="inline-block px-3 py-1 rounded-lg bg-sunset-500 text-white font-display font-extrabold text-xs border-2 border-charcoal-900 mb-2 rotate-1">
                    💸 TRACKER KAS • DIPANTAU BENDAHARA
                </span>
                <h2 class="font-display text-3xl sm:text-5xl font-extrabold text-charcoal-900">
                    Siapa Udah <span class="text-sunset-500">Setor?</span>
                </h2>
                <p class="text-charcoal-800/80 text-sm sm:text-base mt-2 max-w-xl">
                    @if ($target)
                        Target patungan {{ $rp($target) }} per orang, dari struk estimasi di atas. Transparan biar nggak ada drama di grup.
                    @else
                        Catatan setoran kas tiap anggota. Transparan biar nggak ada drama di grup.
                    @endif
                </p>
            </div>
            @if ($target)
                <div class="flex gap-3 self-start md:self-auto">
                    <div class="bg-white rounded-2xl px-4 py-2.5 border-2 border-charcoal-900 text-center -rotate-1">
                        <div class="font-display font-extrabold text-2xl text-sage-600">{{ $lunas }}/{{ $anggota->count() }}</div>
                        <div class="text-[11px] font-bold text-charcoal-800">anggota lunas</div>
                    </div>
                </div>
            @endif
        </div>

        {{-- Progres kas keseluruhan --}}
        <div class="bg-white rounded-2xl p-5 sm:p-6 sticker-box mb-8 reveal">
            <div class="flex flex-wrap items-end justify-between gap-2 mb-3">
                <div>
                    <div class="text-[11px] font-extrabold tracking-widest text-stone-500">KAS TERKUMPUL</div>
                    <div class="font-display font-extrabold text-3xl sm:text-4xl text-charcoal-900">{{ $rp($terkumpul) }}</div>
                </div>
                @if ($totalEstimasi)
                    <div class="text-right">
                        <div class="text-[11px] font-extrabold tracking-widest text-stone-500">DARI ESTIMASI</div>
                        <div class="font-display font-extrabold text-xl text-stone-500">{{ $rp($totalEstimasi) }}</div>
                    </div>
                @endif
            </div>
            @if ($persenTotal !== null)
                <div class="h-6 rounded-full bg-cream-100 border-2 border-charcoal-900 overflow-hidden relative">
                    <div class="h-full bg-sunset-500 transition-all duration-700" style="width: {{ number_format($persenTotal, 1, '.', '') }}%; background-image: repeating-linear-gradient(45deg, rgba(255,255,255,.2) 0 8px, transparent 8px 16px)"></div>
                    <span class="absolute inset-0 flex items-center justify-center text-xs font-extrabold text-charcoal-900">{{ floor($persenTotal) }}%</span>
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">
            {{-- Kartu per anggota --}}
            <div class="lg:col-span-8 grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach ($anggota as $i => $a)
                    <div wire:key="kas-{{ $a->id }}" class="bg-white rounded-2xl p-4 sticker-box {{ $miring[$i % 4] }} relative">
                        <span class="absolute -top-3 right-3 px-2.5 py-0.5 rounded-lg text-[11px] font-extrabold border-2 border-charcoal-900 {{ $a->status[1] }} {{ $i % 2 ? '-rotate-3' : 'rotate-3' }}">{{ $a->status[0] }}</span>
                        <div class="flex items-center gap-3 mb-3">
                            <img src="{{ $a->avatar }}" alt="{{ $a->nama }}" class="w-11 h-11 rounded-full object-cover border-2 border-charcoal-900" loading="lazy">
                            <div class="min-w-0">
                                <div class="font-display font-extrabold text-charcoal-900 leading-tight">{{ $a->nama }}</div>
                                <div class="text-xs font-bold text-stone-500">
                                    {{ $rp($a->setor) }}@if ($target) <span class="text-stone-400">/ {{ $rp($target) }}</span>@endif
                                </div>
                            </div>
                        </div>
                        @if ($a->persen !== null)
                            <div class="h-3 rounded-full bg-cream-100 border-2 border-charcoal-900 overflow-hidden">
                                <div class="h-full {{ $a->persen >= 100 ? 'bg-sage-600' : 'bg-mustard-400' }} transition-all duration-700" style="width: {{ number_format($a->persen, 1, '.', '') }}%"></div>
                            </div>
                            <div class="flex justify-between text-[11px] font-bold text-stone-500 mt-1.5">
                                <span>{{ floor($a->persen) }}%</span>
                                <span>{{ $a->kurang > 0 ? 'kurang ' . $rp($a->kurang) : 'aman sampai berangkat!' }}</span>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Riwayat + panel bendahara --}}
            <div class="lg:col-span-4 space-y-6">
                <div class="struk-kertas instan px-5 pt-5 pb-8">
                    <div class="text-center text-xs font-bold tracking-[.3em] mb-2">RIWAYAT SETORAN</div>
                    @forelse ($riwayat as $s)
                        <div wire:key="riwayat-{{ $s->id }}" class="py-1.5 border-b border-dashed border-charcoal-900/20 text-[12px]">
                            <div class="struk-baris !my-0">
                                <span class="font-bold">{{ $s->penyetor() }}</span>
                                <span>{{ $rp($s->jumlah) }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-2 opacity-70 text-[11px]">
                                <span>{{ $s->disetor_at->translatedFormat('j M Y') }}{{ $s->catatan ? ' • ' . $s->catatan : '' }}</span>
                                @if ($this->bendahara)
                                    <button type="button" wire:click="hapus({{ $s->id }})" wire:confirm="Hapus setoran {{ $s->penyetor() }} {{ $rp($s->jumlah) }}?"
                                            class="text-sunset-600 font-bold hover:underline shrink-0">hapus</button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-center text-[12px] opacity-70">Belum ada setoran. Siapa duluan nih?</p>
                    @endforelse
                </div>

                @if ($this->pinAktif)
                    <div class="bg-cream-50 rounded-2xl p-5 sticker-box">
                        @if ($this->bendahara)
                            <div class="flex items-center justify-between mb-3">
                                <h3 class="font-display font-extrabold text-lg">📒 Catat Setoran</h3>
                                <button type="button" wire:click="keluar" class="text-xs font-bold text-stone-500 hover:text-sunset-600">Keluar</button>
                            </div>
                            <form wire:submit="simpan" class="space-y-3">
                                <div>
                                    <select wire:model="memberId" class="{{ $input }} font-bold" aria-label="Anggota">
                                        <option value="">Pilih anggota…</option>
                                        @foreach ($anggota as $a)
                                            <option value="{{ $a->id }}">{{ $a->nama }}</option>
                                        @endforeach
                                    </select>
                                    @error('memberId') <p class="text-xs font-bold text-sunset-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <input type="number" wire:model="jumlah" min="1000" step="1000" inputmode="numeric" placeholder="Jumlah (Rp), mis. 500000" class="{{ $input }}" aria-label="Jumlah setoran">
                                    @error('jumlah') <p class="text-xs font-bold text-sunset-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <input type="text" wire:model="catatan" maxlength="120" placeholder="Catatan (opsional)" class="{{ $input }}" aria-label="Catatan">
                                    @error('catatan') <p class="text-xs font-bold text-sunset-600 mt-1">{{ $message }}</p> @enderror
                                </div>
                                <button type="submit" wire:loading.attr="disabled" class="w-full px-4 py-2.5 rounded-xl bg-sage-600 hover:bg-sage-700 text-white font-display font-bold border-2 border-charcoal-900 disabled:opacity-60">
                                    💸 Simpan Setoran
                                </button>
                            </form>
                        @else
                            <h3 class="font-display font-extrabold text-lg mb-1">🔒 Khusus Bendahara</h3>
                            <p class="text-xs text-charcoal-800/80 mb-3">Masukkan PIN untuk mencatat setoran baru.</p>
                            <form wire:submit="masuk" class="flex gap-2">
                                <input type="password" wire:model="pin" inputmode="numeric" autocomplete="off" placeholder="PIN" class="{{ $input }}" aria-label="PIN bendahara">
                                <button type="submit" class="px-4 rounded-xl bg-charcoal-900 text-white text-sm font-bold border-2 border-charcoal-900 shrink-0">Masuk</button>
                            </form>
                            @error('pin') <p class="text-xs font-bold text-sunset-600 mt-1.5">{{ $message }}</p> @enderror
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
