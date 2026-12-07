@php
    // Layar loading: mobil merah (gaya kolase kertas) — Hanif nyetir, keliling jemput yang lain
    $semua = \App\Models\Member::query()->orderBy('urutan')->pluck('name')->all();
    $sopir = in_array('Hanif', $semua, true) ? 'Hanif' : null;
    $kepala = array_values(array_diff($semua, [$sopir])); // yang dijemput
    $warnaRambut = ['#1E1E1E', '#5B3A29', '#1E1E1E', '#3D2B1F'];
@endphp
<div id="loading-mobil" role="status" aria-live="polite" aria-label="Lagi memuat halaman">
    <div class="lm-kertas">
        {{-- Latar guntingan kertas: matahari, awan, gunung --}}
        <div class="lm-matahari"><span class="lm-selotip"></span></div>
        <div class="lm-latar lm-awan-jalan" aria-hidden="true">
            @foreach ([0, 1] as $ulang)
                <div class="lm-pita">
                    <span class="lm-awan" style="left:6%;top:18%"></span>
                    <span class="lm-awan lm-awan-kecil" style="left:38%;top:8%"></span>
                    <span class="lm-awan" style="left:68%;top:24%"></span>
                </div>
            @endforeach
        </div>
        <div class="lm-latar lm-gunung-jalan" aria-hidden="true">
            @foreach ([0, 1] as $ulang)
                <div class="lm-pita">
                    <span class="lm-gunung" style="left:-4%;--t:120px;--w:240px;--c:#5C916C"></span>
                    <span class="lm-gunung" style="left:18%;--t:80px;--w:170px;--c:#8DB89A"></span>
                    <span class="lm-gunung" style="left:42%;--t:140px;--w:280px;--c:#4A7C59"></span>
                    <span class="lm-gunung" style="left:70%;--t:96px;--w:200px;--c:#8DB89A"></span>
                    <span class="lm-pohon" style="left:33%"></span>
                    <span class="lm-pohon" style="left:62%"></span>
                    <span class="lm-pohon" style="left:91%"></span>
                </div>
            @endforeach
        </div>

        {{-- Mobil + debu --}}
        <div class="lm-mobil-wadah">
            <div class="lm-debu" aria-hidden="true"><i></i><i></i><i></i></div>
            <svg class="lm-mobil" viewBox="0 0 220 112" aria-hidden="true">
                {{-- Koper di atap, ditempel selotip --}}
                <g class="lm-koper">
                    <rect x="54" y="8" width="34" height="20" rx="3" fill="#F4B942" stroke="#1E1E1E" stroke-width="2"/>
                    <path d="M64 8 v-4 h14 v4" fill="none" stroke="#1E1E1E" stroke-width="2"/>
                    <rect x="92" y="12" width="26" height="16" rx="6" fill="#5C916C" stroke="#1E1E1E" stroke-width="2"/>
                    <rect x="48" y="15" width="76" height="7" fill="#FFB4A2" opacity=".85" transform="rotate(-4 86 18)"/>
                </g>
                {{-- Badan (stiker: pinggiran putih tebal) --}}
                <path class="lm-badan" d="M14 84 V62 Q14 50 26 45 L44 31 Q50 26 60 26 H118 Q128 26 136 34 L156 51 L188 57 Q204 60 206 73 V84 Q206 90 200 90 H20 Q14 90 14 84 Z"/>
                {{-- Jendela + kepala geng --}}
                <path d="M28 50 L44 35 Q47 32 52 32 H76 V51 Z" fill="#2B2D42"/>
                <path d="M82 32 H116 Q122 32 127 37 L144 51 H82 Z" fill="#2B2D42"/>
                @foreach ([[46, 0], [64, 1], [96, 2], [114, 3]] as [$x, $i])
                    <g class="lm-kepala" style="animation-delay: {{ $i * 0.15 }}s">
                        <circle cx="{{ $x }}" cy="45" r="7" fill="#E8B48A"/>
                        <path d="M{{ $x - 7 }} 44 Q{{ $x }} 33 {{ $x + 7 }} 44 Q{{ $x }} 40 {{ $x - 7 }} 44 Z" fill="{{ $warnaRambut[$i] }}"/>
                    </g>
                @endforeach
                <path d="M30 51 H144" stroke="#D62839" stroke-width="3"/>
                {{-- Detail: pintu, gagang, lampu, bemper, stiker "AILA" --}}
                <path d="M79 54 V86 M146 54 Q150 70 146 86" fill="none" stroke="#9E1B2A" stroke-width="2"/>
                <rect x="66" y="60" width="9" height="3" rx="1.5" fill="#9E1B2A"/>
                <rect x="132" y="60" width="9" height="3" rx="1.5" fill="#9E1B2A"/>
                <path d="M192 62 Q201 63 203 70 L193 69 Z" fill="#FFF4C2" stroke="#1E1E1E" stroke-width="1.5"/>
                <rect x="14" y="56" width="6" height="11" rx="2" fill="#FF6B4A" stroke="#1E1E1E" stroke-width="1.5"/>
                <path d="M16 84 H204" stroke="#1E1E1E" stroke-width="5" stroke-linecap="round"/>
                <g transform="rotate(-6 112 71)">
                    <rect x="93" y="63" width="38" height="16" rx="5" fill="#FAF7F2" stroke="#1E1E1E" stroke-width="2"/>
                    <text x="112" y="75.5" text-anchor="middle" font-family="Bricolage Grotesque, sans-serif" font-weight="800" font-size="11" letter-spacing="1" fill="#1E1E1E">AILA</text>
                </g>
                {{-- Roda --}}
                @foreach ([52, 166] as $rx)
                    <g class="lm-roda" style="transform-origin: {{ $rx }}px 90px">
                        <circle cx="{{ $rx }}" cy="90" r="15" fill="#1E1E1E" stroke="#fff" stroke-width="3"/>
                        <circle cx="{{ $rx }}" cy="90" r="7" fill="#D9D9D9"/>
                        <path d="M{{ $rx - 7 }} 90 H{{ $rx + 7 }} M{{ $rx }} 83 V97" stroke="#1E1E1E" stroke-width="2"/>
                    </g>
                @endforeach
            </svg>
        </div>

        {{-- Jalan: kertas sobek --}}
        <div class="lm-jalan" aria-hidden="true"><div class="lm-marka"></div></div>

        {{-- Teks tulisan tangan --}}
        <div class="lm-teks">
            <p class="lm-judul">Bentar, lagi jemput <span id="lm-jumlah">{{ $sopir ? 1 : 0 }}</span>/{{ count($semua) ?: 8 }} kepala…</p>
            <p class="lm-nama" id="lm-nama">{{ $sopir ? "🚗 {$sopir} yang nyetir, nyalain mesin dulu 🔑" : 'nyalain mesin dulu 🔑' }}</p>
        </div>
    </div>
