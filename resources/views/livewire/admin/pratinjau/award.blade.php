{{-- Pratinjau amplop award: sisi depan (sebelum dibuka) & belakang (pemenang) --}}
@php
    $avatarAnggota = \App\Models\Member::query()->get()->mapWithKeys(fn ($m) => [$m->id => $m->avatarUrl()]);
@endphp
<div class="grid grid-cols-2 gap-4" x-data="{ avatar: @js($avatarAnggota) }">
    <div>
        <div class="text-[10px] font-extrabold tracking-widest text-stone-500 mb-1.5 text-center">DEPAN</div>
        <div class="bg-cream-50 rounded-2xl sticker-box p-4 pt-10 text-center relative min-h-[210px] flex flex-col justify-end -rotate-1">
            <div class="absolute top-3 left-1/2 -translate-x-1/2 w-12 h-12 rounded-full bg-sunset-500 border-2 border-charcoal-900 flex items-center justify-center text-2xl" x-text="v('ikon', '🏆')"></div>
            <div class="text-[10px] font-extrabold tracking-[.2em] text-stone-500" x-text="'KATEGORI #' + dua('urutan')"></div>
            <div class="font-display font-extrabold text-base leading-tight mt-1" x-text="v('kategori', 'Nama kategori')"></div>
            <div class="font-hand text-lg text-sunset-600 font-bold mt-2">klik buat buka ✉️</div>
        </div>
    </div>
    <div>
        <div class="text-[10px] font-extrabold tracking-widest text-stone-500 mb-1.5 text-center">SETELAH DIBUKA</div>
        <div class="bg-mustard-300 rounded-2xl sticker-box p-4 text-center min-h-[210px] flex flex-col items-center rotate-1">
            <div class="text-[10px] font-extrabold tracking-[.2em] opacity-70 self-start">PEMENANG</div>
            <div class="w-16 h-16 rounded-full overflow-hidden border-2 border-charcoal-900 bg-white mt-2 shadow-[3px_3px_0_#1E1E1E] shrink-0">
                <template x-if="avatar[isi('member_id')]"><img :src="avatar[isi('member_id')]" alt="" class="w-full h-full object-cover"></template>
            </div>
            <div class="font-display font-extrabold text-lg mt-2 leading-none" x-text="pilihan('member_id', 'Pilih pemenang')"></div>
            <div class="mt-1.5 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-charcoal-900 text-white" x-text="'🏆 ' + v('kategori', 'Kategori')"></div>
            <p class="font-hand text-lg leading-tight font-bold mt-2" x-text="'“' + v('alasan', 'alasannya…') + '”'"></p>
        </div>
    </div>
</div>
