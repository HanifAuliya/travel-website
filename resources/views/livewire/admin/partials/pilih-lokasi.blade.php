{{-- Cara gampang isi Latitude/Longitude: tempel link Google Maps, cari nama tempat, atau klik di peta --}}
@php $input = 'w-full min-w-0 rounded-xl bg-white border-2 border-charcoal-900 px-3 py-2 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-sunset-500'; @endphp
<div x-data="pilihLokasi({ lat: @js($data['lat'] ?? null), lng: @js($data['lng'] ?? null) })"
     class="rounded-2xl border-2 border-charcoal-900 bg-white p-3 sm:p-4 space-y-3">
    <div>
        <label for="link-maps" class="block text-xs font-extrabold text-charcoal-800 mb-1">📍 Lokasi — tempel link Google Maps</label>
        <div class="flex gap-2">
            <input id="link-maps" type="text" x-model="link" @paste="$nextTick(() => baca())" @keydown.enter.prevent="baca()"
                   placeholder="https://maps.app.goo.gl/…  atau  -3.3166, 114.5901" class="{{ $input }}">
            <button type="button" @click="baca()" wire:loading.attr="disabled" wire:target="bacaLokasi"
                    class="shrink-0 px-4 py-2 rounded-xl bg-charcoal-900 hover:bg-sunset-500 text-white text-sm font-bold">
                <span wire:loading.remove wire:target="bacaLokasi">Ambil</span><span wire:loading wire:target="bacaLokasi">…</span>
            </button>
        </div>
        <p class="text-[11px] text-charcoal-800/60 mt-1">Di Google Maps: buka tempatnya → <b>Bagikan</b> → <b>Salin link</b>, lalu tempel di sini. Koordinat langsung terisi.</p>
    </div>

    <div class="flex gap-2">
        <input type="text" x-model="cari" @keydown.enter.prevent="cariTempat()" placeholder="…atau cari nama tempat, mis. Pantai Batakan" class="{{ $input }}">
        <button type="button" @click="cariTempat()" :disabled="mencari"
                class="shrink-0 px-4 py-2 rounded-xl bg-white hover:bg-mustard-300 text-sm font-bold border-2 border-charcoal-900" x-text="mencari ? '…' : 'Cari'">Cari</button>
    </div>
    <template x-if="hasilCari.length">
        <ul class="rounded-xl border-2 border-charcoal-900 divide-y divide-charcoal-900/10 overflow-hidden text-sm">
            <template x-for="h in hasilCari" :key="h.place_id">
                <li><button type="button" @click="pilihHasil(h)" class="w-full text-left px-3 py-2 hover:bg-mustard-300/50" x-text="h.display_name"></button></li>
            </template>
        </ul>
    </template>

    <div wire:ignore x-ref="peta" class="h-64 sm:h-72 rounded-xl border-2 border-charcoal-900 overflow-hidden z-0"></div>
    <p class="text-[11px] text-charcoal-800/60">…atau <b>klik di peta</b> / geser pinnya. Latitude & Longitude di bawah ikut terisi.</p>
</div>