</div>
<noscript><style>#loading-mobil { display: none !important; }</style></noscript>
<script>
    (() => {
        const el = document.getElementById('loading-mobil');
        if (!el) return;
        // Cukup sekali per kunjungan: pindah halaman berikutnya langsung tampil tanpa layar loading.
        if (sessionStorage.getItem('udahDijemput')) { el.remove(); return; }
        document.documentElement.classList.add('lagi-loading');

        const kepala = @json($kepala);           // yang dijemput (sopir udah di mobil)
        const awal = {{ $sopir ? 1 : 0 }};
        const total = {{ count($semua) ?: 8 }};
        const minimal = 1500;                      // cukup buat lihat mobilnya jemput, nggak bikin nunggu
        const mulai = performance.now();
        const nama = document.getElementById('lm-nama');
        const jumlah = document.getElementById('lm-jumlah');

        let i = 0;
        const jemput = setInterval(() => {
            if (i >= kepala.length) {
                nama.textContent = 'semua udah naik, gas! 🚗💨';
                return clearInterval(jemput);
            }
            nama.textContent = `📍 jemput ${kepala[i]} ✓`;
            jumlah.textContent = awal + ++i;
        }, Math.max(60, (minimal - 300) / Math.max(kepala.length, 1)));

        let selesai = false;
        const tutup = () => {
            if (selesai) return;
            selesai = true;
            sessionStorage.setItem('udahDijemput', '1');
            setTimeout(() => {
                clearInterval(jemput);
                jumlah.textContent = total;
                nama.textContent = 'semua udah naik, gas! 🚗💨';
                el.classList.add('berangkat');
                document.documentElement.classList.remove('lagi-loading'); // halaman langsung bisa di-scroll
                setTimeout(() => el.remove(), 1100);
            }, Math.max(0, minimal - (performance.now() - mulai)));
        };
        // Tutup begitu halaman siap dipakai (HTML + skrip), tanpa menunggu semua foto & video selesai.
        if (document.readyState !== 'loading') tutup();
        else document.addEventListener('DOMContentLoaded', tutup);
        setTimeout(tutup, 4000);                   // jaga-jaga
    })();
</script>
