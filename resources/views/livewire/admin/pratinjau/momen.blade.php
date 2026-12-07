{{-- Pratinjau kartu "Momen Receh" --}}
@php
    $avatarAnggota = \App\Models\Member::query()->get()->mapWithKeys(fn ($m) => [$m->id => $m->avatarUrl()]);
@endphp
<div class="bg-charcoal-900 rounded-2xl p-6 pt-8" x-data="{ avatar: @js($avatarAnggota) }">
    <article class="bg-cream-50 text-charcoal-900 rounded-2xl p-5 pt-7 sticker-box relative -rotate-1 max-w-sm mx-auto">
        <div class="washi-tape"></div>
        <div class="absolute -top-5 -right-3 w-14 h-14 rounded-full bg-white border-2 border-charcoal-900 flex items-center justify-center text-3xl shadow-[3px_3px_0_#1E1E1E] rotate-6" x-text="v('ikon', '🤣')"></div>
        <span class="inline-block px-2.5 py-0.5 rounded-md bg-charcoal-900 text-white text-[10px] font-extrabold tracking-wider" x-text="v('day_label', 'HARI KE-?')"></span>
        <h3 class="font-display text-xl font-extrabold leading-tight mt-2.5 pr-6" x-text="v('title', 'Judul momen')"></h3>
        <p class="text-sm text-charcoal-800/90 mt-2 leading-relaxed whitespace-pre-line" x-text="v('description', 'Ceritanya…')"></p>
        <div class="flex items-center gap-2 mt-4 pt-3 border-t-2 border-dashed border-charcoal-900/20">
            <template x-if="avatar[isi('member_id')]">
                <img :src="avatar[isi('member_id')]" alt="" class="w-8 h-8 rounded-full object-cover border-2 border-charcoal-900">
            </template>
            <template x-if="! avatar[isi('member_id')]">
                <span class="w-8 h-8 rounded-full bg-charcoal-900 text-white border-2 border-charcoal-900 flex items-center justify-center font-bold">?</span>
            </template>
            <span class="font-hand text-xl font-bold leading-none" x-text="'Tersangka: ' + (avatar[isi('member_id')] ? pilihan('member_id') : 'belum ada yang ngaku')"></span>
        </div>
    </article>
</div>
