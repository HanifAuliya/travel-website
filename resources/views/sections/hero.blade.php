@php
    // Foto hero: file di public/ / storage / URL; kalau file belum ada pakai foto cadangan
    $fotoHero = fn (?string $path, string $cadangan) => \App\Models\Member::resolveImage($path, $cadangan, 'Kita');
@endphp
{{-- ==================== HERO: KOLASE SCRAPBOOK & VIDEO LANDING ==================== --}}
    <section id="top" class="pt-10 pb-20 sm:pt-16 sm:pb-24 px-4 sm:px-8 overflow-hidden">
        <div class="max-w-6xl mx-auto">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
                
                <!-- Kolom Kiri: Copywriting Santai & Sticker -->
                <div class="lg:col-span-6 text-center lg:text-left">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-sage-600 text-white text-xs font-bold border-2 border-charcoal-900 -rotate-1 mb-5 shadow-sm">
                        <span>🎞️ ROLL FILM #01 • DISPOSABLE CAM ARCHIVE</span>
                    </div>

                    <h1 id="hero-title" class="font-display text-4xl sm:text-6xl font-extrabold text-charcoal-900 leading-[1.08] tracking-tight mb-4">
                        8 Kepala, 1 Arah, <br>
                        <span class="relative inline-block text-sunset-500">
                            Seribu Drama!
                            <svg class="absolute -bottom-2 left-0 w-full h-3 text-mustard-400" viewBox="0 0 200 12" fill="none">
                                <path d="M2 9C55 3 145 2 198 8" stroke="currentColor" stroke-width="5" stroke-linecap="round"/>
                            </svg>
                        </span>
                    </h1>

                    <p class="text-charcoal-800/85 text-base sm:text-lg leading-relaxed mb-4 max-w-xl mx-auto lg:mx-0">
                        {{ $settings['hero_desc'] }}
                    </p>

                    <p class="font-hand text-2xl sm:text-3xl text-sage-700 font-bold mb-8 -rotate-1">
                        "{{ $settings['hero_quote'] }}"
                    </p>

                    <!-- Tombol Aksi -->
                    <div class="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-3.5 mb-10">
                        <a href="#recap" class="w-full sm:w-auto px-7 py-3.5 rounded-2xl bg-sunset-500 hover:bg-sunset-600 text-white font-display font-bold text-base sticker-box flex items-center justify-center gap-2">
                            <i data-lucide="camera" class="w-5 h-5"></i>
                            <span>Buka Roll Foto</span>
                        </a>
                        <a href="#squad" class="w-full sm:w-auto px-7 py-3.5 rounded-2xl bg-cream-50 hover:bg-cream-200 text-charcoal-900 font-display font-bold text-base sticker-box flex items-center justify-center gap-2">
                            <i data-lucide="users" class="w-5 h-5 text-sage-600"></i>
                            <span>Cek {{ $members->count() }} Personel</span>
                        </a>
                    </div>

                    <!-- Mini Statistik Seru -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div class="bg-white rounded-2xl p-3 border-2 border-charcoal-900 text-center -rotate-1">
                            <div class="font-display font-extrabold text-2xl text-sunset-500">{{ $members->count() }}</div>
                            <div class="text-xs font-bold text-charcoal-800">Orang Gila</div>
                        </div>
                        <div class="bg-mustard-300/70 rounded-2xl p-3 border-2 border-charcoal-900 text-center rotate-1">
                            <div class="font-display font-extrabold text-2xl text-charcoal-900">{{ $stops->where('titik_awal', false)->count() }} Tempat</div>
                            <div class="text-xs font-bold text-charcoal-800">Disinggahi</div>
                        </div>
                        <div class="bg-white rounded-2xl p-3 border-2 border-charcoal-900 text-center -rotate-1">
                            <div class="font-display font-extrabold text-2xl text-sage-600">{{ $settings['hero_stat3_angka'] }}</div>
                            <div class="text-xs font-bold text-charcoal-800">{{ $settings['hero_stat3_label'] }}</div>
                        </div>
                        <div class="bg-sunset-400/25 rounded-2xl p-3 border-2 border-charcoal-900 text-center rotate-1">
                            <div class="font-display font-extrabold text-2xl text-charcoal-900">{{ $settings['hero_stat4_angka'] }}</div>
                            <div class="text-xs font-bold text-charcoal-800">{{ $settings['hero_stat4_label'] }}</div>
                        </div>
                    </div>
                </div>

                <!-- Kolom Kanan: Kolase 3 Foto Polaroid Melayang -->
                <div class="lg:col-span-6 relative pt-4">
                    <!-- Sticker Dekoratif -->
                    <div class="hidden sm:flex items-center gap-1.5 bg-mustard-400 text-charcoal-900 font-display font-extrabold text-xs px-3 py-1.5 rounded-full border-2 border-charcoal-900 absolute -top-2 right-6 z-30 rotate-6 shadow-md">
                        <span>✨ NO FILTER NEEDED!</span>
                    </div>

                    <div class="grid grid-cols-2 gap-4 sm:gap-5 relative">
                        <!-- Polaroid Video Landing (lebar, paling atas) -->
                        <div class="col-span-2 polaroid-card -rotate-1 relative mx-auto w-full" style="transform-origin:center">
                            <div class="washi-tape washi-tape-sunset"></div>
                            @php
                                $heroVideo = $settings['hero_video'] ?? null;
                                // Versi .mp4 (H.264, ringan) dengan nama sama dipakai bila ada: .mov dari HP berat & tidak jalan di semua browser.
                                if ($heroVideo && ! str_ends_with(strtolower($heroVideo), '.mp4')) {
                                    $mp4 = preg_replace('/\.[a-z0-9]+$/i', '.mp4', $heroVideo);
                                    if (is_file(public_path($mp4))) $heroVideo = $mp4;
                                }
                                $adaVideo = $heroVideo && is_file(public_path($heroVideo));
                                // Pendamping opsional di folder yang sama: <nama>-poster.webp (frame video, tampil seketika)
                                // dan <nama>-hp.mp4 (480p, dipakai di layar kecil).
                                $dasar = $adaVideo ? preg_replace('/\.[a-z0-9]+$/i', '', $heroVideo) : null;
                                $poster = $dasar && is_file(public_path("$dasar-poster.webp")) ? asset("$dasar-poster.webp") : null;
                                $videoHp = $dasar && is_file(public_path("$dasar-hp.mp4")) ? asset("$dasar-hp.mp4") : null;
                            @endphp
                            <div class="relative rounded overflow-hidden bg-charcoal-900 aspect-video" x-data="heroVideo">
                                @if ($adaVideo)
                                    <video x-ref="video" data-src="{{ asset($heroVideo) }}" @if ($videoHp) data-src-hp="{{ $videoHp }}" @endif
                                           @if ($poster) poster="{{ $poster }}" @endif muted loop playsinline preload="none"
                                           @playing="ready = true" x-on:error="ready = false"
                                           class="absolute inset-0 w-full h-full object-cover"></video>
                                @else
                                    <img src="{{ $fotoHero($settings['hero_foto_kanan'], 'https://images.unsplash.com/photo-1469474968028-56623f02e42e?auto=format&fit=crop&w=1200&q=80') }}" alt="Trip geng kita" class="absolute inset-0 w-full h-full object-cover">
                                @endif
                                <span class="absolute top-2.5 left-2.5 px-2.5 py-1 rounded-md text-[11px] font-extrabold bg-sunset-500 text-white border-2 border-charcoal-900 flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full bg-white animate-pulse"></span> REC • TRIP KITA
                                </span>
                                <div x-cloak x-show="ready" class="absolute bottom-2.5 right-2.5 flex gap-2">
                                    <button type="button" @click="toggleSound" class="w-9 h-9 rounded-full bg-white/90 hover:bg-mustard-300 border-2 border-charcoal-900 flex items-center justify-center" :aria-label="muted ? 'Nyalakan suara' : 'Matikan suara'">
                                        <span x-show="muted"><i data-lucide="volume-x" class="w-4 h-4"></i></span>
                                        <span x-show="!muted" x-cloak><i data-lucide="volume-2" class="w-4 h-4"></i></span>
                                    </button>
                                    <button type="button" @click="fullscreen" class="w-9 h-9 rounded-full bg-white/90 hover:bg-mustard-300 border-2 border-charcoal-900 flex items-center justify-center" aria-label="Layar penuh">
                                        <i data-lucide="maximize" class="w-4 h-4"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="flex items-center justify-between px-2 mt-2.5">
                                <p class="font-hand text-xl sm:text-2xl text-charcoal-900 leading-none">
                                    Putar dulu, biar kebayang serunya!
                                </p>
                                <span class="text-[11px] font-mono text-stone-400">26 • 05 • '26</span>
                            </div>
                        </div>

                        <!-- Polaroid Utama Kiri -->
                        <div class="polaroid-card -rotate-2 relative mt-4">
                            <div class="washi-tape"></div>
                            <img src="{{ $fotoHero($settings['hero_foto_kiri'], 'https://images.unsplash.com/photo-1527631746610-bca00a040d60?auto=format&fit=crop&w=700&q=80') }}" alt="{{ $settings['hero_foto_kiri_teks'] }}" class="w-full h-48 sm:h-60 object-cover rounded">
                            <p class="font-hand text-xl sm:text-2xl text-charcoal-900 text-center mt-2.5 leading-none">
                                {{ $settings['hero_foto_kiri_teks'] }}
                            </p>
                        </div>

                        <!-- Polaroid Kanan Atas -->
                        <div class="polaroid-card rotate-2 relative">
                            <div class="washi-tape washi-tape-sage"></div>
                            <img src="{{ $fotoHero($settings['hero_foto_kanan'], 'https://images.unsplash.com/photo-1511632765486-a01980e01a18?auto=format&fit=crop&w=700&q=80') }}" alt="{{ $settings['hero_foto_kanan_teks'] }}" class="w-full h-44 sm:h-52 object-cover rounded">
                            <p class="font-hand text-xl sm:text-2xl text-charcoal-900 text-center mt-2.5 leading-none">
                                {{ $settings['hero_foto_kanan_teks'] }}
                            </p>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </section>
